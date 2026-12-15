import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';

// P1-19 (WO-03, FRM-02): the request form loads departments from the endpoint every role that
// can create a request may call (contract C2), not /departments.
void main() {
  test('departments come from departments/options and parse', () async {
    final adapter = _JsonAdapter(
      '{"data":[{"id":3,"name":{"en":"Maintenance","ar":"الصيانة"},'
      '"categories":[{"id":9,"name":{"en":"HVAC","ar":"التكييف"}}]}]}',
    );
    final dio = Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter;

    final response = await RemoteGateway(dio).getDepartments();

    expect(adapter.paths.single, endsWith('/departments/options'));
    expect(response.data.data?.single.id, 3);
    expect(response.data.data?.single.name?.en, 'Maintenance');
  });
}

class _JsonAdapter implements HttpClientAdapter {
  _JsonAdapter(this.body);

  final String body;
  final paths = <String>[];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    paths.add(options.path);
    return ResponseBody.fromString(
      body,
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}
