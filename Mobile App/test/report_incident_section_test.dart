import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/features/general_components/report_incident_card.dart';

void main() {
  User user(String role, List<String>? permissions) =>
      User(id: 1, roleId: role, permissions: permissions);

  test('the incident card shows for any role that may report one', () {
    for (final role in UserRoleEnum.values) {
      expect(ReportIncidentSection.isShown(user(role.id, ['incidents.create'])), isTrue);
      expect(ReportIncidentSection.isShown(user(role.id, ['incidents.view_list'])), isFalse);
    }
    expect(ReportIncidentSection.isShown(null), isFalse);
    // Saved before the sign-in gave permissions.
    expect(ReportIncidentSection.isShown(user(UserRoleEnum.technician.id, null)), isTrue);
  });

  test('on the requests page it is for a role with no home page', () {
    bool shown(UserRoleEnum role) => ReportIncidentSection.isShown(
          user(role.id, ['incidents.create']),
          onlyWithoutHome: true,
        );
    expect(shown(UserRoleEnum.admin), isTrue);
    expect(shown(UserRoleEnum.clientUser), isFalse);
    expect(shown(UserRoleEnum.technician), isFalse);
  });
}
