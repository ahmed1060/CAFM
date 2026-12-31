import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/tasks/tasks_response.dart';
import 'package:tameer_client/domain/entities/orders/order.dart' show WorkOrderDepartment, departmentsFromJson;

part 'task_response.g.dart';

@JsonSerializable()
class TaskResponse {
  final String? message;
  final Task? task;
  @JsonKey(name: 'available_technicians')
  final List<AvailableTechnicians>? availableTechnicians;

  const TaskResponse({
    this.message,
    this.task,
    this.availableTechnicians,
  });

  factory TaskResponse.fromJson(Map<String, dynamic> json) =>
      _$TaskResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$TaskResponseToJson(this);
}

@JsonSerializable()
class AvailableTechnicians {
  final int? id;
  @JsonKey(name: 'full_name')
  final String? fullName;
  @JsonKey(fromJson: Name.fromJsonOrNull)
  final Name? specialty;
  final List<WorkOrderDepartment>? departments;
  @JsonKey(name: 'active_tasks_count')
  final int? activeTasksCount;
  @JsonKey(name: 'availability_status')
  final String? availabilityStatus;

  const AvailableTechnicians({
    this.id,
    this.fullName,
    this.specialty,
    this.departments,
    this.activeTasksCount,
    this.availabilityStatus,
  });

  factory AvailableTechnicians.fromJson(Map<String, dynamic> json) =>
      _$AvailableTechniciansFromJson(json);

  Map<String, dynamic> toJson() => _$AvailableTechniciansToJson(this);
}
