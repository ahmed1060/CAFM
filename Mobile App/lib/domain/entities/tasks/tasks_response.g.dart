// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'tasks_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

TasksResponse _$TasksResponseFromJson(Map<String, dynamic> json) =>
    TasksResponse(
      message: json['message'] as String?,
      filter: json['filter'] as String?,
      data: (json['data'] as List<dynamic>?)
          ?.map((e) => Task.fromJson(e as Map<String, dynamic>))
          .toList(),
      pagination: json['pagination'] == null
          ? null
          : Pagination.fromJson(json['pagination'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$TasksResponseToJson(TasksResponse instance) =>
    <String, dynamic>{
      'message': instance.message,
      'filter': instance.filter,
      'data': instance.data,
      'pagination': instance.pagination,
    };

Task _$TaskFromJson(Map<String, dynamic> json) => Task(
  id: (json['id'] as num?)?.toInt(),
  code: json['code'] as String?,
  title: json['title'] as String?,
  description: json['description'] as String?,
  workOrderType: (json['work_order_type'] as num?)?.toInt(),
  site: json['site'] == null
      ? null
      : Site.fromJson(json['site'] as Map<String, dynamic>),
  priority: json['priority'] == null
      ? null
      : Priority.fromJson(json['priority'] as Map<String, dynamic>),
  status: (json['status'] as num?)?.toInt(),
  statusLabel: json['status_label'] as String?,
  assignToName: json['assigned_to_name'] as String?,
  department: WorkOrderDepartment.fromJsonOrNull(json['department']),
  media: (json['media'] as List<dynamic>?)
      ?.map((e) => RequestMedia.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$TaskToJson(Task instance) => <String, dynamic>{
  'id': instance.id,
  'code': instance.code,
  'title': instance.title,
  'description': instance.description,
  'work_order_type': instance.workOrderType,
  'site': instance.site,
  'priority': instance.priority,
  'status': instance.status,
  'status_label': instance.statusLabel,
  'assigned_to_name': instance.assignToName,
  'department': instance.department?.toJson(),
  'media': instance.media,
};

Site _$SiteFromJson(Map<String, dynamic> json) => Site(
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$SiteToJson(Site instance) => <String, dynamic>{
  'name': instance.name,
};

Name _$NameFromJson(Map<String, dynamic> json) =>
    Name(ar: json['ar'] as String?, en: json['en'] as String?);

Map<String, dynamic> _$NameToJson(Name instance) => <String, dynamic>{
  'ar': instance.ar,
  'en': instance.en,
};

Priority _$PriorityFromJson(Map<String, dynamic> json) => Priority(
  value: (json['value'] as num?)?.toInt(),
  label: json['label'] as String?,
);

Map<String, dynamic> _$PriorityToJson(Priority instance) => <String, dynamic>{
  'value': instance.value,
  'label': instance.label,
};

Pagination _$PaginationFromJson(Map<String, dynamic> json) => Pagination(
  currentPage: (json['current_page'] as num?)?.toInt(),
  lastPage: (json['last_page'] as num?)?.toInt(),
  perPage: (json['per_page'] as num?)?.toInt(),
  total: (json['total'] as num?)?.toInt(),
);

Map<String, dynamic> _$PaginationToJson(Pagination instance) =>
    <String, dynamic>{
      'current_page': instance.currentPage,
      'last_page': instance.lastPage,
      'per_page': instance.perPage,
      'total': instance.total,
    };
