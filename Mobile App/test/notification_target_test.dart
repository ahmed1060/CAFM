import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/notifications/notification_target.dart';

// P1-35 (FRM-23, contract C5): a notification tap opens the record it is about.
void main() {
  test('an open PPM opens its details, not the QR scanner', () {
    final target = notificationTarget(kind: 'open_ppm_work_order', referenceId: 7, role: UserRoleEnum.technician);

    expect(target, isA<OrderDetailsRoute>());
    final route = target! as OrderDetailsRoute;
    expect(route.args?.workType, 1);
    expect(route.args?.orderId, 7);
  });

  test('a corrective request opens the request for a client and the order for staff', () {
    expect(notificationTarget(kind: 'corrective_work_order', referenceId: 3, role: UserRoleEnum.clientUser), isA<RequestDetailsRoute>());
    final staff = notificationTarget(kind: 'corrective_work_order', referenceId: 3, role: UserRoleEnum.supervisor);
    expect((staff! as OrderDetailsRoute).args?.workType, 2);
  });

  test('a user waiting for approval opens user management for an admin only', () {
    expect(notificationTarget(kind: 'user', referenceId: 9, role: UserRoleEnum.admin), isA<UserManagementRoute>());
    expect(notificationTarget(kind: 'user', referenceId: 9, role: UserRoleEnum.technician), isNull);
  });

  test('kinds without a screen open nothing', () {
    for (final kind in ['incident', 'other', 'work_order', 'site', null]) {
      expect(notificationTarget(kind: kind, referenceId: 5, role: UserRoleEnum.admin), isNull, reason: '$kind');
    }
    expect(notificationTarget(kind: 'open_ppm_work_order', referenceId: null, role: UserRoleEnum.admin), isNull);
  });
}
