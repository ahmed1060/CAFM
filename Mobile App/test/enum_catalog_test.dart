import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tameer_client/core/utils/enum_catalog.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/enum_catalog_response.dart';
import 'package:tameer_client/domain/entities/manager/ppm_plans_response.dart';
import 'package:tameer_client/domain/entities/requests/requests_response.dart';
import 'package:tameer_client/domain/gateways/local/local_gateway.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_store.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/domain/respositories/auth_repo.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/Roles/manager/ppm_plans/ppm_plans_card.dart';
import 'package:tameer_client/features/requests/bloc/list/request_list_bloc.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/components/search_bar_widget.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// CLS-12 (IC-15): the statuses and types come from the server, so a value added there shows its
// own name on a phone that was built before it.
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  const lists = {
    'data': {
      'work_order_status': [
        {'id': 4, 'name': {'en': 'Server in progress', 'ar': 'من الخادم'}},
        {'id': 9, 'name': {'en': 'Overdue', 'ar': 'متأخر'}},
      ],
      'work_order_priority': [
        {'id': 5, 'name': {'en': 'Planned', 'ar': 'مخطط'}},
      ],
    },
  };

  setUp(EnumCatalog.instance.reset);

  void useServerLists() =>
      EnumCatalog.instance.update(EnumCatalogResponse.fromJson(lists));

  group('reading the lists', () {
    test('finds a value by its id, and keeps its two names when saved', () {
      final read = EnumCatalogResponse.fromJson(lists);
      final saved = EnumCatalogResponse.fromJson(
        jsonDecode(jsonEncode(read.toJson())) as Map<String, dynamic>,
      );
      final catalog = EnumCatalog()..update(saved);

      expect(catalog.find('work_order_status', 9)?.en, 'Overdue');
      expect(catalog.find('work_order_status', '9')?.ar, 'متأخر');
      expect(catalog.find('work_order_status', 99), isNull);
      expect(catalog.find('no_such_list', 1), isNull);
    });

    test('leaves out what it cannot read', () {
      final read = EnumCatalogResponse.fromJson({
        'data': {
          'a': [
            {'id': 1, 'name': {'en': 'One'}},
            {'id': 2},
            {'id': null, 'name': {'en': 'None', 'ar': 'لا'}},
            'text',
          ],
          'b': 'not a list',
        },
      });

      expect(read.groups.keys, ['a']);
      expect(read.groups['a']!.single.id, 1);
      expect(read.groups['a']!.single.ar, 'One');
      expect(EnumCatalogResponse.fromJson({'data': []}).groups, isEmpty);
      expect(EnumCatalogResponse.fromJson({}).groups, isEmpty);
    });

    test('an empty answer does not clear the lists', () {
      useServerLists();
      EnumCatalog.instance.update(const EnumCatalogResponse());

      expect(EnumCatalog.instance.values('work_order_status'), hasLength(2));
    });
  });

  group('loading', () {
    late LocalGatewayImpl local;

    setUp(() async {
      SharedPreferences.setMockInitialValues({});
      local = LocalGatewayImpl.withSecureStore(
        await SharedPreferences.getInstance(),
        _MemorySecureStore(),
      );
    });

    AuthRepositoryImpl repository(_Adapter adapter) => AuthRepositoryImpl(
      RemoteGateway(
        Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter,
      ),
      local,
      _NoStore(),
    );

    test('reads the lists from one address and saves them', () async {
      await local.storeToken('session-token');
      final adapter = _Adapter(jsonEncode(lists));

      await repository(adapter).loadEnumCatalog();

      expect(adapter.requests.single.path, endsWith('/api/v1/meta/enums'));
      expect(EnumCatalog.instance.find('work_order_status', 9)?.en, 'Overdue');
      expect(local.getEnumCatalog().groups.keys, contains('work_order_priority'));
    });

    test('uses the saved lists when the server cannot give them', () async {
      await local.storeToken('session-token');
      await local.saveEnumCatalog(EnumCatalogResponse.fromJson(lists));

      await repository(_Adapter('{"message":"Not found"}', status: 404)).loadEnumCatalog();

      expect(EnumCatalog.instance.find('work_order_status', 9)?.en, 'Overdue');
      expect(local.getEnumCatalog().groups, isNotEmpty);
    });

    test('asks nothing before sign-in', () async {
      final adapter = _Adapter(jsonEncode(lists));

      await repository(adapter).loadEnumCatalog();

      expect(adapter.requests, isEmpty);
    });

    test('a damaged saved copy counts as none', () async {
      SharedPreferences.setMockInitialValues({ENUM_CATALOG_KEY: '{broken'});
      final damaged = LocalGatewayImpl.withSecureStore(
        await SharedPreferences.getInstance(),
        _MemorySecureStore(),
      );

      expect(damaged.getEnumCatalog().groups, isEmpty);
    });
  });

  group('on the screen', () {
    testWidgets('a status added on the server shows its own name', (tester) async {
      useServerLists();
      await tester.pumpWidget(_app(const StatusWidget(id: 9)));
      await tester.pumpAndSettle();
      expect(find.text('Overdue'), findsOneWidget);

      await tester.pumpWidget(_app(const StatusWidget(id: 9), locale: 'ar'));
      await tester.pumpAndSettle();
      expect(find.text('متأخر'), findsOneWidget);
    });

    testWidgets('a status the app knows keeps the app name', (tester) async {
      useServerLists();
      await tester.pumpWidget(_app(const StatusWidget(id: 4)));
      await tester.pumpAndSettle();

      expect(find.text('In Progress'), findsOneWidget);
    });

    testWidgets('an unknown status is never shown as another one', (tester) async {
      await tester.pumpWidget(_app(const StatusWidget(id: 9)));
      await tester.pumpAndSettle();
      expect(find.text('—'), findsOneWidget);

      // The lists arrive while the screen is open.
      useServerLists();
      await tester.pumpAndSettle();
      expect(find.text('Overdue'), findsOneWidget);
    });

    testWidgets('an unknown priority is not shown as low', (tester) async {
      useServerLists();
      await tester.pumpWidget(_app(const PriorityShip(priority: 5)));
      await tester.pumpAndSettle();

      expect(find.text('Planned'), findsOneWidget);
    });

    testWidgets('a PPM plan card says how often it runs in words', (tester) async {
      await tester.pumpWidget(_app(const PPMCard(ppmPlan: PpmPlan(id: 1, frequency: 4, status: 1))));
      await tester.pumpAndSettle();
      expect(find.text('Frequency: Quarterly'), findsOneWidget);

      await tester.pumpWidget(
        _app(const PPMCard(ppmPlan: PpmPlan(id: 1, frequency: 4, status: 1)), locale: 'ar'),
      );
      await tester.pumpAndSettle();
      expect(find.text('التكرار: ربع سنوي'), findsOneWidget);
    });

    testWidgets('the request filter offers Overdue and sends its number', (tester) async {
      useServerLists();
      final repository = _Requests();
      final bloc = RequestListBloc(repository);
      addTearDown(bloc.close);
      await tester.pumpWidget(
        _app(BlocProvider.value(value: bloc, child: const SearchBarWidget())),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byIcon(Icons.filter_alt_outlined));
      await tester.pumpAndSettle();

      final overdue = find.text('Overdue');
      await tester.scrollUntilVisible(
        overdue,
        80,
        scrollable: find.descendant(
          of: find.byType(ListView),
          matching: find.byType(Scrollable),
        ),
      );
      await tester.tap(overdue);
      await tester.pumpAndSettle();
      await tester.tap(find.byType(ElevatedButton).last);
      await tester.pumpAndSettle();

      expect(bloc.state.status, 9);
      expect(repository.statuses, [9]);
    });
  });

  test('a list offers the app values first, then the ones only the server has', () {
    useServerLists();

    expect(
      enumIds(EnumGroup.workOrderStatus, WorkOrderStatusEnum.values.map((s) => s.id)),
      [...WorkOrderStatusEnum.values.map((s) => s.id), 9],
    );
  });
}

Widget _app(Widget child, {String locale = 'en'}) => ScreenUtilInit(
  designSize: const Size(375, 812),
  builder: (_, _) => MaterialApp(
    locale: Locale(locale),
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    supportedLocales: AppLocalizations.supportedLocales,
    home: Scaffold(body: SingleChildScrollView(child: child)),
  ),
);

class _Requests implements RequestRepository {
  final statuses = <int?>[];

  @override
  Future<RequestsResponse> getRequests(int page, int? status) async {
    statuses.add(status);
    throw Exception('offline');
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _NoStore implements TechnicianOfflineStore {
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _MemorySecureStore implements SecureValueStore {
  final values = <String, String>{};

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String value) async => values[key] = value;

  @override
  Future<void> delete(String key) async => values.remove(key);
}

class _Adapter implements HttpClientAdapter {
  _Adapter(this.body, {this.status = 200});

  final String body;
  final int status;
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
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}
