import 'package:auto_route/auto_route.dart';

import '../../core/routes/app_router.dart';
import '../../core/utils/enums.dart';

/// Where tapping a notification goes, from its reference kind (P1-35, contract C5).
/// Null means the notification opens nothing: the app has no screen for it
/// (incidents, sites and users are on the web only, `other` points at nothing).
PageRouteInfo? notificationTarget({
  required String? kind,
  required int? referenceId,
  required UserRoleEnum? role,
}) {
  final id = referenceId;
  if (id == null || id == 0) return null;
  switch (kind) {
    case 'corrective_work_order':
      // A technician does the work; everyone else follows the request, and takes the next
      // step of it there (CC-35).
      return role == null || role == UserRoleEnum.technician
          ? OrderDetailsRoute(orderId: id, workType: 2)
          : RequestDetailsRoute(requestId: id);
    case 'open_ppm_work_order':
      // Clients don't work on PPMs; everyone else opens the PPM's details (FRM-23).
      return role == UserRoleEnum.clientUser
          ? null
          : OrderDetailsRoute(orderId: id, workType: 1);
    default:
      return null;
  }
}
