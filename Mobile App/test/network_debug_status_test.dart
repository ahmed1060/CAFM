import 'dart:async';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/services/network_debug_status.dart';

void main() {
  late Dio dio;
  late String? superAdminToken;
  late Completer<void> requestStarted;
  late Completer<ResponseBody> response;

  setUp(() {
    superAdminToken = 'super-admin-session';
    requestStarted = Completer<void>();
    response = Completer<ResponseBody>();
    dio = Dio(BaseOptions(baseUrl: 'https://example.test'))
      ..httpClientAdapter = _TestAdapter((_) {
        requestStarted.complete();
        return response.future;
      });
    dio.interceptors.add(NetworkDebugStatus(() => superAdminToken));
  });

  tearDown(() {
    NetworkDebugStatus.clear();
    dio.close(force: true);
  });

  Future<Response<dynamic>> getAssets(
    String? token, {
    String path = '/api/v1/assets',
  }) {
    return dio.get<dynamic>(
      path,
      queryParameters: {'filter': 'private'},
      options: Options(
        headers: {if (token != null) 'Authorization': 'Bearer $token'},
      ),
    );
  }

  void finishRequest() =>
      response.complete(ResponseBody.fromString('private payload', 200));

  test(
    'reports only method, path, and status for the Super Admin session',
    () async {
      final request = getAssets(superAdminToken);
      finishRequest();
      expect((await request).data, 'private payload');
      expect(NetworkDebugStatus.banner.value, '200  GET  /api/v1/assets');
    },
  );

  test('does not show the banner without a Super Admin session', () async {
    superAdminToken = null;
    final request = getAssets('site-manager-session');
    finishRequest();
    expect((await request).statusCode, 200);
    expect(NetworkDebugStatus.banner.value, isNull);
  });

  test('ignores an in-flight response after the account changes', () async {
    final request = getAssets(superAdminToken);
    await requestStarted.future;
    superAdminToken = 'another-super-admin-session';
    finishRequest();
    await request;
    expect(NetworkDebugStatus.banner.value, isNull);
  });

  test('does not show diagnostics for authentication requests', () async {
    final request = getAssets(superAdminToken, path: '/api/v1/auth/sites');
    finishRequest();
    await request;
    expect(NetworkDebugStatus.banner.value, isNull);
  });
}

class _TestAdapter implements HttpClientAdapter {
  const _TestAdapter(this._fetch);

  final Future<ResponseBody> Function(RequestOptions) _fetch;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) => _fetch(options);

  @override
  void close({bool force = false}) {}
}
