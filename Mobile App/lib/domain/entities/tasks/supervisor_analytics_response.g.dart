// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'supervisor_analytics_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

SupervisorAnalyticsResponse _$SupervisorAnalyticsResponseFromJson(
  Map<String, dynamic> json,
) => SupervisorAnalyticsResponse(
  message: json['message'] as String?,
  period: json['period'] == null
      ? null
      : Period.fromJson(json['period'] as Map<String, dynamic>),
  summary: json['summary'] == null
      ? null
      : Summary.fromJson(json['summary'] as Map<String, dynamic>),
  team: (json['team'] as List<dynamic>?)
      ?.map((e) => Team.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$SupervisorAnalyticsResponseToJson(
  SupervisorAnalyticsResponse instance,
) => <String, dynamic>{
  'message': instance.message,
  'period': instance.period,
  'summary': instance.summary,
  'team': instance.team,
};

Period _$PeriodFromJson(Map<String, dynamic> json) => Period(
  year: (json['year'] as num?)?.toInt(),
  month: (json['month'] as num?)?.toInt(),
  start: json['start'] as String?,
  end: json['end'] as String?,
);

Map<String, dynamic> _$PeriodToJson(Period instance) => <String, dynamic>{
  'year': instance.year,
  'month': instance.month,
  'start': instance.start,
  'end': instance.end,
};

Summary _$SummaryFromJson(Map<String, dynamic> json) => Summary(
  totalTasks: (json['total_tasks'] as num?)?.toInt(),
  completedTasks: (json['completed_tasks'] as num?)?.toInt(),
  successRate: (json['success_rate'] as num?)?.toDouble(),
  averageCompletionHours: (json['average_completion_hours'] as num?)?.toInt(),
);

Map<String, dynamic> _$SummaryToJson(Summary instance) => <String, dynamic>{
  'total_tasks': instance.totalTasks,
  'completed_tasks': instance.completedTasks,
  'success_rate': instance.successRate,
  'average_completion_hours': instance.averageCompletionHours,
};

Team _$TeamFromJson(Map<String, dynamic> json) => Team(
  userId: (json['user_id'] as num?)?.toInt(),
  fullName: json['full_name'] as String?,
  specialty: json['specialty'] == null
      ? null
      : Name.fromJson(json['specialty'] as Map<String, dynamic>),
  departments: departmentsFromJson(json['departments']),
  totalTasks: (json['total_tasks'] as num?)?.toInt(),
  onTimeCount: (json['on_time_count'] as num?)?.toInt(),
  delayedCount: (json['delayed_count'] as num?)?.toInt(),
);

Map<String, dynamic> _$TeamToJson(Team instance) => <String, dynamic>{
  'user_id': instance.userId,
  'full_name': instance.fullName,
  'specialty': instance.specialty,
  'total_tasks': instance.totalTasks,
  'on_time_count': instance.onTimeCount,
  'delayed_count': instance.delayedCount,
};
