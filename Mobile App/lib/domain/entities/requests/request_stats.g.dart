// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'request_stats.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

RequestStats _$RequestStatsFromJson(Map<String, dynamic> json) => RequestStats(
  total: (json['total'] as num?)?.toInt(),
  submitted: (json['submitted'] as num?)?.toInt(),
  assigned: (json['assigned'] as num?)?.toInt(),
  inProgress: (json['in_progress'] as num?)?.toInt(),
  onHold: (json['on_hold'] as num?)?.toInt(),
  pendingReview: (json['pending_review'] as num?)?.toInt(),
  closed: (json['closed'] as num?)?.toInt(),
  completed: (json['completed'] as num?)?.toInt(),
  overdue: (json['overdue'] as num?)?.toInt(),
  list: (json['latest_work_orders'] as List<dynamic>?)
      ?.map((e) => RequestOrder.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$RequestStatsToJson(RequestStats instance) =>
    <String, dynamic>{
      'total': instance.total,
      'submitted': instance.submitted,
      'assigned': instance.assigned,
      'in_progress': instance.inProgress,
      'on_hold': instance.onHold,
      'pending_review': instance.pendingReview,
      'closed': instance.closed,
      'completed': instance.completed,
      'overdue': instance.overdue,
      'latest_work_orders': instance.list,
    };
