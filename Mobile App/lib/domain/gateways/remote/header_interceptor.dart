import 'package:dio/dio.dart';
import 'package:tameer_client/features/app/bloc/app_bloc.dart';

import '../../../core/di/injection_container.dart';
import '../local/local_gateway.dart';
import '../local/technician_offline_store.dart';

class HeaderInterceptor extends Interceptor {
  static const String AUTH_HEADER = "Authorization";
  static const String BEARER = "Bearer ";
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
      "X-FCM-Token": localGateway.getFCMToken(),
      "Accept-Language": getIt<AppBloc>().state.locale.languageCode,
    };

    options.headers.addAll(headerList);
    return super.onRequest(options, handler);
  }


  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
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
}
