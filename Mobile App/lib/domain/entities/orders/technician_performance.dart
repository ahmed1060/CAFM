import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';

part 'technician_performance.g.dart';

@JsonSerializable()
class TechnicianPerformance {
  @JsonKey(name: 'this_month')
  final ThisMonth? thisMonth;
  @JsonKey(name: 'tasks_by_type')
  final TasksByType? tasksByType;
  @JsonKey(name: 'recent_completions')
  final List<CompletedOrder>? recentCompletions;

  const TechnicianPerformance({
    this.thisMonth,
    this.tasksByType,
    this.recentCompletions,
  });

  factory TechnicianPerformance.fromJson(Map<String, dynamic> json) =>
      _$TechnicianPerformanceFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$TechnicianPerformanceToJson(this);
}

@JsonSerializable()
class ThisMonth {
  @JsonKey(name: 'total_tasks')
  final int? totalTasks;
  final int? completed;
  @JsonKey(name: 'avg_time_hours')
  final int? avgTimeHours;

  const ThisMonth({
    this.totalTasks,
    this.completed,
    this.avgTimeHours,
  });

  factory ThisMonth.fromJson(Map<String, dynamic> json) =>
      _$ThisMonthFromJson(json);

  Map<String, dynamic> toJson() => _$ThisMonthToJson(this);
}

@JsonSerializable()
class TasksByType {
  final int? ppm;
  final int? corrective;

  const TasksByType({
    this.ppm,
    this.corrective,
  });

  factory TasksByType.fromJson(Map<String, dynamic> json) =>
      _$TasksByTypeFromJson(json);

  Map<String, dynamic> toJson() => _$TasksByTypeToJson(this);
}

@JsonSerializable()
class CompletedOrder {
  final int? id;
  @JsonKey(name: 'wo_number')
  final String? woNumber;
  @JsonKey(name: 'asset_name')
  final String? assetName;
  @JsonKey(name: 'completed_date')
  final String? completedDate;

  const CompletedOrder(this.id, this.woNumber, this.assetName, this.completedDate);

  factory CompletedOrder.fromJson(Map<String, dynamic> json) =>
      _$CompletedOrderFromJson(json);

  Map<String, dynamic> toJson() => _$CompletedOrderToJson(this);
}
