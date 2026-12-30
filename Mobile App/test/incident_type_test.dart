import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/orders/incident_dto.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
import 'package:tameer_client/features/Roles/technician/incidents/create_incident_page.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// CLS-05 (IC-12): the phone reports one incident type, which carries its classification.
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

    const dto = IncidentDto(incidentType: 'Other', classification: 3);
    final again = IncidentDto.fromJson(dto.toJson()).toJson();
    expect(again['classification'], 3);
  });

  group('the report form', () {
    late _Bloc bloc;

    tearDown(getIt.reset);

    Future<void> show(WidgetTester tester) async {
      bloc = _Bloc();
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

    testWidgets('a type is sent alone', (tester) async {
      await show(tester);
      expect(find.text('Classification'), findsNothing);

      await tap(tester, 'Leak');
      await describe(tester);
      await tap(tester, 'Submit');

      final sent = bloc.sent.single.toJson();
      expect(sent['incident_type'], 'Leak');
      expect(sent.containsKey('classification'), isFalse);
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
