import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';

part 'supervisor_analytics_response.g.dart';

@JsonSerializable()
class SupervisorAnalyticsResponse {
  final String? message;
  final Period? period;
  final Summary? summary;
  final List<Team>? team;

  const SupervisorAnalyticsResponse({
    this.message,
    this.period,
    this.summary,
    this.team,
  });

  factory SupervisorAnalyticsResponse.fromJson(Map<String, dynamic> json) =>
      _$SupervisorAnalyticsResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$SupervisorAnalyticsResponseToJson(this);
}

@JsonSerializable()
class Period {
  final int? year;
  final int? month;
  final String? start;
  final String? end;

  const Period({
    this.year,
    this.month,
    this.start,
    this.end,
  });

  factory Period.fromJson(Map<String, dynamic> json) =>
      _$PeriodFromJson(json);

  Map<String, dynamic> toJson() => _$PeriodToJson(this);
}

@JsonSerializable()
class Summary {
  @JsonKey(name: 'total_tasks')
  final int? totalTasks;
  @JsonKey(name: 'completed_tasks')
  final int? completedTasks;
  @JsonKey(name: 'success_rate')
  final double? successRate;
  @JsonKey(name: 'average_completion_hours')
  final int? averageCompletionHours;

  const Summary({
    this.totalTasks,
    this.completedTasks,
    this.successRate,
    this.averageCompletionHours,
  });

  factory Summary.fromJson(Map<String, dynamic> json) =>
      _$SummaryFromJson(json);

  Map<String, dynamic> toJson() => _$SummaryToJson(this);
}

@JsonSerializable()
class Team {
  @JsonKey(name: 'user_id')
  final int? userId;
  @JsonKey(name: 'full_name')
  final String? fullName;
  @JsonKey(fromJson: Name.fromJsonOrNull)
  final Name? specialty;
  final List<WorkOrderDepartment>? departments;
  @JsonKey(name: 'total_tasks')
  final int? totalTasks;
  @JsonKey(name: 'on_time_count')
  final int? onTimeCount;
  @JsonKey(name: 'delayed_count')
  final int? delayedCount;

  const Team({
    this.userId,
    this.fullName,
    this.specialty,
    this.departments,
    this.totalTasks,
    this.onTimeCount,
    this.delayedCount,
  });

  factory Team.fromJson(Map<String, dynamic> json) =>
      _$TeamFromJson(json);

  Map<String, dynamic> toJson() => _$TeamToJson(this);
}

