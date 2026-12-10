import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

class NetworkDebugStatus extends Interceptor {
  NetworkDebugStatus(this._superAdminToken);

  final String? Function() _superAdminToken;
  static const _inspectRequest = 'inspectSuperAdminRequest';
  static final _banner = ValueNotifier<String?>(null);
  static Timer? _hideBanner;

  static ValueListenable<String?> get banner => _banner;

  static void clear() {
    _hideBanner?.cancel();
    _banner.value = null;
  }

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    options.extra[_inspectRequest] =
        !options.uri.path.startsWith('/api/v1/auth/') && _isSuperAdmin(options);
    handler.next(options);
  }

  @override
  void onResponse(
    Response<dynamic> response,
    ResponseInterceptorHandler handler,
  ) {
    _showStatus(response.requestOptions, response.statusCode);
    handler.next(response);
  }

  @override
  void onError(DioException error, ErrorInterceptorHandler handler) {
    _showStatus(error.requestOptions, error.response?.statusCode);
    handler.next(error);
  }

  bool _isSuperAdmin(RequestOptions options) {
    final token = _superAdminToken();
    return token != null && options.headers['Authorization'] == 'Bearer $token';
  }

  void _showStatus(RequestOptions options, int? statusCode) {
    if (statusCode == null ||
        statusCode == 401 ||
        options.extra[_inspectRequest] != true ||
        !_isSuperAdmin(options)) {
      return;
    }

    _hideBanner?.cancel();
    _banner.value = '$statusCode  ${options.method}  ${options.uri.path}';
    _hideBanner = Timer(const Duration(seconds: 3), clear);
  }
}
