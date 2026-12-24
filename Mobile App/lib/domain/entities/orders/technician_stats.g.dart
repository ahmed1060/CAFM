// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'technician_stats.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

TechnicianStats _$TechnicianStatsFromJson(Map<String, dynamic> json) =>
    TechnicianStats(
      recentOrders: (json['recent_orders'] as List<dynamic>?)
          ?.map((e) => Order.fromJson(e as Map<String, dynamic>))
          .toList(),
      todayCount: (json['today_count'] as num?)?.toInt(),
      pendingCount: (json['pending_count'] as num?)?.toInt(),
      doneCount: (json['done_count'] as num?)?.toInt(),
      canReportIncidents: json['can_report_incidents'] as bool?,
    );

Map<String, dynamic> _$TechnicianStatsToJson(TechnicianStats instance) =>
    <String, dynamic>{
      'today_count': instance.todayCount,
      'pending_count': instance.pendingCount,
      'done_count': instance.doneCount,
      'recent_orders': instance.recentOrders,
      'can_report_incidents': instance.canReportIncidents,
    };
