import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/manager/manager_report_response.dart';
import 'package:tameer_client/features/Roles/manager/reports/report_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// P1-29: the manager report reads no_sla_count and shows it on the SLA card.
void main() {
  final en = lookupAppLocalizations(const Locale('en'));
  final ar = lookupAppLocalizations(const Locale('ar'));

  test('the report reads how much completed work had no SLA', () {
    final kpis = Kpis.fromJson({
      'total_requests': 61,
      'sla_compliance_percent': 80,
      'no_sla_count': 4,
    });

    expect(kpis.noSlaCount, 4);
    expect(kpis.toJson()['no_sla_count'], 4);
    expect(slaKpiSubtitle(en, kpis), '4 done with no SLA');
    expect(slaKpiSubtitle(ar, kpis), '4 اكتملت بدون SLA');
  });

  test('an older server without the field keeps the old subtitle', () {
    final kpis = Kpis.fromJson({'sla_compliance_percent': 100});

    expect(kpis.noSlaCount, isNull);
    expect(slaKpiSubtitle(en, kpis), 'maintenance only');
    expect(slaKpiSubtitle(ar, kpis), 'الصيانة فقط');
  });

  test('the resolution times are written with the user\'s units', () {
    expect(resolutionBucketLabel(en, '1-6h'), '1-6h');
    expect(resolutionBucketLabel(ar, '1-6h'), '1-6 س');
    expect(resolutionBucketLabel(ar, '1-3d'), '1-3 ي');
    expect(resolutionBucketLabel(ar, '3d+'), '3+ ي');
    // Something new from the server is shown as it came.
    expect(resolutionBucketLabel(ar, 'later'), 'later');
    expect(resolutionBucketLabel(ar, null), '');
  });
}
