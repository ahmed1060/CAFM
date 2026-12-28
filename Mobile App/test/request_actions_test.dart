import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/entities/general_response.dart';
import 'package:tameer_client/domain/entities/requests/assignable_technician.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/requests/details/request_action.dart';
import 'package:tameer_client/features/requests/details/request_actions.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// CC-35: the next step of a corrective request, from the app.
void main() {
  // What a site manager or an admin has, and what a supervisor has.
  const manager = [
    'corrective_requests.assign',
    'corrective_requests.change_status',
    'corrective_requests.close',
    'work_orders.assign',
    'work_orders.execute',
    'work_orders.act_on_behalf',
  ];
  const supervisor = [...manager, 'work_orders.resume'];

  List<RequestAction> actions(
    List<String>? permissions,
    int status, {
    int? type = 2,
    Map<String, dynamic>? unavailable,
  }) => RequestAction.of(
    User(id: 1, permissions: permissions),
    RequestOrder(
      id: 9,
      status: status,
      workOrderType: type,
      technicianUnavailable: unavailable,
    ),
  );

  group('which steps are offered', () {
    test('each status has the steps of the web', () {
      expect(actions(supervisor, 1), [RequestAction.assign]);
      for (final status in [2, 3, 4, 7]) {
        expect(actions(supervisor, status), [RequestAction.doTheWork]);
      }
      expect(actions(supervisor, 5), [
        RequestAction.resume,
        RequestAction.changeTechnician,
      ]);
      expect(actions(supervisor, 6), [
        RequestAction.approveAndClose,
        RequestAction.sendBack,
        RequestAction.assignAnother,
      ]);
      expect(actions(supervisor, 8), isEmpty);
    });

    test('work on hold with nobody to do it is assigned before it goes on', () {
      expect(actions(supervisor, 5, unavailable: {'reason': 'inactive'}), [
        RequestAction.assign,
      ]);
    });

    test('a permission taken away on the Roles screen takes its button', () {
      expect(actions(manager, 5), [RequestAction.changeTechnician]);
      expect(
        actions([...manager]..remove('corrective_requests.close'), 6),
        [RequestAction.sendBack, RequestAction.assignAnother],
      );
      // The server asks for work_orders.assign, the web for corrective_requests.assign.
      for (final permission in [
        'corrective_requests.assign',
        'work_orders.assign',
      ]) {
        final left = [...manager]..remove(permission);
        expect(actions(left, 1), isEmpty, reason: permission);
        expect(actions(left, 6), [RequestAction.approveAndClose]);
      }
    });

    test('a client, a technician and a user saved without permissions see none', () {
      for (final status in [1, 2, 3, 4, 5, 6, 7, 8]) {
        expect(actions(['corrective_requests.create'], status), isEmpty);
        expect(
          actions([
            'corrective_requests.change_status',
            'work_orders.execute',
          ], status),
          isEmpty,
        );
        expect(actions(null, status), isEmpty);
      }
      expect(
        RequestAction.of(null, const RequestOrder(id: 9, status: 6)),
        isEmpty,
      );
    });

    test('a PPM in the list has none of them', () {
      expect(actions(supervisor, 6, type: 1), isEmpty);
    });
  });

  test('the calls go where the server listens', () async {
    final adapter = _JsonAdapter('{"message":"done"}');
    final gateway = RemoteGateway(
      Dio(BaseOptions(baseUrl: 'https://api.example.test'))
        ..httpClientAdapter = adapter,
    );

    await gateway.getAssignableTechnicians(9);
    await gateway.reassignSameTechnician(9, {'remarks': 'Clean the area'});
    await gateway.closeRequest(9);

    expect(
      adapter.requests.map((request) => '${request.method} ${request.path}'),
      [
        'GET /api/v1/corrective-work-orders/9/technicians',
        'POST /api/v1/corrective-work-orders/9/reassign-same',
        'POST /api/v1/corrective-work-orders/9/close',
      ],
    );
    expect(adapter.requests[0].queryParameters, {'per_page': 100});
    expect(adapter.requests[1].data, {'remarks': 'Clean the area'});
  });

  test('the technicians of the server parse, a bad row is left out', () {
    final response = AssignableTechniciansResponse.fromJson({
      'technicians': [
        {
          'id': 5,
          'full_name': 'Sample One',
          'departments': [
            {
              'id': 1,
              'name': {'en': 'Maintenance', 'ar': 'الصيانة'},
            },
          ],
          'active_corrective_work_orders': 3,
        },
        {'full_name': 'No id'},
        {'id': 6, 'full_name': null},
      ],
      'meta': {'total': 3},
    });

    expect(response.technicians.map((technician) => technician.id), [5, 6]);
    expect(response.technicians.first.openRequests, 3);
    expect(response.technicians.first.departments.single.name?.en, 'Maintenance');
    expect(AssignableTechniciansResponse.fromJson({}).technicians, isEmpty);
  });

  group('the buttons', () {
    late _Repository repository;
    late int changes;

    setUp(() {
      repository = _Repository();
      changes = 0;
    });

    Future<void> show(WidgetTester tester, RequestOrder request) async {
      await tester.pumpWidget(
        ScreenUtilInit(
          designSize: const Size(375, 812),
          builder: (_, _) => MaterialApp(
            localizationsDelegates: AppLocalizations.localizationsDelegates,
            supportedLocales: AppLocalizations.supportedLocales,
            home: Scaffold(
              body: SingleChildScrollView(
                child: RequestActions(
                  request: request,
                  user: const User(id: 1, permissions: supervisor),
                  onChanged: () => changes++,
                  repository: repository,
                ),
              ),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
    }

    const inReview = RequestOrder(
      id: 9,
      status: 6,
      workOrderType: 2,
      assignedTo: AssignedTo(id: 5, fullName: 'Sample One'),
    );

    testWidgets('closing asks first', (tester) async {
      await show(tester, inReview);
      await tester.tap(find.text('Approve and close'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('No'));
      await tester.pumpAndSettle();
      expect(repository.calls, isEmpty);

      await tester.tap(find.text('Approve and close'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Yes'));
      await tester.pumpAndSettle();
      expect(repository.calls, ['close 9']);
      expect(changes, 1);
    });

    testWidgets('sending back needs the reason', (tester) async {
      await show(tester, inReview);
      await tester.tap(find.text('Send back to the same technician'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Send back'));
      await tester.pumpAndSettle();
      expect(find.text('This field is required'), findsOneWidget);
      expect(repository.calls, isEmpty);

      await tester.enterText(find.byType(TextField), '  Clean the area ');
      await tester.tap(find.text('Send back'));
      await tester.pumpAndSettle();
      expect(repository.calls, ['send back 9: Clean the area']);
      expect(changes, 1);
    });

    testWidgets('whoever has the work now can not be picked again', (tester) async {
      await show(tester, inReview);
      await tester.tap(find.text('Assign to another technician'));
      await tester.pumpAndSettle();
      FilledButton button() => tester.widget(find.byType(FilledButton));

      await tester.tap(find.text('Sample One'));
      await tester.pumpAndSettle();
      expect(button().onPressed, isNull);

      await tester.tap(find.text('Sample Two'));
      await tester.pumpAndSettle();
      await tester.tap(find.byType(FilledButton));
      await tester.pumpAndSettle();
      expect(repository.calls, ['assign 9 to 6']);
      expect(changes, 1);
    });

    testWidgets('no button at all once the request is closed', (tester) async {
      await show(
        tester,
        const RequestOrder(id: 9, status: 8, workOrderType: 2),
      );
      expect(find.byType(ElevatedButton), findsNothing);
    });
  });
}

class _Repository extends Fake implements RequestRepository {
  final calls = <String>[];

  @override
  Future<AssignableTechniciansResponse> getAssignableTechnicians(
    int requestId,
  ) async => const AssignableTechniciansResponse(
    technicians: [
      AssignableTechnician(id: 5, fullName: 'Sample One'),
      AssignableTechnician(id: 6, fullName: 'Sample Two', openRequests: 2),
    ],
  );

  GeneralResponse _done(String call) {
    calls.add(call);
    return GeneralResponse();
  }

  @override
  Future<GeneralResponse> assignTechnician(
    int requestId,
    int technicianId,
  ) async => _done('assign $requestId to $technicianId');

  @override
  Future<GeneralResponse> sendBackToTechnician(
    int requestId,
    String remarks,
  ) async => _done('send back $requestId: $remarks');

  @override
  Future<GeneralResponse> closeRequest(int requestId) async =>
      _done('close $requestId');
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
