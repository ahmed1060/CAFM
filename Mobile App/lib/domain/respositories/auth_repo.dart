import 'dart:async';
import 'dart:io' show Platform;

import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/utils/enum_catalog.dart';
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/domain/entities/general_response.dart';
import 'package:tameer_client/domain/entities/notification/notification_count_response.dart';
import 'package:tameer_client/domain/entities/notification/notification_list_response.dart';
import '../entities/auth/login_response.dart';
import '../entities/auth/profile_response.dart';
import '../entities/auth/security_overview_response.dart';
import '../gateways/local/local_gateway.dart';
import '../gateways/local/technician_offline_store.dart';
import '../gateways/remote/remote_gateway.dart';

abstract class AuthRepository {
  Future<LoginResponse> loginUser(String key, String value, {bool remember = false});

  Future<LoginResponse> verifyLoginCode(String pendingToken, String code);

  Future<void> resendLoginCode(String pendingToken);

  Future<void> cancelLoginChallenge(String pendingToken);

  Future<GeneralResponse> logoutUser();

  Future<GeneralResponse> deleteAccount();

  Future<ProfileResponse> getMyProfile();

  FutureOr storeToken(String token);

  FutureOr storeRefreshToken(String token);

  FutureOr storeUser(User loginData);

  User? getUser();

  FutureOr clearCache();

  String getToken();

  FutureOr saveFCMToken(String fcmToken);

  /// Registers this device's push token for the signed-in user (best effort).
  Future<void> registerDeviceToken();

  /// Shows the server's fixed lists as last saved, then reads them again (best effort: when it
  /// fails the app goes on with its own lists).
  Future<void> loadEnumCatalog();

  /// Removes this device's push token at sign-out (best effort).

  Future<GeneralResponse> changePassword(
      String currentPassword, String newPassword, String confirmPassword);
  Future<GeneralResponse> forgotPassword(String email);
  Future<SecurityOverviewResponse> getSecurityOverview();
  Future<NotificationListResponse> getNotificationList();
  Future<GeneralResponse> markNotificationRead(int id);
  Future<NotificationCountResponse> getNotificationCount();

}

@Singleton(as: AuthRepository)
class AuthRepositoryImpl extends AuthRepository {
  final RemoteGateway _remoteGateway;
  final LocalGateway _localGateway;
  final TechnicianOfflineStore _technicianOfflineStore;

  AuthRepositoryImpl(
    this._remoteGateway,
    this._localGateway,
    this._technicianOfflineStore,
  );

  @override
  Future<LoginResponse> loginUser(String key, String value, {bool remember = false}) async {
    return await _remoteGateway.loginUser({
      "email": key,
      "password": value,
      "remember": remember,
    }).getDateOrThrowException();
  }

  @override
  Future<LoginResponse> verifyLoginCode(String pendingToken, String code) async {
    final response = await _remoteGateway.verifyLoginCode(
      'Bearer $pendingToken',
      {'code': code},
    );
    return response.data;
  }

  @override
  Future<void> resendLoginCode(String pendingToken) async {
    await _remoteGateway.resendLoginCode('Bearer $pendingToken');
  }

  @override
  Future<void> cancelLoginChallenge(String pendingToken) async {
    await _remoteGateway.cancelLoginChallenge('Bearer $pendingToken');
  }

  @override
  Future storeToken(String token) async {
    await _localGateway.storeToken(token);
  }

  @override
  Future storeRefreshToken(String token) async {
    await _localGateway.storeRefreshToken(token);
  }

  @override
  FutureOr clearCache() async {
    // Cached lists go; changes made offline and not yet sent stay, tagged with their user
    // (P1-21, MOB-06).
    await _technicianOfflineStore.clearCachedData();
    await _localGateway.clearCache();
  }

  @override
  String getToken() {
    return _localGateway.getToken();
  }

  @override
  FutureOr storeUser(User loginData) async {
    await _localGateway.storeUser(loginData);
  }

  @override
  User? getUser() {
    return _localGateway.getUser();
  }

  @override
  Future<GeneralResponse> logoutUser() async {
    final token = _localGateway.getFCMToken();
    return _remoteGateway
        .logoutUser({if (token.isNotEmpty) 'device_token': token})
        .getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> deleteAccount() async {
    return _remoteGateway.deleteAccount().getDateOrThrowException();
  }

  @override
  FutureOr saveFCMToken(String fcmToken) {
    return _localGateway.saveFCMToken(fcmToken);
  }

  Map<String, dynamic>? _deviceTokenBody() {
    final token = _localGateway.getFCMToken();
    if (token.isEmpty) return null;
    return {
      'token': token,
      'platform': Platform.isIOS ? 'ios' : 'android',
    };
  }

  @override
  Future<void> registerDeviceToken() async {
    final body = _deviceTokenBody();
    if (body == null || _localGateway.getToken().isEmpty) return;
    await _remoteGateway.registerDeviceToken(body).getDateOrThrowException();
  }

  @override
  Future<void> loadEnumCatalog() async {
    EnumCatalog.instance.update(_localGateway.getEnumCatalog());
    if (_localGateway.getToken().isEmpty) return;
    try {
      final catalog = await _remoteGateway.getEnumCatalog().getDateOrThrowException();
      if (catalog.groups.isEmpty) return;
      EnumCatalog.instance.update(catalog);
      await _localGateway.saveEnumCatalog(catalog);
    } catch (_) {
      // Offline, or a server from before this endpoint.
    }
  }

  @override
  Future<ProfileResponse> getMyProfile() async {
    return await _remoteGateway.getMyProfile().getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> changePassword(String currentPassword,
      String newPassword, String confirmPassword) async {
    return await _remoteGateway.changePassword({
      'current_password': currentPassword,
      'password': newPassword,
      'password_confirmation': confirmPassword
    }).getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> forgotPassword(String email) async {
    return await _remoteGateway.forgotPassword({
      'email': email,
    }).getDateOrThrowException();
  }

  @override
  Future<SecurityOverviewResponse> getSecurityOverview() async {
    return await _remoteGateway.getSecurityOverview().getDateOrThrowException();
  }

  @override
  Future<NotificationCountResponse> getNotificationCount() async{
    return await _remoteGateway.getUnReadCount().getDateOrThrowException();
  }

  @override
  Future<NotificationListResponse> getNotificationList() async{
    return await _remoteGateway.getNotificationList().getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> markNotificationRead(int id) async{
    return await _remoteGateway.markNotificationAsRead(id).getDateOrThrowException();
  }
}
