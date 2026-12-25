import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/orders/incident_dto.dart';
import 'package:tameer_client/domain/entities/requests/asset_option.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
import 'package:tameer_client/features/Roles/technician/incidents/create_incident_page.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// CLS-05 (IC-12): the phone reports one incident type, which carries its classification, and on
// a site with Industrial machines it may name the machine.
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('the types are the server\'s, in English, and only Other has no classification', () {
    expect(IncidentTypeEnum.values.map((t) => t.name), [
      'Slip', 'Leak', 'Fire', 'Theft', 'Injury', 'Accident', 'Near Miss', 'Hazard', 'Alarm',
      'Safety Incident', 'Environmental', 'Equipment Failure', 'Process Deviation',
      'Property Damage', 'Security', 'Other', //
    ]);
    expect(
      IncidentTypeEnum.values.where((t) => t.classification == null),
      [IncidentTypeEnum.other],
    );
  });

  test('an incident saved offline by an older build still sends the same thing', () {
    final old = {
      'incident_type': 'Near Miss',
      'severity': 2,
      'location': 'Hall',
      'description': 'x',
      'occurred_at': null,
    };
    expect(IncidentDto.fromJson(old).toJson(), old);

    const dto = IncidentDto(incidentType: 'Other', classification: 3, assetId: 7);
    final again = IncidentDto.fromJson(dto.toJson()).toJson();
    expect(again['classification'], 3);
    expect(again['asset_id'], 7);
  });

  test('the machines for an incident are asked for as such', () async {
    final adapter = _JsonAdapter('{"data":[],"meta":{"site_domain":2}}');
    final gateway = RemoteGateway(
      Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter,
    );
    await gateway.getAssetOptions(null, 1, null, 'incident');
    expect(adapter.requests.single.queryParameters, {'limit': 1, 'for': 'incident'});
  });

  group('the report form', () {
    late _Bloc bloc;
    late _Remote remote;

    tearDown(getIt.reset);

    Future<void> show(WidgetTester tester, {int? siteDomain}) async {
      remote = _Remote(siteDomain);
      bloc = _Bloc();
      getIt.registerSingleton<RequestRepository>(remote);
      getIt.registerFactory<OrdersBloc>(() => bloc);
      await tester.pumpWidget(
        ScreenUtilInit(
          designSize: const Size(375, 812),
          builder: (_, _) => const MaterialApp(
            locale: Locale('en'),
            localizationsDelegates: AppLocalizations.localizationsDelegates,
            supportedLocales: AppLocalizations.supportedLocales,
            home: CreateIncidentPage(),
          ),
        ),
      );
      await tester.pumpAndSettle();
    }

    Future<void> tap(WidgetTester tester, String text) async {
      await tester.ensureVisible(find.text(text));
      await tester.pumpAndSettle();
      await tester.tap(find.text(text));
      await tester.pumpAndSettle();
    }

    Future<void> describe(WidgetTester tester) async {
      await tester.enterText(find.byType(TextField).first, 'Hall 1');
      await tester.enterText(find.byType(TextField).last, 'What happened');
      await tester.pumpAndSettle();
    }

    testWidgets('a type is sent alone, with no machine field on a Facility site', (tester) async {
      await show(tester, siteDomain: 1);
      expect(find.text('Machine (optional)'), findsNothing);
      expect(find.text('Classification'), findsNothing);

      await tap(tester, 'Leak');
      await describe(tester);
      await tap(tester, 'Submit');

      final sent = bloc.sent.single.toJson();
      expect(sent['incident_type'], 'Leak');
      expect(sent.containsKey('classification'), isFalse);
      expect(sent.containsKey('asset_id'), isFalse);
    });

    testWidgets('Other needs its classification', (tester) async {
      await show(tester);
      await tap(tester, 'Other');
      expect(find.text('Classification'), findsOneWidget);
      await describe(tester);
      await tap(tester, 'Submit');
      expect(bloc.sent, isEmpty);
      expect(find.text('Please select the classification'), findsOneWidget);
      await tester.pump(const Duration(seconds: 5));
      await tester.pumpAndSettle();

      await tap(tester, 'Environment');
      await tap(tester, 'Submit');
      expect(bloc.sent.single.classification, IncidentClassificationEnum.environment.id);
    });

    testWidgets('an Industrial site offers its machines, with no request rules', (tester) async {
      await show(tester, siteDomain: 2);
      await tap(tester, 'Pick from list');
      await tap(tester, 'CNC-01 · Lathe');
      // The machine has open work and the site asks for a scan: neither matters to an incident.
      expect(find.byIcon(Icons.warning_amber_rounded), findsNothing);
      expect(find.text('Change machine'), findsOneWidget);
      expect(remote.forIncident, everyElement(isTrue));

      await describe(tester);
      await tap(tester, 'Submit');
      expect(bloc.sent.single.assetId, 7);
    });
  });
}

/// Keeps what the form sends instead of sending it.
class _Bloc extends OrdersBloc {
  _Bloc() : super(_NoRepository());

  final sent = <IncidentDto>[];

  @override
  void add(OrdersEvent event) {
    if (event is CreateIncidentEvent) sent.add(event.dto);
  }
}

class _NoRepository implements TechnicianWorkOrdersRepository {
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _Remote implements RequestRepository {
  _Remote(this.siteDomain);

  final int? siteDomain;
  final forIncident = <bool>[];

  @override
  Future<AssetOptionsResponse> getAssetOptions({
    String? search,
    int? limit,
    int? siteId,
    bool forIncident = false,
  }) async {
    this.forIncident.add(forIncident);
    return AssetOptionsResponse.fromJson({
      'data': [
        {
          'id': 7,
          'serial_number': 'CNC-01',
          'name': {'en': 'Lathe', 'ar': 'مخرطة'},
          'asset_domain': 2,
          'open_work_order': {'id': 40, 'wo_number': 'WO-0040', 'status': 4},
        },
      ],
      'meta': {'require_machine_scan': true, 'site_domain': siteDomain},
    });
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _JsonAdapter implements HttpClientAdapter {
  _JsonAdapter(this.body);

  final String body;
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
