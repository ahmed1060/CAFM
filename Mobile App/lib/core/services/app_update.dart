import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:package_info_plus/package_info_plus.dart';

/// The server says which app version is the oldest it accepts (docs/v2/API-STANDARDS.md).
class AppUpdate {
  AppUpdate._();

  static const String versionHeader = 'X-App-Version';
  static const String code = 'app_update_required';

  /// Sent with every call. The server also takes it as "this app reads the standard replies".
  static String version = '';

  /// True once the server refused this version: the whole app gives way to the update screen.
  static final ValueNotifier<bool> required = ValueNotifier(false);

  static Future<void> loadVersion() async {
    try {
      version = (await PackageInfo.fromPlatform()).version;
    } catch (_) {
      // Without it the server treats the app as an old one, which still works.
    }
  }

  static bool isRefusal(Response<dynamic>? response) {
    final body = response?.data;
    return response?.statusCode == 426 && body is Map && body['code'] == code;
  }
}
