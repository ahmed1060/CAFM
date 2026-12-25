import 'dart:io';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hive/hive.dart';
import 'package:tameer_client/core/network/network_info.dart';
import 'package:tameer_client/core/utils/response_extension.dart' as app;
import 'package:tameer_client/domain/entities/general_response.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_dto.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_response.dart';
import 'package:tameer_client/domain/entities/orders/meter_reading.dart';
import 'package:tameer_client/domain/entities/orders/order.dart' as orders;
import 'package:tameer_client/domain/entities/orders/orders_response.dart';
import 'package:tameer_client/domain/entities/requests/asset_option.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_constants.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_store.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/ppm_counter_field.dart';
import 'package:tameer_client/features/requests/details/request_machine_card.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// V7 / CAFM Industrial on the phone: Change machine on a request's details (S2) and the counter
// reading when a running-hours PPM is finished (S4).
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('the counter', () {
    test('is read in English and Arabic digits, and nothing else passes', () {
      expect(parseCounter('1500'), 1500);
      expect(parseCounter(' 1500.5 '), 1500.5);
      expect(parseCounter('١٥٠٠٫٥'), 1500.5);
      expect(parseCounter(''), isNull);
      expect(parseCounter('.'), isNull);
      expect(parseCounter('12.'), isNull);
      expect(parseCounter('-3'), isNull);
      expect(formatHours(1500), '1500');
      expect(formatHours(1500.5), '1500.5');
    });

    test('is asked for only on a PPM of a running-hours plan', () {
      Map<String, dynamic> ppm(Object? plan) => {
        'id': 9,
        'work_order_type': 1,
        'asset': {'id': 7},
        'ppm_plan': plan,
      };
      final hours = orders.Order.fromJson(ppm({'id': 3, 'hours_interval': 500}));
      expect(hours.needsCounterReading, isTrue);
      expect(orders.Order.fromJson(ppm({'id': 3, 'hours_interval': null})).needsCounterReading, isFalse);
      expect(orders.Order.fromJson(ppm(null)).needsCounterReading, isFalse);
      expect(hours.toJson()['ppm_plan'], {'id': 3, 'hours_interval': 500});
    });

    test('goes to the machine with the work order it belongs to', () async {
      final adapter = _JsonAdapter('{"message":"Reading recorded","data":{"id":1}}');
      final gateway = RemoteGateway(
        Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter,
      );

      const online = MeterReadingDto(assetId: 7, reading: 1500);
      await gateway.recordMeterReading(7, online.toBody(workOrderId: 9));

      expect(adapter.requests.single.method, 'POST');
      expect(adapter.requests.single.path, endsWith('/assets/7/meter-readings'));
      // Online the server's clock says when it was read.
      expect(adapter.requests.single.data, {'reading': 1500.0, 'work_order_id': 9});

      final offline = MeterReadingDto(
        assetId: 7,
        reading: 1500,
        readAt: DateTime.utc(2026, 12, 24, 8),
      );
      expect(offline.toBody(workOrderId: 9)['read_at'], '2026-12-24T08:00:00.000Z');
    });

    test('the last reading is read from the machine, and none is null', () {
      expect(
        MeterReadingsResponse.fromJson({
          'data': {'current_hours': 1234.5},
        }).currentHours,
        1234.5,
      );
      expect(
        MeterReadingsResponse.fromJson({
          'data': {'current_hours': null},
        }).currentHours,
        isNull,
      );
    });
  });

  group('finishing a running-hours PPM', () {
    late Directory hiveDir;
    late TechnicianOfflineStore store;

    setUp(() async {
      hiveDir = Directory.systemTemp.createTempSync('counter_test');
      Hive.init(hiveDir.path);
      await Hive.openBox<String>(TechnicianOfflineConstants.hiveBoxName);
      store = TechnicianOfflineStore();
    });

    tearDown(() async {
      await Hive.close();
      hiveDir.deleteSync(recursive: true);
    });

    TechnicianWorkOrdersRepositoryImpl repository(_Remote remote, _Network network) =>
        TechnicianWorkOrdersRepositoryImpl(remote, store, network, currentUserId: () => 1);

    const dto = CompleteOrderDto(notes: 'Done', photos: []);
    const reading = MeterReadingDto(assetId: 7, reading: 1500);

    test('online sends the reading before the finish', () async {
      final remote = _Remote();
      await repository(remote, _Network(true)).completePpmOrder(9, dto, reading: reading);
      expect(remote.calls, ['reading 9/7=1500.0', 'finish 9']);
    });

    test('a refused reading leaves the PPM open', () async {
      final remote = _Remote()..readingError = app.ValidationException('The counter can\'t go down.');
      await expectLater(
        repository(remote, _Network(true)).completePpmOrder(9, dto, reading: reading),
        throwsA(isA<app.ValidationException>()),
      );
      expect(remote.calls, ['reading 9/7=1500.0']);
    });

    test('offline keeps the reading and when it was read, and sends it once', () async {
      final remote = _Remote();
      final network = _Network(false);
      final repo = repository(remote, network);
      await repo.completePpmOrder(9, dto, reading: reading);
      expect(remote.calls, isEmpty);

      // The reading arrives, then the network drops before the finish: only the finish is
      // tried again.
      network.connected = true;
      remote.finishError = app.CantReachServerException();
      await repo.syncPendingOfflineChanges();
      expect(remote.calls, ['reading 9/7=1500.0', 'finish 9']);
      expect(remote.lastReadAt, isNotNull);
      expect(store.readPendingOperations(), hasLength(1));

      remote.finishError = null;
      await repo.syncPendingOfflineChanges();
      expect(remote.calls, ['reading 9/7=1500.0', 'finish 9', 'finish 9']);
      expect(store.readPendingOperations(), isEmpty);
    });

    test('a refused queued reading sets the finish aside with the server\'s reason', () async {
      final remote = _Remote();
      final network = _Network(false);
      final repo = repository(remote, network);
      await repo.completePpmOrder(9, dto, reading: reading);

      network.connected = true;
      remote.readingError = app.ValidationException('The counter can\'t go down.');
      await repo.syncPendingOfflineChanges();

      expect(remote.calls, ['reading 9/7=1500.0']);
      expect(store.readPendingOperations(), isEmpty);
      expect(store.readFailedOperations().single['failedReason'], 'The counter can\'t go down.');
    });

    test('a finish queued with no reading still goes through', () async {
      final remote = _Remote();
      final network = _Network(false);
      final repo = repository(remote, network);
      await repo.completePpmOrder(9, dto);

      network.connected = true;
      await repo.syncPendingOfflineChanges();
      expect(remote.calls, ['finish 9']);
    });

    test('the last reading is only a hint: offline or on an error there is none', () async {
      final remote = _Remote()..hours = 1200;
      expect(await repository(remote, _Network(true)).lastMachineHours(7), 1200);
      expect(await repository(remote, _Network(false)).lastMachineHours(7), isNull);
      remote.hoursError = app.ForbiddenException();
      expect(await repository(remote, _Network(true)).lastMachineHours(7), isNull);
    });

    test('refreshing the list keeps the checklist read with the order', () async {
      await store.cacheOrderDetail(
        orders.Order.fromJson({
          'id': 9,
          'work_order_type': 1,
          'status': 2,
          'tasks': [
            {'id': 1},
          ],
          'ppm_plan': {'id': 3, 'hours_interval': 500},
        }),
      );
      final remote = _Remote()
        ..list = OrdersResponse(
          requests: [
            orders.Order.fromJson({'id': 9, 'work_order_type': 1, 'status': 4}),
          ],
        );

      await repository(remote, _Network(true)).getTechnicianOrders(1);

      final cached = store.readOrderDetail(9)!;
      expect(cached.status, 4);
      expect(cached.tasks, hasLength(1));
      expect(cached.ppmPlan?.hoursInterval, 500);
    });

    testWidgets('the field shows the last reading and says what is wrong', (tester) async {
      final controller = TextEditingController();
      addTearDown(controller.dispose);
      double? last;
      String? problem;
      await tester.pumpWidget(
        _app(
          Column(
            children: [
              PpmCounterField(
                assetId: 7,
                controller: controller,
                onLastHours: (hours) => last = hours,
                repository: _LastHours(1200),
              ),
              Builder(
                builder: (context) => TextButton(
                  onPressed: () => problem = counterProblem(context, controller.text, last),
                  child: const Text('check'),
                ),
              ),
            ],
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Last reading: 1200 h'), findsOneWidget);

      Future<String?> check(String text) async {
        await tester.enterText(find.byType(TextField), text);
        await tester.tap(find.text('check'));
        await tester.pump();
        return problem;
      }

      expect(await check(''), 'Enter the counter reading');
      expect(await check('1199'), "The counter can't be lower than the last reading (1200 h)");
      expect(await check('1200'), isNull);
    });
  });

  group('the machine on a request', () {
    RequestOrder request({Object? asset, int status = 2, int serviceClass = 2}) => RequestOrder.fromJson({
      'id': 40,
      'status': status,
      'site_id': 5,
      'department': {'id': 1, 'service_class': serviceClass, 'name': 'Maintenance'},
      'asset': asset,
      if (asset != null) 'machine_source': 2,
      if (asset != null) 'machine_note': 'Sticker damaged',
    });
    const lathe = {
      'id': 7,
      'serial_number': 'CNC-01',
      'name': {'en': 'Lathe', 'ar': 'مخرطة'},
      'asset_domain': 2,
    };

    Future<void> show(
      WidgetTester tester,
      RequestOrder order, {
      bool canChange = true,
      _Remote? remote,
      String role = 'supervisor',
      VoidCallback? onChanged,
    }) async {
      await tester.pumpWidget(
        _app(
          RequestMachineCard(
            request: order,
            canChange: canChange,
            roleId: role,
            onChanged: onChanged ?? () {},
            repository: remote ?? _Remote(),
          ),
        ),
      );
      await tester.pumpAndSettle();
    }

    test('the change is a PUT, and removing the machine sends asset_id null', () async {
      final adapter = _JsonAdapter('{"message":"ok","data":{"id":40,"asset_id":null}}');
      final gateway = RemoteGateway(
        Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter,
      );
      await gateway.changeRequestMachine(40, {'asset_id': null});
      adapter.body = '{"data":[]}';
      await gateway.getAssetOptions(null, 1, 5);

      expect(adapter.requests.first.method, 'PUT');
      expect(adapter.requests.first.path, endsWith('/corrective-work-orders/40/machine'));
      expect(adapter.requests.first.data, {'asset_id': null});
      // The list is the request's own site.
      expect(adapter.requests.last.queryParameters, {'limit': 1, 'site_id': 5});
    });

    testWidgets('shows how it was chosen to every viewer, with no button', (tester) async {
      await show(tester, request(asset: lathe), canChange: false);
      expect(find.text('CNC-01 · Lathe'), findsOneWidget);
      expect(find.text('Picked from the list · Sticker damaged'), findsOneWidget);
      expect(find.text('Change machine'), findsNothing);
    });

    testWidgets('a closed request keeps its machine', (tester) async {
      await show(tester, request(asset: lathe, status: 8));
      expect(find.text('CNC-01 · Lathe'), findsOneWidget);
      expect(find.text('Change machine'), findsNothing);
    });

    testWidgets('no card with no machine for a viewer, or on a Soft department', (tester) async {
      await show(tester, request(), canChange: false);
      expect(find.text('Machine'), findsNothing);
      await show(tester, request(serviceClass: 1));
      expect(find.text('Machine'), findsNothing);
    });

    testWidgets('a supervisor picks another machine and saves it', (tester) async {
      final remote = _Remote()
        ..options = AssetOptionsResponse(
          data: [AssetOption.fromJson(lathe)],
          meta: const AssetOptionsMeta(requireMachineScan: true),
        );
      var reloaded = false;
      await show(tester, request(), remote: remote, onChanged: () => reloaded = true);

      await tester.tap(find.text('Pick from list'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Pick from list').last);
      await tester.pumpAndSettle();
      await tester.tap(find.text('CNC-01 · Lathe'));
      await tester.pumpAndSettle();
      expect(remote.optionSites, everyElement(5));

      // A scan-only site: staff say why the machine was picked from the list.
      await tester.enterText(find.byType(TextField), 'Sticker damaged');
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Save machine'));
      await tester.tap(find.text('Save machine'));
      await tester.pumpAndSettle();

      expect(remote.calls, ['machine 40=7 null Sticker damaged']);
      expect(reloaded, isTrue);
      expect(find.text('Save machine'), findsNothing);
    });

    testWidgets('a supervisor takes the machine off', (tester) async {
      final remote = _Remote();
      await show(tester, request(asset: lathe), remote: remote);
      await tester.tap(find.text('Change machine'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Take the machine off this request'));
      await tester.pumpAndSettle();
      expect(remote.calls, ['machine 40=null null null']);
    });
  });
}

Widget _app(Widget child) => ScreenUtilInit(
  designSize: const Size(375, 812),
  builder: (_, _) => MaterialApp(
    locale: const Locale('en'),
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    supportedLocales: AppLocalizations.supportedLocales,
    home: Scaffold(body: SingleChildScrollView(child: child)),
  ),
);

class _Network implements NetworkInfo {
  _Network(this.connected);

  bool connected;

  @override
  Future<bool> get isConnected async => connected;
}

class _LastHours implements TechnicianWorkOrdersRepository {
  _LastHours(this.hours);

  final double hours;

  @override
  Future<double?> lastMachineHours(int assetId) async => hours;

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

/// Records what reaches the server.
class _Remote implements RequestRepository {
  final calls = <String>[];
  final optionSites = <int?>[];
  Exception? readingError;
  Exception? finishError;
  Exception? hoursError;
  double? hours;
  DateTime? lastReadAt;
  OrdersResponse list = const OrdersResponse(requests: []);
  AssetOptionsResponse options = const AssetOptionsResponse(data: []);

  @override
  Future<GeneralResponse> recordMeterReading(int workOrderId, MeterReadingDto reading) async {
    calls.add('reading $workOrderId/${reading.assetId}=${reading.reading}');
    lastReadAt = reading.readAt;
    if (readingError != null) throw readingError!;
    return GeneralResponse();
  }

  @override
  Future<CompleteOrderResponse> completePpmOrder(int id, CompleteOrderDto dto) async {
    calls.add('finish $id');
    if (finishError != null) throw finishError!;
    return CompleteOrderResponse.fromJson({});
  }

  @override
  Future<double?> getMachineHours(int assetId) async {
    if (hoursError != null) throw hoursError!;
    return hours;
  }

  @override
  Future<OrdersResponse> getTechnicianOrders(int? workOrderType) async => list;

  @override
  Future<AssetOptionsResponse> getAssetOptions({
    String? search,
    int? limit,
    int? siteId,
    bool forIncident = false,
  }) async {
    optionSites.add(siteId);
    return options;
  }

  @override
  Future<GeneralResponse> changeRequestMachine(
    int requestId, {
    int? assetId,
    String? scanToken,
    String? machineNote,
  }) async {
    calls.add('machine $requestId=$assetId $scanToken $machineNote');
    return GeneralResponse();
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _JsonAdapter implements HttpClientAdapter {
  _JsonAdapter(this.body);

  String body;
  final requests = <RequestOptions>[];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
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
