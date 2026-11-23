// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'supervisor_home_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

SupervisorHomeResponse _$SupervisorHomeResponseFromJson(
  Map<String, dynamic> json,
) => SupervisorHomeResponse(
  message: json['message'] as String?,
  teamMembersCount: (json['team_members_count'] as num?)?.toInt(),
  openTasksCount: (json['open_tasks_count'] as num?)?.toInt(),
  pendingCount: (json['pending_count'] as num?)?.toInt(),
  doneCount: (json['done_count'] as num?)?.toInt(),
  unassignedTasks: (json['unassigned_tasks'] as List<dynamic>?)
      ?.map((e) => UnassignedTasks.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$SupervisorHomeResponseToJson(
  SupervisorHomeResponse instance,
) => <String, dynamic>{
  'message': instance.message,
  'team_members_count': instance.teamMembersCount,
  'open_tasks_count': instance.openTasksCount,
  'pending_count': instance.pendingCount,
  'done_count': instance.doneCount,
  'unassigned_tasks': instance.unassignedTasks,
};

UnassignedTasks _$UnassignedTasksFromJson(Map<String, dynamic> json) =>
    UnassignedTasks(
      id: (json['id'] as num?)?.toInt(),
      code: json['code'] as String?,
      title: json['title'] as String?,
      site: json['site'] == null
          ? null
          : Site.fromJson(json['site'] as Map<String, dynamic>),
      priority: json['priority'] == null
          ? null
          : Priority.fromJson(json['priority'] as Map<String, dynamic>),
      status: json['status'] as String?,
    );

Map<String, dynamic> _$UnassignedTasksToJson(UnassignedTasks instance) =>
    <String, dynamic>{
      'id': instance.id,
      'code': instance.code,
      'title': instance.title,
      'site': instance.site,
      'priority': instance.priority,
      'status': instance.status,
    };

Priority _$PriorityFromJson(Map<String, dynamic> json) => Priority(
  value: (json['value'] as num?)?.toInt(),
  label: json['label'] as String?,
);

Map<String, dynamic> _$PriorityToJson(Priority instance) => <String, dynamic>{
  'value': instance.value,
  'label': instance.label,
};
