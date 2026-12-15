import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/requests/request_dto.dart';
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
    expect(response.data.data?.single.categories?.single.id, 9);
    expect(response.data.data?.single.categories?.single.name?.ar, 'التكييف');
  });

  // P1-31 (contract C3): a request sends the department and its category, no service type or
  // maintenance category.
  test('a request carries department_id and department_category_id only', () {
    final json = const RequestDto(departmentId: 3, departmentCategoryId: 9, description: 'Leak').toJson();

    expect(json['department_id'], 3);
    expect(json['department_category_id'], 9);
    expect(json.containsKey('service_type'), isFalse);
    expect(json.containsKey('maintenance_category'), isFalse);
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
