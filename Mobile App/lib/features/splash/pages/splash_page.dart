// lib/features/splash/presentation/pages/splash_page.dart
import 'dart:async';

import 'package:auto_route/auto_route.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';

import '../../../core/routes/app_router.dart';
import '../../../core/services/firebase/app_notification.dart';
import '../../../core/services/internal_app_updater.dart';
import '../../../core/utils/post_login_navigation.dart';
import '../../../domain/gateways/local/local_gateway.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../core/utils/app_images.dart';
import '../../../core/di/injection_container.dart';
import '../../../l10n/app_localizations.dart';
import '../../auth/bloc/auth_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class SplashPage extends StatefulWidget {
  const SplashPage({Key? key}) : super(key: key);

  @override
  State<SplashPage> createState() => _SplashPageState();
}

class _SplashPageState extends State<SplashPage> {
  final authBloc = getIt<AuthBloc>();

  @override
  void initState() {
    super.initState();
    _navigateToHome();
  }

  void _navigateToHome() async {
    // Location must never block leaving splash: any failure/time-out leaves the reviewer
    // on an infinite spinner (Guideline 2.1(a)). Prefer prompting for location only from
    // screens that truly need GPS.
    try {
      await _warmUpLocationGracefully()
          .timeout(const Duration(seconds: 12));
    } catch (e, st) {
      if (kDebugMode) {
        debugPrint('Splash: location warmup skipped ($e)\n$st');
      }
    }

    await Future.delayed(const Duration(seconds: 3));

    if (!mounted) return;
    final rootNavigatorKey = context.router.root.navigatorKey;
    if (authBloc.isLoggedIn()) {
      final user = authBloc.user;
      if (user != null) {
        context.router.replaceAll(
          postLoginRoutes(user, getIt<LocalGateway>()),
        );
      } else {
        context.router.replace(const MainRoute());
      }
    } else {
      context.router.replace(const LoginRoute());
    }
    WidgetsBinding.instance.addPostFrameCallback((_) => AppNotifications.splashLeft());
    unawaited(InternalAppUpdater.maybePrompt(rootNavigatorKey));
  }

  /// Lightweight permission check — no [Geolocator.openAppSettings] (that breaks flow on first launch).
  Future<void> _warmUpLocationGracefully() async {
    final enabled = await Geolocator.isLocationServiceEnabled();
    if (!enabled) return;

    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    if (permission == LocationPermission.denied ||
        permission == LocationPermission.deniedForever) {
      return;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.primary,
      //const Color(0xFF00897B), // Teal background
      body: SafeArea(
        child: Container(
          decoration: BoxDecoration(
            color: AppColors.white,
          ),
          child: Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                // Logo container
                Image.asset(
                  AppImages.splashLogo, // your cube icon

                ),

                const SizedBox(height: 20),

                // App name
                Text(
                  AppLocalizations.of(context)!.appName,
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    fontWeight: FontWeight.w800,
                    fontSize: 28.sp,
                    letterSpacing: 0.5,
                  ),
                ),

                const SizedBox(height: 6),

                // Subtitle
                Text(
                  AppLocalizations.of(context)!.app_subtitle,
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    fontWeight: FontWeight.w600,
                    fontSize: 18.sp,
                  ),
                ),

                const SizedBox(height: 40),

                // Loader
                const SizedBox(
                  width: 28,
                  height: 28,
                  child: CircularProgressIndicator(
                    strokeWidth: 2.5,
                    valueColor: AlwaysStoppedAnimation<Color>(AppColors.primary),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

}
