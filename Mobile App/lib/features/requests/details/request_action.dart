import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';

/// What the signed-in user can do with a corrective request from the app (CC-35): the steps the
/// web offers, by the same permissions, so the Roles screen opens or closes each one.
enum RequestAction {
  assign,
  changeTechnician,
  resume,
  approveAndClose,
  sendBack,
  assignAnother,
  doTheWork;

  static List<RequestAction> of(User? user, RequestOrder request) {
    final type = request.workOrderType;
    if (type != null && type != WorkOrderTypeEnum.corrective.id) return const [];
    bool can(String permission) =>
        user?.permissions?.contains(permission) ?? false;

    // The server asks for the second one, the web shows its buttons by the first.
    final canAssign =
        can('corrective_requests.assign') && can('work_orders.assign');
    final noTechnician = request.technicianUnavailable != null;

    switch (WorkOrderStatusEnum.values
        .where((status) => status.id == request.status)
        .firstOrNull) {
      case WorkOrderStatusEnum.submitted:
        return [if (canAssign) assign];
      case WorkOrderStatusEnum.assigned:
      case WorkOrderStatusEnum.responding:
      case WorkOrderStatusEnum.inProgress:
      case WorkOrderStatusEnum.reassigned:
        return [
          if (can('work_orders.execute') && can('work_orders.act_on_behalf'))
            doTheWork,
        ];
      case WorkOrderStatusEnum.onHold:
        return [
          // Work goes on only once somebody has it (CC-28).
          if (can('work_orders.resume') && !noTechnician) resume,
          if (canAssign) noTechnician ? assign : changeTechnician,
        ];
      case WorkOrderStatusEnum.pendingReview:
        return [
          if (can('corrective_requests.close')) approveAndClose,
          if (canAssign && can('corrective_requests.change_status')) sendBack,
          if (canAssign) assignAnother,
        ];
      case WorkOrderStatusEnum.closed:
      case null:
        return const [];
    }
  }
}
