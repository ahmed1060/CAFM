import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';

import '../orders/order.dart';

part 'supervisor_home_response.g.dart';

@JsonSerializable()
class SupervisorHomeResponse {
  final String? message;
  @JsonKey(name: 'team_members_count')
  final int? teamMembersCount;
  @JsonKey(name: 'open_tasks_count')
  final int? openTasksCount;
  @JsonKey(name: 'pending_count')
  final int? pendingCount;
  @JsonKey(name: 'done_count')
  final int? doneCount;
  @JsonKey(name: 'unassigned_tasks')
  final List<UnassignedTasks>? unassignedTasks;

  const SupervisorHomeResponse({
    this.message,
    this.teamMembersCount,
    this.openTasksCount,
    this.pendingCount,
    this.doneCount,
    this.unassignedTasks,
  });

  factory SupervisorHomeResponse.fromJson(Map<String, dynamic> json) =>
      _$SupervisorHomeResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$SupervisorHomeResponseToJson(this);
}

@JsonSerializable()
class UnassignedTasks {
  final int? id;
  final String? code;
  final String? title;
  final Site? site;
  final Priority? priority;
  final String? status;

  const UnassignedTasks({
    this.id,
    this.code,
    this.title,
    this.site,
    this.priority,
    this.status,
  });

  factory UnassignedTasks.fromJson(Map<String, dynamic> json) =>
      _$UnassignedTasksFromJson(json);

  Map<String, dynamic> toJson() => _$UnassignedTasksToJson(this);
}
@JsonSerializable()
class Priority {
  final int? value;
  final String? label;

  const Priority({
    this.value,
    this.label,
  });

  factory Priority.fromJson(Map<String, dynamic> json) =>
      _$PriorityFromJson(json);

  Map<String, dynamic> toJson() => _$PriorityToJson(this);
}
