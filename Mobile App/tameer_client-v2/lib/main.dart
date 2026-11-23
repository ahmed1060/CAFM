import 'dart:io';

import 'package:chucker_flutter/chucker_flutter.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:hive_flutter/adapters.dart';
import 'package:tameer_client/core/services/firebase/fcm_service.dart';
import 'package:tameer_client/core/services/technician_offline_sync_coordinator.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_constants.dart';
import 'core/di/injection_container.dart';
import 'core/routes/app_router.dart';
import 'core/services/firebase/app_notification.dart';
import 'core/theme/app_theme.dart';
import 'core/utils/app_constants.dart';
import 'core/utils/responsive.dart';
import 'features/app/bloc/app_bloc.dart';
import 'features/auth/bloc/auth_bloc.dart';
import 'firebase_options.dart';
import 'l10n/app_localizations.dart';

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  if (message.data.isNotEmpty) {
    print('Message data background: ${message.data}');
    AppNotifications().showNotificationData(message.data, null);
  }else if (message.notification != null) {
    print('Message notification background: ${message.notification}');
    AppNotifications().showNotification(
        message.notification?.title ?? "", message.notification?.body ?? "");
  }

}


class MyHttpOverrides extends HttpOverrides {
  @override
  HttpClient createHttpClient(SecurityContext? context) {
    return super.createHttpClient(context)
      ..badCertificateCallback =
          (X509Certificate cert, String host, int port) => true;
  }
}

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await Firebase.initializeApp(
    options: DefaultFirebaseOptions.currentPlatform,
  );
  FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);
  // Initialize Hive
  await Hive.initFlutter();
  await Hive.openBox<String>(TechnicianOfflineConstants.hiveBoxName);

  // Setup dependency injection
  await configureDependencies();
  getIt<TechnicianOfflineSyncCoordinator>().initialize();
  HttpOverrides.global = MyHttpOverrides();

  // Set system UI overlay style
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: Colors.transparent,
      statusBarIconBrightness: Brightness.dark,
    ),
  );
  ChuckerFlutter.configure(
    showNotification: true,
    notificationAlignment: Alignment.topCenter,
    offsetBegin: const Offset(0, -0.1),
    offsetEnd: Offset.zero,
  );
  runApp(MyApp());
}

class MyApp extends StatelessWidget {
  final _appRouter = getIt<AppRouter>();

  MyApp({Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    try{
      FcmService().init(context);
      FcmService().getFcmToken().then((value) => debugPrint("HHHHHHHHH $value"));
    }catch(e){
      if (kDebugMode) {
        print(e);
      }
    }
    return ScreenUtilInit(
      designSize: ResponsiveLayout.designSizeForDevice(),
      minTextAdapt: true,
      splitScreenMode: !ResponsiveLayout.isTabletFromView(),
      builder: (context, child) {
        return MultiBlocProvider(
          providers: [
            BlocProvider(create: (_) => getIt<AppBloc>()),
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
                routerConfig: _appRouter.config(
                  navigatorObservers: () => [ChuckerFlutter.navigatorObserver],
                ),
                localizationsDelegates: AppLocalizations.localizationsDelegates
                    .toList(),
                supportedLocales: AppLocalizations.supportedLocales,
                builder: ResponsiveLayout.appBuilder,
              );
            },
          ),
        );
      },
    );
  }
}
