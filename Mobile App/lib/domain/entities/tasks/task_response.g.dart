// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'task_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

TaskResponse _$TaskResponseFromJson(Map<String, dynamic> json) => TaskResponse(
  message: json['message'] as String?,
  task: json['task'] == null
      ? null
      : Task.fromJson(json['task'] as Map<String, dynamic>),
  availableTechnicians: (json['available_technicians'] as List<dynamic>?)
      ?.map((e) => AvailableTechnicians.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$TaskResponseToJson(TaskResponse instance) =>
    <String, dynamic>{
      'message': instance.message,
      'task': instance.task,
      'available_technicians': instance.availableTechnicians,
    };

AvailableTechnicians _$AvailableTechniciansFromJson(
  Map<String, dynamic> json,
) => AvailableTechnicians(
  id: (json['id'] as num?)?.toInt(),
  fullName: json['full_name'] as String?,
  specialty: json['specialty'] == null
      ? null
      : Name.fromJson(json['specialty'] as Map<String, dynamic>),
  departments: departmentsFromJson(json['departments']),
  activeTasksCount: (json['active_tasks_count'] as num?)?.toInt(),
  availabilityStatus: json['availability_status'] as String?,
);

Map<String, dynamic> _$AvailableTechniciansToJson(
  AvailableTechnicians instance,
) => <String, dynamic>{
  'id': instance.id,
  'full_name': instance.fullName,
  'specialty': instance.specialty,
  'active_tasks_count': instance.activeTasksCount,
  'availability_status': instance.availabilityStatus,
};
