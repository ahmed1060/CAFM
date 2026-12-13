// lib/core/utils/app_constants.dart
import 'package:flutter/foundation.dart' show kDebugMode;
import 'package:flutter/material.dart';

class AppConstants {
  static const String appName = 'Tameer Client';
  static const String appVersion = '1.0.0';

  static const bool isInternalBuild =
      kDebugMode || bool.fromEnvironment('TAMEER_INTERNAL_ANDROID');

  // API Constants
  static const String baseUrl = isInternalBuild
      ? 'http://192.168.220.17'
      : 'https://api.hemaiah.app';
  static const String prefix = "/api/v1";
  static const int connectionTimeout = 30000;
  static const int receiveTimeout = 30000;

  // Storage Keys
  static const String tokenKey = 'auth_token';
  static const String userKey = 'user_data';
  static const String languageKey = 'selected_language';
  static const String themeKey = 'selected_theme';

  // Pagination
  static const int defaultPageSize = 20;

  // Validation
  static const int minPasswordLength = 8;
  static const int maxPasswordLength = 50;

  static const String ENGLISH = "en";
  static const String ARABIC = "ar";
  static const String LANGUAGE_CODE = "language";
  static const String AFRICA_CAIRO_ZONE = "Africa/Cairo";

  static Locale getSystemLocale() {
    final deviceLocale =
        WidgetsBinding.instance.platformDispatcher.locale;

    if (deviceLocale.languageCode == 'ar') {
      return const Locale('ar');
    }

    return const Locale('en');
  }
}