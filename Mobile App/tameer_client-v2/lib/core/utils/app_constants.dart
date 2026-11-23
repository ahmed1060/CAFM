// lib/core/utils/app_constants.dart
import 'package:flutter/material.dart';

class AppConstants {
  static const String appName = 'Tameer Client';
  static const String appVersion = '1.0.0';

  // API Constants
  static const String baseUrl = 'https://api.hemaiah.app';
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