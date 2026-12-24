import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/l10n/app_localizations_ar.dart';
import 'package:tameer_client/l10n/app_localizations_en.dart';
import 'package:tameer_client/l10n/enum_labels.dart';

// P1-42 (CLS-11, WO-10): enum labels come from the ARB files, and a technician's
// departments are all read.
void main() {
  final en = AppLocalizationsEn();
  final ar = AppLocalizationsAr();

  test('labels that were wrong read right in English', () {
    expect(enumLabel(en, AssetStatusEnum.underMaintenance), 'Under Maintenance');
    expect(enumLabel(en, IncidentSeverityEnum.moderate), 'Moderate');
    expect(enumLabel(en, WorkOrderStatusEnum.inProgress), 'In Progress');
  });

  test('every value with a label has it in Arabic too', () {
    for (final values in <List<Enum>>[
      AssetStatusEnum.values,
      IncidentSeverityEnum.values,
      IncidentClassificationEnum.values,
      IncidentTypeEnum.values,
      UserRoleEnum.values,
      WorkOrderStatusEnum.values,
      WorkOrderPriorityEnum.values,
    ]) {
      for (final value in values) {
        expect(enumLabel(en, value), isNotNull, reason: '$value');
        expect(enumLabel(ar, value), isNotEmpty, reason: '$value');
      }
    }
  });

  test('a technician lists all departments', () {
    final departments = departmentsFromJson([
      {'id': 1, 'name': {'en': 'HVAC', 'ar': 'تكييف'}},
      {'id': 2, 'name': 'Plumbing'},
      'not a department',
    ]);

    expect(departments?.map((d) => d.id), [1, 2]);
    expect(departmentsFromJson(null), isNull);
  });
}
