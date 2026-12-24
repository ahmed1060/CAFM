// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'order_check_list.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

OrderCheckList _$OrderCheckListFromJson(Map<String, dynamic> json) =>
    OrderCheckList(
      id: (json['id'] as num?)?.toInt(),
      name: json['name'] == null
          ? null
          : Name.fromJson(json['name'] as Map<String, dynamic>),
      frequency: (json['frequency'] as num?)?.toInt(),
      duration: json['duration'] as String?,
      safetyNotes: json['safety_notes'] as String?,
      description: json['description'],
      category: json['category'] == null
          ? null
          : Category.fromJson(json['category'] as Map<String, dynamic>),
      maintenanceTasks: (json['maintenance_tasks'] as List<dynamic>?)
          ?.map((e) => MaintenanceTasks.fromJson(e as Map<String, dynamic>))
          .toList(),
      maintenanceTasksCount: (json['maintenance_tasks_count'] as num?)?.toInt(),
      tasksCount: (json['tasks_count'] as num?)?.toInt(),
    );

Map<String, dynamic> _$OrderCheckListToJson(OrderCheckList instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': instance.name?.toJson(),
      'frequency': instance.frequency,
      'duration': instance.duration,
      'safety_notes': instance.safetyNotes,
      'description': instance.description,
      'category': instance.category?.toJson(),
      'maintenance_tasks': instance.maintenanceTasks
          ?.map((e) => e.toJson())
          .toList(),
      'maintenance_tasks_count': instance.maintenanceTasksCount,
      'tasks_count': instance.tasksCount,
    };

Name _$NameFromJson(Map<String, dynamic> json) =>
    Name(ar: json['ar'] as String?, en: json['en'] as String?);

Map<String, dynamic> _$NameToJson(Name instance) => <String, dynamic>{
  'ar': instance.ar,
  'en': instance.en,
};

Category _$CategoryFromJson(Map<String, dynamic> json) => Category(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
  code: json['code'] as String?,
);

Map<String, dynamic> _$CategoryToJson(Category instance) => <String, dynamic>{
  'id': instance.id,
  'name': instance.name?.toJson(),
  'code': instance.code,
};

MaintenanceTasks _$MaintenanceTasksFromJson(Map<String, dynamic> json) =>
    MaintenanceTasks(
      id: (json['id'] as num?)?.toInt(),
      checklistId: (json['checklist_id'] as num?)?.toInt(),
      name: json['name'] == null
          ? null
          : Name.fromJson(json['name'] as Map<String, dynamic>),
      description: json['description'] as String?,
      required: json['required'] as bool?,
      completed: MaintenanceTasks.flag(json['completed']),
      order: (json['order'] as num?)?.toInt(),
    );

Map<String, dynamic> _$MaintenanceTasksToJson(MaintenanceTasks instance) =>
    <String, dynamic>{
      'id': instance.id,
      'checklist_id': instance.checklistId,
      'name': instance.name?.toJson(),
      'description': instance.description,
      'required': instance.required,
      'completed': instance.completed,
      'order': instance.order,
    };
