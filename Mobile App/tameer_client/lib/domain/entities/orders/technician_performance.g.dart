// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'technician_performance.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

TechnicianPerformance _$TechnicianPerformanceFromJson(
  Map<String, dynamic> json,
) => TechnicianPerformance(
  thisMonth: json['this_month'] == null
      ? null
      : ThisMonth.fromJson(json['this_month'] as Map<String, dynamic>),
  tasksByType: json['tasks_by_type'] == null
      ? null
      : TasksByType.fromJson(json['tasks_by_type'] as Map<String, dynamic>),
  recentCompletions: (json['recent_completions'] as List<dynamic>?)
      ?.map((e) => CompletedOrder.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$TechnicianPerformanceToJson(
  TechnicianPerformance instance,
) => <String, dynamic>{
  'this_month': instance.thisMonth,
  'tasks_by_type': instance.tasksByType,
  'recent_completions': instance.recentCompletions,
};

ThisMonth _$ThisMonthFromJson(Map<String, dynamic> json) => ThisMonth(
  totalTasks: (json['total_tasks'] as num?)?.toInt(),
  completed: (json['completed'] as num?)?.toInt(),
  avgTimeHours: (json['avg_time_hours'] as num?)?.toInt(),
);

Map<String, dynamic> _$ThisMonthToJson(ThisMonth instance) => <String, dynamic>{
  'total_tasks': instance.totalTasks,
  'completed': instance.completed,
  'avg_time_hours': instance.avgTimeHours,
};

TasksByType _$TasksByTypeFromJson(Map<String, dynamic> json) => TasksByType(
  ppm: (json['ppm'] as num?)?.toInt(),
  corrective: (json['corrective'] as num?)?.toInt(),
);

Map<String, dynamic> _$TasksByTypeToJson(TasksByType instance) =>
    <String, dynamic>{'ppm': instance.ppm, 'corrective': instance.corrective};

CompletedOrder _$CompletedOrderFromJson(Map<String, dynamic> json) =>
    CompletedOrder(
      (json['id'] as num?)?.toInt(),
      json['wo_number'] as String?,
      json['asset_name'] as String?,
      json['completed_date'] as String?,
    );

Map<String, dynamic> _$CompletedOrderToJson(CompletedOrder instance) =>
    <String, dynamic>{
      'id': instance.id,
      'wo_number': instance.woNumber,
      'asset_name': instance.assetName,
      'completed_date': instance.completedDate,
    };
