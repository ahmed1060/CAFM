import 'package:auto_route/auto_route.dart';

import '../../core/routes/app_router.dart';
import '../../core/utils/enums.dart';

/// Where tapping a notification goes, from its reference kind (P1-35, contract C5).
/// Null means the notification opens nothing: the app has no screen for it
/// (incidents and sites are on the web only, `other` points at nothing).
PageRouteInfo? notificationTarget({
  required String? kind,
  required int? referenceId,
  required UserRoleEnum? role,
}) {
  final id = referenceId;
  if (id == null || id == 0) return null;
  switch (kind) {
    case 'corrective_work_order':
      return role == UserRoleEnum.clientUser
          ? RequestDetailsRoute(requestId: id)
          : OrderDetailsRoute(orderId: id, workType: 2);
    case 'open_ppm_work_order':
      // Clients don't work on PPMs; everyone else opens the PPM's details (FRM-23).
      return role == UserRoleEnum.clientUser
          ? null
          : OrderDetailsRoute(orderId: id, workType: 1);
    case 'user':
      // A user waiting for approval: the user list, for those who manage users.
      return role == UserRoleEnum.admin ? const UserManagementRoute() : null;
    default:
      return null;
  }
}
