import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/features/Roles/technician/stats/technician_stats_page.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// The bars once stood at 80, 50 and 15% whatever the numbers were.
void main() {
  Future<List<double?>> bars(WidgetTester tester, TasksByType tasks) async {
    await tester.pumpWidget(
      ScreenUtilInit(
        designSize: const Size(375, 812),
        builder: (_, _) => MaterialApp(
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          home: Scaffold(body: TaskTypeCard(tasksByType: tasks)),
        ),
      ),
    );
    await tester.pumpAndSettle();
    return [
      for (final bar in tester.widgetList<LinearProgressIndicator>(
        find.byType(LinearProgressIndicator),
      ))
        bar.value,
    ];
  }

  testWidgets('each bar is its share of all the tasks', (tester) async {
    expect(await bars(tester, const TasksByType(ppm: 1, corrective: 3)), [0.25, 0.75]);
  });

  testWidgets('no tasks yet gives empty bars', (tester) async {
    expect(await bars(tester, const TasksByType()), [0, 0]);
  });
}
