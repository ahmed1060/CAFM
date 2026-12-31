import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';

/// A technician who can take a corrective request (CC-35): the server lists the active ones of
/// the request's own site and department. Written by hand: only what the picker shows.
class AssignableTechnician {
  final int id;
  final String fullName;
  final List<WorkOrderDepartment> departments;
  final int openRequests;

  const AssignableTechnician({
    required this.id,
    required this.fullName,
    this.departments = const [],
    this.openRequests = 0,
  });

  static AssignableTechnician? fromJsonOrNull(Object? json) {
    if (json is! Map<String, dynamic> || json['id'] is! int) return null;
    return AssignableTechnician(
      id: json['id'] as int,
      fullName: (json['full_name'] as String?)?.trim() ?? '',
      departments: departmentsFromJson(json['departments']) ?? const [],
      openRequests: (json['active_corrective_work_orders'] as num?)?.toInt() ?? 0,
    );
  }
}

class AssignableTechniciansResponse {
  final List<AssignableTechnician> technicians;

  const AssignableTechniciansResponse({this.technicians = const []});

  factory AssignableTechniciansResponse.fromJson(Map<String, dynamic> json) {
    final rows = valuesOf(json)['technicians'];
    return AssignableTechniciansResponse(
      technicians: [
        if (rows is List)
          for (final row in rows) ?AssignableTechnician.fromJsonOrNull(row),
      ],
    );
  }
}
