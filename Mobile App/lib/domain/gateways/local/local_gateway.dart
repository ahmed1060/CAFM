import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:device_info_plus/device_info_plus.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter/foundation.dart';
import 'package:injectable/injectable.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/services/network_debug_status.dart';
import '../../../core/utils/app_constants.dart';
import '../../entities/auth/login_response.dart';
import '../../entities/enum_catalog_response.dart';

const String TOKEN_KEY = "token_key";
const String REFRESH_TOKEN_KEY = "refresh_token_key";
const String FCM_TOKEN_KEY = "fcm_token_key";
const String USER_KEY = "user_key";
const String ENUM_CATALOG_KEY = "enum_catalog";
const String CLIENT_ONBOARDING_COMPLETED_KEY = "client_onboarding_completed";
const String STAFF_ONBOARDING_COMPLETED_KEY = "staff_onboarding_completed";

/// Set in shared preferences once the tokens live in secure storage. iOS keeps
/// keychain items after the app is deleted, so without this flag a reinstalled
/// app would wake up signed in with an old token.
const String SECURE_TOKENS_STORED_KEY = "secure_tokens_stored";

/// Where the sign-in tokens are kept (P1-14, MOB-02): the Android Keystore or
/// the iOS Keychain, never plain shared preferences.
abstract class SecureValueStore {
  Future<String?> read(String key);

  Future<void> write(String key, String value);

  Future<void> delete(String key);
}

class FlutterSecureValueStore implements SecureValueStore {
  const FlutterSecureValueStore();

  static const _storage = FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: true),
  );

  @override
  Future<String?> read(String key) => _storage.read(key: key);

  @override
  Future<void> write(String key, String value) =>
      _storage.write(key: key, value: value);

  @override
  Future<void> delete(String key) => _storage.delete(key: key);
}

abstract class LocalGateway {
  /// Loads the tokens from secure storage. Call once at startup, before the
  /// first request; [getToken] reads the loaded copy.
  Future<void> loadSecureValues();

  FutureOr storeToken(String token);

  FutureOr storeRefreshToken(String token);

  String getToken();

  String getRefreshToken();

  FutureOr clearCache();

  FutureOr storeUser(User loginData);

  User? getUser();

  String getSavedLanguage();

  /// Whether the user picked a language in the app (P1-20, MOB-11).
  bool hasSavedLanguage();

  FutureOr saveLanguage(String languageCode);

  String getFCMToken();

  FutureOr saveFCMToken(String fcmToken);

  bool isClientOnboardingCompleted();

  FutureOr setClientOnboardingCompleted(bool value);

  bool isStaffOnboardingCompleted();

  FutureOr setStaffOnboardingCompleted(bool value);

  /// The server's fixed lists as last read, for a start without a connection (CLS-12).
  EnumCatalogResponse getEnumCatalog();

  Future<void> saveEnumCatalog(EnumCatalogResponse catalog);
}

@Singleton(as: LocalGateway)
class LocalGatewayImpl extends LocalGateway {
  final SharedPreferences _sharedPreferences;
  final SecureValueStore _secureStore;

  String _token = "";
  String _refreshToken = "";

  LocalGatewayImpl(this._sharedPreferences)
      : _secureStore = const FlutterSecureValueStore();

  @visibleForTesting
  LocalGatewayImpl.withSecureStore(this._sharedPreferences, this._secureStore);

  @override
  Future<void> loadSecureValues() async {
    final legacyToken = _sharedPreferences.getString(TOKEN_KEY);
    final legacyRefreshToken = _sharedPreferences.getString(REFRESH_TOKEN_KEY);
    if (legacyToken != null || legacyRefreshToken != null) {
      // One-time move for apps updated from a version that kept the tokens
      // in plain shared preferences.
      await storeToken(legacyToken ?? "");
      await storeRefreshToken(legacyRefreshToken ?? "");
      await _sharedPreferences.remove(TOKEN_KEY);
      await _sharedPreferences.remove(REFRESH_TOKEN_KEY);
      return;
    }

    if (_sharedPreferences.getBool(SECURE_TOKENS_STORED_KEY) != true) {
      // New install or cleared app data: drop anything left in the keychain.
      await _deleteSecureTokens();
      return;
    }

    try {
      _token = await _secureStore.read(TOKEN_KEY) ?? "";
      _refreshToken = await _secureStore.read(REFRESH_TOKEN_KEY) ?? "";
    } catch (_) {
      // Unreadable (for example after a restore to another device): sign in again.
      _token = "";
      _refreshToken = "";
      await _deleteSecureTokens();
    }
  }

  @override
  Future<void> storeToken(String token) async {
    _token = token;
    await _writeSecure(TOKEN_KEY, token);
  }

  @override
  String getToken() {
    return _token;
  }

  @override
  Future<void> storeRefreshToken(String token) async {
    _refreshToken = token;
    await _writeSecure(REFRESH_TOKEN_KEY, token);
  }

  @override
  String getRefreshToken() {
    return _refreshToken;
  }

  Future<void> _writeSecure(String key, String value) async {
    try {
      if (value.isEmpty) {
        await _secureStore.delete(key);
      } else {
        await _secureStore.write(key, value);
      }
      await _sharedPreferences.setBool(SECURE_TOKENS_STORED_KEY, true);
    } catch (_) {
      // Keep the in-memory copy for this run; the user signs in again next launch.
    }
  }

  Future<void> _deleteSecureTokens() async {
    try {
      await _secureStore.delete(TOKEN_KEY);
      await _secureStore.delete(REFRESH_TOKEN_KEY);
    } catch (_) {
      // Nothing more to do: the in-memory copy is already empty.
    }
  }

  @override
  FutureOr clearCache() async {
    _token = "";
    _refreshToken = "";
    NetworkDebugStatus.clear();
    final language =
        _sharedPreferences.getString(AppConstants.LANGUAGE_CODE);
    final clientOnboardingDone =
        _sharedPreferences.getBool(CLIENT_ONBOARDING_COMPLETED_KEY);
    final staffOnboardingDone =
        _sharedPreferences.getBool(STAFF_ONBOARDING_COMPLETED_KEY);

    await _sharedPreferences.clear();
    await _deleteSecureTokens();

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
  bool hasSavedLanguage() {
    final code = _sharedPreferences.getString(AppConstants.LANGUAGE_CODE);
    return code != null && code.isNotEmpty;
  }

  @override
  FutureOr saveLanguage(String languageCode) async {
    await _sharedPreferences.setString(AppConstants.LANGUAGE_CODE, languageCode);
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

  @override
  EnumCatalogResponse getEnumCatalog() {
    try {
      final saved = jsonDecode(
        _sharedPreferences.getString(ENUM_CATALOG_KEY) ?? "{}",
      );
      if (saved is Map<String, dynamic>) return EnumCatalogResponse.fromJson(saved);
    } on FormatException {
      // A damaged copy counts as none; the next start reads the lists again.
    }
    return const EnumCatalogResponse();
  }

  @override
  Future<void> saveEnumCatalog(EnumCatalogResponse catalog) async {
    await _sharedPreferences.setString(
      ENUM_CATALOG_KEY,
      jsonEncode(catalog.toJson()),
    );
  }
}
