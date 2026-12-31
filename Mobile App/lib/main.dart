import 'dart:async';
import 'dart:io';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:hive_flutter/adapters.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tameer_client/core/services/firebase/fcm_service.dart';
import 'package:tameer_client/domain/respositories/auth_repo.dart';
import 'package:tameer_client/core/services/technician_offline_sync_coordinator.dart';
import 'package:tameer_client/domain/gateways/local/local_gateway.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_constants.dart';
import 'core/di/injection_container.dart';
import 'core/routes/app_router.dart';
import 'core/services/app_update.dart';
import 'core/services/firebase/app_notification.dart';
import 'core/services/network_debug_status.dart';
import 'core/theme/app_theme.dart';
import 'core/utils/app_constants.dart';
import 'core/utils/responsive.dart';
import 'features/app/bloc/app_bloc.dart';
import 'features/app/update_required_page.dart';
import 'features/auth/bloc/auth_bloc.dart';
import 'firebase_options.dart';
import 'l10n/app_localizations.dart';

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  // In the background the system already shows a message that has a `notification` part;
  // showing it again from `data` was the duplicate (P1-21, MOB-09). Only data-only messages
  // need the app to show them.
  if (message.notification == null && message.data.isNotEmpty) {
    AppNotifications().showNotificationData(message.data, null);
  }
}


void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  // Keep live sessions and development sessions in separate preference keys.
  if (AppConstants.isInternalBuild) {
    SharedPreferences.setPrefix('cafm_dev.');
  }
  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
  );
  FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);
  // Initialize Hive
  await Hive.initFlutter();
  await Hive.openBox<String>(TechnicianOfflineConstants.hiveBoxName);

  // Setup dependency injection
  await configureDependencies();
  // P1-14: the sign-in tokens live in secure storage; load them before any request.
  await getIt<LocalGateway>().loadSecureValues();
  await AppUpdate.loadVersion();
  if (AppConstants.isInternalBuild && Platform.isAndroid) {
    // Remove request dumps saved by older internal builds.
    await getIt<SharedPreferences>().remove('api_responses');
  }
  getIt<TechnicianOfflineSyncCoordinator>().initialize();
  _keepDeviceTokenRegistered();
  unawaited(getIt<AuthRepository>().loadEnumCatalog());

  // Set system UI overlay style
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.dark,
    ),
  );

  runApp(MyApp());
}

/// Registers the push token on every start while signed in, and again whenever Firebase
/// renews it (P1-21, MOB-08, API-18). Best effort: never blocks the start.
void _keepDeviceTokenRegistered() {
  if (Firebase.apps.isEmpty) return;
  final auth = getIt<AuthRepository>();
  Future<void> register(String token) async {
    try {
      if (token.isEmpty) return;
      await auth.saveFCMToken(token);
      await auth.registerDeviceToken();
    } catch (_) {}
  }

  FirebaseMessaging.instance.onTokenRefresh.listen(register);
  FcmService().getFcmToken().then(register);
}

class MyApp extends StatelessWidget {
  final _appRouter = getIt<AppRouter>();

  MyApp({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    try{
      FcmService().init(context);
      if (Firebase.apps.isNotEmpty) FcmService().getFcmToken();
    }catch(e){
      if (kDebugMode) {
        debugPrint('FCM setup failed: $e');
      }
    }
    return ScreenUtilInit(
      designSize: ResponsiveLayout.designSizeForDevice(),
      minTextAdapt: true,
      splitScreenMode: !ResponsiveLayout.isTabletFromView(),
      builder: (context, child) {
        return MultiBlocProvider(
          providers: [
            // The app-wide AppBloc singleton; the provider must not close it.
            BlocProvider.value(value: getIt<AppBloc>()),
            BlocProvider(create: (context) => getIt<AuthBloc>()),
          ],
          child: BlocBuilder<AppBloc, AppState>(
            builder: (context, state) {
              return MaterialApp.router(
                title: AppConstants.appName,
                debugShowCheckedModeBanner: false,
                theme: AppTheme.lightTheme,
                darkTheme: AppTheme.darkTheme,
                themeMode: ThemeMode.light,
                // state.themeMode,
                locale: state.locale,
                routerConfig: _appRouter.config(),
                localizationsDelegates: AppLocalizations.localizationsDelegates
                    .toList(),
                supportedLocales: AppLocalizations.supportedLocales,
                builder: (context, child) {
                  final app = ValueListenableBuilder<bool>(
                    valueListenable: AppUpdate.required,
                    builder: (context, required, _) => required
                        ? const UpdateRequiredPage()
                        : ResponsiveLayout.appBuilder(context, child),
                  );
                  if (!(AppConstants.isInternalBuild && Platform.isAndroid)) return app;
                  return Stack(
                    fit: StackFit.expand,
                    children: [
                      app,
                      Positioned(
                        top: 0,
                        left: 16,
                        right: 16,
                        child: IgnorePointer(
                          child: SafeArea(
                            bottom: false,
                            child: ValueListenableBuilder<String?>(
                              valueListenable: NetworkDebugStatus.banner,
                              builder: (context, status, _) {
                                if (status == null) return const SizedBox.shrink();
                                return Align(
                                  alignment: Alignment.topCenter,
                                  child: Material(
                                    elevation: 3,
                                    borderRadius: BorderRadius.circular(8),
                                    child: Padding(
                                      padding: const EdgeInsets.all(12),
                                      child: Text(status, textAlign: TextAlign.center),
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                        ),
                      ),
                    ],
                  );
                },
              );
            },
          ),
        );
      },
    );
  }
}
