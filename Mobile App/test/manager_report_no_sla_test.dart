import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/manager/manager_report_response.dart';
import 'package:tameer_client/features/Roles/manager/reports/report_widget.dart';

// P1-29: the manager report reads no_sla_count and shows it on the SLA card.
void main() {
  test('the report reads how much completed work had no SLA', () {
    final kpis = Kpis.fromJson({
      'total_requests': 61,
      'sla_compliance_percent': 80,
      'no_sla_count': 4,
    });

    expect(kpis.noSlaCount, 4);
    expect(kpis.toJson()['no_sla_count'], 4);
    expect(slaKpiSubtitle(kpis), '4 done with no SLA');
  });

  test('an older server without the field keeps the old subtitle', () {
    final kpis = Kpis.fromJson({'sla_compliance_percent': 100});

    expect(kpis.noSlaCount, isNull);
    expect(slaKpiSubtitle(kpis), 'maintenance only');
  });
}
