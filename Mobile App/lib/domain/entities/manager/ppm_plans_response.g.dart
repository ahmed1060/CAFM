// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'ppm_plans_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

PpmPlansResponse _$PpmPlansResponseFromJson(Map<String, dynamic> json) =>
    PpmPlansResponse(
      message: json['message'] as String?,
      data: (json['data'] as List<dynamic>?)
          ?.map((e) => PpmPlan.fromJson(e as Map<String, dynamic>))
          .toList(),
    );

Map<String, dynamic> _$PpmPlansResponseToJson(PpmPlansResponse instance) =>
    <String, dynamic>{'message': instance.message, 'data': instance.data};

PpmPlan _$PpmPlanFromJson(Map<String, dynamic> json) => PpmPlan(
  id: (json['id'] as num?)?.toInt(),
  planNumber: json['plan_number'] as String?,
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
  frequency: (json['frequency'] as num?)?.toInt(),
  status: (json['status'] as num?)?.toInt(),
  nextDue: json['next_due'] as String?,
  completion: json['completion'] == null
      ? null
      : Completion.fromJson(json['completion'] as Map<String, dynamic>),
  estimatedDuration: (json['estimated_duration'] as num?)?.toInt(),
  description: json['description'] == null
      ? null
      : Name.fromJson(json['description'] as Map<String, dynamic>),
  siteId: (json['site_id'] as num?)?.toInt(),
  site: json['site'] == null
      ? null
      : Site.fromJson(json['site'] as Map<String, dynamic>),
  assets: (json['assets'] as List<dynamic>?)
      ?.map((e) => Assets.fromJson(e as Map<String, dynamic>))
      .toList(),
  department: WorkOrderDepartment.fromJsonOrNull(json['department']),
);

Map<String, dynamic> _$PpmPlanToJson(PpmPlan instance) => <String, dynamic>{
  'id': instance.id,
  'plan_number': instance.planNumber,
  'name': instance.name,
  'frequency': instance.frequency,
  'status': instance.status,
  'next_due': instance.nextDue,
  'completion': instance.completion,
  'estimated_duration': instance.estimatedDuration,
  'description': instance.description,
  'site_id': instance.siteId,
  'site': instance.site,
  'assets': instance.assets,
  'department': instance.department?.toJson(),
};

Completion _$CompletionFromJson(Map<String, dynamic> json) => Completion(
  completedTasks: (json['completed_tasks'] as num?)?.toInt(),
  totalTasks: (json['total_tasks'] as num?)?.toInt(),
  percentage: (json['percentage'] as num?)?.toInt(),
);

Map<String, dynamic> _$CompletionToJson(Completion instance) =>
    <String, dynamic>{
      'completed_tasks': instance.completedTasks,
      'total_tasks': instance.totalTasks,
      'percentage': instance.percentage,
    };

Site _$SiteFromJson(Map<String, dynamic> json) => Site(
  id: (json['id'] as num?)?.toInt(),
  siteCode: json['site_code'] as String?,
  companyId: (json['company_id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
  clientName: json['client_name'] == null
      ? null
      : Name.fromJson(json['client_name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$SiteToJson(Site instance) => <String, dynamic>{
  'id': instance.id,
  'site_code': instance.siteCode,
  'company_id': instance.companyId,
  'name': instance.name,
  'client_name': instance.clientName,
};

Assets _$AssetsFromJson(Map<String, dynamic> json) => Assets(
  id: (json['id'] as num?)?.toInt(),
  serialNumber: json['serial_number'] as String?,
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$AssetsToJson(Assets instance) => <String, dynamic>{
  'id': instance.id,
  'serial_number': instance.serialNumber,
  'name': instance.name,
};
