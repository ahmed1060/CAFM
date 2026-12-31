import 'package:dio/dio.dart';
import 'package:tameer_client/features/app/bloc/app_bloc.dart';

import '../../../core/di/injection_container.dart';
import '../../../core/services/app_update.dart';
import '../local/local_gateway.dart';
import '../local/technician_offline_store.dart';

class HeaderInterceptor extends Interceptor {
  static const String AUTH_HEADER = "Authorization";
  static const String BEARER = "Bearer ";
  // Tells the server this call comes from the mobile app, so the role's mobile.access switch and
  // the user's own Mobile box apply (EnsurePlatformAccess on the backend). The web says "web".
  static const String clientHeader = "X-Client";
  static const String clientMobile = "mobile";
  final Dio dio; // main dio
  final Dio refreshDio; // refresh-only dio

  bool _isRefreshing = false;
  final List<RequestOptions> _retryQueue = [];

  HeaderInterceptor({required this.dio, required this.refreshDio});

  @override
  void onRequest(
    RequestOptions options,
    RequestInterceptorHandler handler,
  ) async {
    final localGateway = getIt<LocalGateway>();
    final token = localGateway.getToken();
    //final deviceId = await localGateway.getDeviceId();
    final headerList = {
      if (token.isNotEmpty && options.extra['twoFactorChallenge'] != true)
        AUTH_HEADER: BEARER + token,
      "Accept": "application/json",
      clientHeader: clientMobile,
      if (AppUpdate.version.isNotEmpty) AppUpdate.versionHeader: AppUpdate.version,
      "X-FCM-Token": localGateway.getFCMToken(),
      "Accept-Language": getIt<AppBloc>().state.locale.languageCode,
    };

    options.headers.addAll(headerList);
    return super.onRequest(options, handler);
  }


  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    // Too old for the server: nothing works until the app is updated. The session and the
    // changes made offline stay for the new version.
    if (AppUpdate.isRefusal(err.response)) {
      AppUpdate.required.value = true;
      return handler.next(err);
    }

    // The role's mobile.access switch was turned off while signed in: end the session here
    // like a 401, keeping changes made offline. The screen shows the server's message.
    final body = err.response?.data;
    if (err.response?.statusCode == 403 &&
        body is Map &&
        body['code'] == 'mobile_access_denied' &&
        _hasSession()) {
      await getIt<TechnicianOfflineStore>().clearCachedData();
      await getIt<LocalGateway>().clearCache();
      return handler.next(err);
    }

    if (err.response?.statusCode == 401 &&
        err.requestOptions.extra['twoFactorChallenge'] != true) {
      final localGateway = getIt<LocalGateway>();
      final refreshToken = localGateway.getRefreshToken();
      // final deviceId = await localGateway.getDeviceId();

      // The backend has no refresh-token endpoint (sign-ins last 7 or 30 days, P1-14), so a
      // 401 means the session ended: clear it, keep changes made offline for when the same
      // user signs in again (P1-21, MOB-06).
      if (refreshToken.isEmpty) {
        await getIt<TechnicianOfflineStore>().clearCachedData();
        await localGateway.clearCache();
        return handler.next(err);
      }

      _retryQueue.add(err.requestOptions);

      if (_isRefreshing) return;

      _isRefreshing = true;

      try {
        final response = await refreshDio.post(
          "/api/auth/refresh-token",
          data: {"refreshToken": refreshToken, "clientType": "mobile"},
        );

        final newAccessToken = response.data['accessToken'];
        final newRefreshToken = response.data['refreshToken'];

        await localGateway.storeToken(newAccessToken);
        await localGateway.storeRefreshToken(newRefreshToken);

        _isRefreshing = false;

        for (final req in _retryQueue) {
          req.headers[AUTH_HEADER] = BEARER + newAccessToken;
          dio.fetch(req);
        }

        _retryQueue.clear();
      } catch (e) {
        _retryQueue.clear();
        _isRefreshing = false;
        await getIt<TechnicianOfflineStore>().clearCachedData();
        await localGateway.clearCache();
        return handler.next(err);
      }
    }

    handler.next(err);
  }

  bool _hasSession() => getIt<LocalGateway>().getToken().isNotEmpty;
}
