import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:injectable/injectable.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/services/network_debug_status.dart';
import '../../../core/utils/app_constants.dart';
import '../../entities/auth/login_response.dart';

const String TOKEN_KEY = "token_key";
const String REFRESH_TOKEN_KEY = "refresh_token_key";
const String FCM_TOKEN_KEY = "fcm_token_key";
const String USER_KEY = "user_key";
const String CLIENT_ONBOARDING_COMPLETED_KEY = "client_onboarding_completed";
const String STAFF_ONBOARDING_COMPLETED_KEY = "staff_onboarding_completed";

abstract class LocalGateway {
  FutureOr storeToken(String token);

  FutureOr storeRefreshToken(String token);

  String getToken();

  String getRefreshToken();

  FutureOr clearCache();

  FutureOr storeUser(User loginData);

  User? getUser();

  String getSavedLanguage();

  String getFCMToken();

  FutureOr saveFCMToken(String fcmToken);

  bool isClientOnboardingCompleted();

  FutureOr setClientOnboardingCompleted(bool value);

  bool isStaffOnboardingCompleted();

  FutureOr setStaffOnboardingCompleted(bool value);
}

@Singleton(as: LocalGateway)
class LocalGatewayImpl extends LocalGateway {
  final SharedPreferences _sharedPreferences;

  final storage = const FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: true),
  );

  LocalGatewayImpl(this._sharedPreferences);

  @override
  void storeToken(String token) async {
    await _sharedPreferences.setString(TOKEN_KEY, token);
  }

  @override
  String getToken() {
    return _sharedPreferences.getString(TOKEN_KEY) ?? "";
  }

  @override
  void storeRefreshToken(String token) async {
    await _sharedPreferences.setString(REFRESH_TOKEN_KEY, token);
  }

  @override
  String getRefreshToken() {
    return _sharedPreferences.getString(REFRESH_TOKEN_KEY) ?? "";
  }

  @override
  FutureOr clearCache() async {
    NetworkDebugStatus.clear();
    final language =
        _sharedPreferences.getString(AppConstants.LANGUAGE_CODE);
    final clientOnboardingDone =
        _sharedPreferences.getBool(CLIENT_ONBOARDING_COMPLETED_KEY);
    final staffOnboardingDone =
        _sharedPreferences.getBool(STAFF_ONBOARDING_COMPLETED_KEY);

    await _sharedPreferences.clear();

    if (language != null && language.isNotEmpty) {
      await _sharedPreferences.setString(
        AppConstants.LANGUAGE_CODE,
        language,
      );
    }
    if (clientOnboardingDone == true) {
      await _sharedPreferences.setBool(
        CLIENT_ONBOARDING_COMPLETED_KEY,
        true,
      );
    }
    if (staffOnboardingDone == true) {
      await _sharedPreferences.setBool(
        STAFF_ONBOARDING_COMPLETED_KEY,
        true,
      );
    }
  }

  @override
  String getSavedLanguage() {
    return _sharedPreferences.getString(AppConstants.LANGUAGE_CODE) ??
        AppConstants.ARABIC;
  }

  @override
  FutureOr storeUser(User loginData) async {
    final jsonUser = loginData.toJson();
    await _sharedPreferences.setString(USER_KEY, jsonEncode(jsonUser));
  }

  @override
  User? getUser() {
    Map<String, dynamic> jsonUser = jsonDecode(
      _sharedPreferences.getString(USER_KEY) ?? "{}",
    );
    if (jsonUser.isEmpty) {
      return null;
    } else {
      return User.fromJson(jsonUser);
    }
  }

  @override
  String getFCMToken() {
    return _sharedPreferences.getString(FCM_TOKEN_KEY) ?? "";
  }

  @override
  void saveFCMToken(String fcmToken) async {
    await _sharedPreferences.setString(FCM_TOKEN_KEY, fcmToken);
  }

  @override
  bool isClientOnboardingCompleted() {
    return _sharedPreferences.getBool(CLIENT_ONBOARDING_COMPLETED_KEY) ??
        false;
  }

  @override
  FutureOr setClientOnboardingCompleted(bool value) async {
    await _sharedPreferences.setBool(CLIENT_ONBOARDING_COMPLETED_KEY, value);
  }

  @override
  bool isStaffOnboardingCompleted() {
    return _sharedPreferences.getBool(STAFF_ONBOARDING_COMPLETED_KEY) ??
        false;
  }

  @override
  FutureOr setStaffOnboardingCompleted(bool value) async {
    await _sharedPreferences.setBool(STAFF_ONBOARDING_COMPLETED_KEY, value);
  }
}
