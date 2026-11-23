import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/tasks/tasks_response.dart';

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
      _$TaskResponseFromJson(json);

  Map<String, dynamic> toJson() => _$TaskResponseToJson(this);
}

@JsonSerializable()
class AvailableTechnicians {
  final int? id;
  @JsonKey(name: 'full_name')
  final String? fullName;
  final Name? specialty;
  @JsonKey(name: 'active_tasks_count')
  final int? activeTasksCount;
  @JsonKey(name: 'availability_status')
  final String? availabilityStatus;

  const AvailableTechnicians({
    this.id,
    this.fullName,
    this.specialty,
    this.activeTasksCount,
    this.availabilityStatus,
  });

  factory AvailableTechnicians.fromJson(Map<String, dynamic> json) =>
      _$AvailableTechniciansFromJson(json);

  Map<String, dynamic> toJson() => _$AvailableTechniciansToJson(this);
}
