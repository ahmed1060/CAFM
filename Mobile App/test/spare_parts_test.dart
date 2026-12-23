import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/features/spare_parts/spare_parts_api.dart';
import 'package:tameer_client/features/spare_parts/work_order_parts_section.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// V7 parts catalog: the machine's parts list and the Industrial work-order picker on the phone.
void main() {
  const machineList = '{"data":[{"id":11,"asset_id":7,"asset":{"id":7,"name":{"en":"Press","ar":"مكبس"},'
      '"serial_number":"PR-1","industrial_level":2},"spare_part_id":3,"maker":"ACME","part_number":"00123",'
      '"description":"Seal","assembly_no":"A1","position":"4","quantity":"2.000","unit":"pcs","is_critical":true,'
      '"stock":{"quantity_on_hand":null,"min_stock":2,"below_min":false,"is_test_data":true},'
      '"suppliers":[{"id":1,"name":"TEST Supplier Alpha"}]}],"meta":{"industrial":true,"can_manage":false}}';

  test('the machine list keeps a part number as text and an empty stock as unknown', () async {
    final adapter = _JsonAdapter({'/assets/7/spare-parts': machineList});
    final api = SparePartsApi(_dio(adapter), baseUrl: 'https://api.example.test');

    final list = await api.machineParts(7, lang: 'ar');

    expect(adapter.requests.single.path, 'https://api.example.test/api/v1/assets/7/spare-parts');
    expect(list.industrial, isTrue);
    expect(list.canManage, isFalse);
    final part = list.parts.single;
    expect(part.partNumber, '00123');
    expect(part.stock.onHand, isNull);
    expect(part.stock.minStock, 2);
    expect(part.isCritical, isTrue);
    expect(part.assetName, 'مكبس');
    expect(part.suppliers, ['TEST Supplier Alpha']);
    expect(formatNumber(part.quantity), '2');
    expect(part.label, '00123 · Seal · A1 / 4');
  });

  test('the machine list asks the server for one page and a search, and the label shows the group', () async {
    final paged = machineList
        .replaceFirst('"assembly_no":"A1"', '"assembly_no":"A1","assembly_group":"Drive"')
        .replaceFirst('"meta":', '"pagination":{"current_page":1,"last_page":3,"per_page":25,"total":61},"meta":');
    final adapter = _JsonAdapter({'/assets/7/spare-parts': paged});
    final api = SparePartsApi(_dio(adapter), baseUrl: 'https://api.example.test');

    final list = await api.machineParts(7, search: ' seal ', page: 2);

    expect(adapter.requests.single.queryParameters, {'page': 2, 'per_page': 25, 'search': 'seal'});
    expect(list.total, 61);
    expect(list.hasMore, isTrue);
    expect(list.parts.single.label, '00123 · Seal · A1 / Drive / 4');
  });

  testWidgets('typing in the picker searches the machine list on the server', (tester) async {
    final adapter = _JsonAdapter({
      '/work-orders/6/part-options': machineList
          .replaceFirst('"can_manage":false', '"has_machine":true')
          .replaceFirst('"meta":', '"pagination":{"current_page":1,"last_page":2,"per_page":25,"total":40},"meta":'),
      '/work-orders/6/parts': '{"data":[]}',
    });
    await tester.pumpWidget(_app(WorkOrderPartsSection(workOrderId: 6, canAdd: true,
        api: SparePartsApi(_dio(adapter), baseUrl: 'https://api.example.test'))));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Add part'));
    await tester.pumpAndSettle();
    expect(find.text('More matches: 39. Type more to narrow the list.'), findsOneWidget);

    await tester.enterText(find.byType(TextField).first, 'seal');
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pumpAndSettle();

    final searched = adapter.requests.where((r) => r.path.endsWith('/part-options')).last;
    expect(searched.queryParameters['search'], 'seal');
  });

  test('a work-order part is sent by the row of the machine list, not as free text', () async {
    final adapter = _JsonAdapter({'/work-orders/40/parts': '{"data":{}}'});
    final api = SparePartsApi(_dio(adapter), baseUrl: 'https://api.example.test');

    await api.addWorkOrderPart(40, placeId: 11, quantity: 1, unit: 'pcs', used: true);

    final sent = adapter.requests.single;
    expect(sent.method, 'POST');
    expect(sent.data, {'asset_spare_part_id': 11, 'quantity': 1.0, 'unit': 'pcs', 'used': true});
  });

  testWidgets('a Facility work order shows no parts section', (tester) async {
    final adapter = _JsonAdapter({
      '/work-orders/5/part-options': '{"data":[],"meta":{"industrial":false,"has_machine":true}}',
    });
    await tester.pumpWidget(_app(WorkOrderPartsSection(workOrderId: 5, canAdd: true,
        api: SparePartsApi(_dio(adapter), baseUrl: 'https://api.example.test'))));
    await tester.pumpAndSettle();

    expect(find.text('Add part'), findsNothing);
    expect(find.textContaining('Spare parts'), findsNothing);
    expect(adapter.requests.map((r) => r.path), isNot(contains(endsWith('/work-orders/5/parts'))));
  });

  testWidgets('an Industrial work order offers the machine list to a user who may work on it', (tester) async {
    final adapter = _JsonAdapter({
      '/work-orders/6/part-options': machineList.replaceFirst('"can_manage":false', '"has_machine":true'),
      '/work-orders/6/parts': '{"data":[{"id":1,"description":"Seal","part_number":"00123","quantity":1,"unit":"pcs","status":1,"status_label":"Requested"}]}',
    });
    await tester.pumpWidget(_app(WorkOrderPartsSection(workOrderId: 6, canAdd: true,
        api: SparePartsApi(_dio(adapter), baseUrl: 'https://api.example.test'))));
    await tester.pumpAndSettle();

    expect(find.text('Spare parts (1)'), findsOneWidget);
    expect(find.text('Add part'), findsOneWidget);

    await tester.tap(find.text('Add part'));
    await tester.pumpAndSettle();
    expect(find.text("Pick a part from the machine's list"), findsOneWidget);
    expect(find.text('00123 · Seal · A1 / 4'), findsOneWidget);
  });

  testWidgets('without work_orders.execute the list shows but nothing can be added', (tester) async {
    final adapter = _JsonAdapter({
      '/work-orders/6/part-options': machineList.replaceFirst('"can_manage":false', '"has_machine":true'),
      '/work-orders/6/parts': '{"data":[]}',
    });
    await tester.pumpWidget(_app(WorkOrderPartsSection(workOrderId: 6, canAdd: false,
        api: SparePartsApi(_dio(adapter), baseUrl: 'https://api.example.test'))));
    await tester.pumpAndSettle();

    expect(find.text('Spare parts (0)'), findsOneWidget);
    expect(find.text('Add part'), findsNothing);
  });
}

Widget _app(Widget child) => MaterialApp(
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      supportedLocales: AppLocalizations.supportedLocales,
      locale: const Locale('en'),
      home: Scaffold(body: child),
    );

Dio _dio(HttpClientAdapter adapter) => Dio()..httpClientAdapter = adapter;

class _JsonAdapter implements HttpClientAdapter {
  _JsonAdapter(this.bodies);

  final Map<String, String> bodies;
  final requests = <RequestOptions>[];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    requests.add(options);
    final match = bodies.entries.where((e) => options.uri.path.endsWith(e.key)).toList();
    return ResponseBody.fromString(
      match.isEmpty ? jsonEncode({'message': 'not found'}) : match.first.value,
      match.isEmpty ? 404 : 200,
      headers: {Headers.contentTypeHeader: [Headers.jsonContentType]},
    );
  }

  @override
  void close({bool force = false}) {}
}
