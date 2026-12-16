import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/l10n/app_localizations.dart';
import 'package:tameer_client/l10n/app_localizations_ar.dart';
import 'package:tameer_client/l10n/app_localizations_en.dart';

// P1-36 (MOB-21): real widget tests in place of the template's counter test, which tested a
// counter app this project never had.
Widget _app(Locale locale, Widget child) => ScreenUtilInit(
  designSize: const Size(375, 812),
  builder: (_, _) => MaterialApp(
    locale: locale,
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    supportedLocales: AppLocalizations.supportedLocales,
    home: Scaffold(body: Center(child: child)),
  ),
);

class _EnumName extends StatelessWidget {
  final LocalizedEnumMixin value;

  const _EnumName(this.value);

  @override
  Widget build(BuildContext context) => Text(value.getName(context));
}

void main() {
  testWidgets('the priority chip speaks the app language', (tester) async {
    await tester.pumpWidget(_app(const Locale('en'), const PriorityShip(priority: 1)));
    await tester.pumpAndSettle();
    expect(find.text(AppLocalizationsEn().emergency), findsOneWidget);

    await tester.pumpWidget(_app(const Locale('ar'), const PriorityShip(priority: 2)));
    await tester.pumpAndSettle();
    expect(find.text(AppLocalizationsAr().high), findsOneWidget);
  });

  testWidgets('enum labels on screen come from the ARB files (P1-42)', (tester) async {
    await tester.pumpWidget(_app(const Locale('en'), const _EnumName(AssetStatusEnum.underMaintenance)));
    await tester.pumpAndSettle();
    expect(find.text('Under Maintenance'), findsOneWidget);

    await tester.pumpWidget(_app(const Locale('ar'), const _EnumName(IncidentSeverityEnum.moderate)));
    await tester.pumpAndSettle();
    expect(find.text(AppLocalizationsAr().enumIncidentSeverityModerate), findsOneWidget);
  });
}
