// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'profile_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

ProfileResponse _$ProfileResponseFromJson(Map<String, dynamic> json) =>
    ProfileResponse(
      data: json['data'] == null
          ? null
          : User.fromJson(json['data'] as Map<String, dynamic>),
      technicianDashboard: json['technician_dashboard'] == null
          ? null
          : TechnicianDashboard.fromJson(
              json['technician_dashboard'] as Map<String, dynamic>,
            ),
    );

Map<String, dynamic> _$ProfileResponseToJson(ProfileResponse instance) =>
    <String, dynamic>{
      'data': instance.data,
      'technician_dashboard': instance.technicianDashboard,
    };

TechnicianDashboard _$TechnicianDashboardFromJson(Map<String, dynamic> json) =>
    TechnicianDashboard(
      thisMonth: json['this_month'] == null
          ? null
          : ThisMonth.fromJson(json['this_month'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$TechnicianDashboardToJson(
  TechnicianDashboard instance,
) => <String, dynamic>{'this_month': instance.thisMonth};

ThisMonth _$ThisMonthFromJson(Map<String, dynamic> json) => ThisMonth(
  totalTasks: (json['total_tasks'] as num?)?.toInt(),
  completed: (json['completed'] as num?)?.toInt(),
  avgTimeHours: (json['avg_time_hours'] as num?)?.toInt(),
  inProgress: (json['in_progress'] as num?)?.toInt(),
);

Map<String, dynamic> _$ThisMonthToJson(ThisMonth instance) => <String, dynamic>{
  'total_tasks': instance.totalTasks,
  'completed': instance.completed,
  'avg_time_hours': instance.avgTimeHours,
  'in_progress': instance.inProgress,
};
