import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hive/hive.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_constants.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_store.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
import 'package:tameer_client/features/Roles/technician/home/components/offline_failures_banner.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/order_card.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/work_type_info_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

void main() {
  late TechnicianOfflineStore store;

  setUp(() async {
    await Hive.openBox<String>(
      TechnicianOfflineConstants.hiveBoxName,
      bytes: Uint8List(0),
    );
    store = TechnicianOfflineStore();
  });

  tearDown(Hive.close);

  Future<void> show(WidgetTester tester, Widget child) => tester.pumpWidget(
        ScreenUtilInit(
          designSize: const Size(390, 844),
          builder: (_, _) => MaterialApp(
            localizationsDelegates: AppLocalizations.localizationsDelegates,
            supportedLocales: AppLocalizations.supportedLocales,
            home: Scaffold(body: SingleChildScrollView(child: child)),
          ),
        ),
      );

  const change = {
    'id': 'a',
    'type': TechnicianPendingMutationTypes.completeCorrective,
    'payload': {'orderId': 210},
  };

  testWidgets('a refusal shows while the home page is open, in plain words', (tester) async {
    await show(tester, OfflineFailuresBanner(store: store));
    expect(find.byType(ListTile), findsNothing);

    await store.markOperationFailed(change, 'Only the assigned technician can act.');
    await tester.pumpAndSettle();

    await tester.tap(find.byType(ListTile));
    await tester.pumpAndSettle();
    expect(find.text('Finish the work #210'), findsOneWidget);
    expect(find.text('Only the assigned technician can act.'), findsOneWidget);

    await tester.tap(find.text('Dismiss'));
    await tester.pumpAndSettle();
    expect(find.byType(ListTile), findsNothing);
  });

  test('knows which work order still has something to send', () async {
    await store.enqueueOperation(change);

    expect(store.hasPendingFor(210), isTrue);
    expect(store.hasPendingFor(211), isFalse);
  });

  testWidgets('an order without a priority shows no priority row', (tester) async {
    await show(tester, const WorkTypeInfoWidget(order: Order(id: 1, status: 4)));
    await tester.pumpAndSettle();
    expect(find.text('Priority'), findsNothing);

    await show(tester, const WorkTypeInfoWidget(order: Order(id: 1, status: 4, priority: 2)));
    await tester.pumpAndSettle();
    expect(find.text('Priority'), findsOneWidget);
    expect(find.text('High'), findsOneWidget);
  });

  test('a PPM on hold or closed opens without a scan', () {
    bool scan(int type, int status) =>
        OrderCard.needsScan(Order(id: 1, workOrderType: type, status: status));

    expect([scan(1, 2), scan(1, 3), scan(1, 4), scan(1, 9)], everyElement(isTrue));
    expect([scan(1, 5), scan(1, 8), scan(2, 4)], everyElement(isFalse));
  });
}
