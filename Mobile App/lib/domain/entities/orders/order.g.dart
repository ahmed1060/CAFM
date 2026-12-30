// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'order.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

Order _$OrderFromJson(Map<String, dynamic> json) => Order(
  id: (json['id'] as num?)?.toInt(),
  woNumber: json['wo_number'] as String?,
  workOrderType: (json['work_order_type'] as num?)?.toInt(),
  status: (json['status'] as num?)?.toInt(),
  priority: (json['priority'] as num?)?.toInt(),
  description: json['description'] as String?,
  subLocation: json['sub_location'] as String?,
  site: json['site'] == null
      ? null
      : Site.fromJson(json['site'] as Map<String, dynamic>),
  createdAt: json['created_at'] as String?,
  asset: json['asset'] == null
      ? null
      : Asset.fromJson(json['asset'] as Map<String, dynamic>),
  checklists: (json['checklists'] as List<dynamic>?)
      ?.map((e) => OrderCheckList.fromJson(e as Map<String, dynamic>))
      .toList(),
  tasks: (json['tasks'] as List<dynamic>?)
      ?.map((e) => MaintenanceTasks.fromJson(e as Map<String, dynamic>))
      .toList(),
  department: WorkOrderDepartment.fromJsonOrNull(json['department']),
  ppmPlan: OrderPpmPlan.fromJsonOrNull(json['ppm_plan']),
  media: (json['media'] as List<dynamic>?)
      ?.map((e) => RequestMedia.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$OrderToJson(Order instance) => <String, dynamic>{
  'id': instance.id,
  'wo_number': instance.woNumber,
  'work_order_type': instance.workOrderType,
  'status': instance.status,
  'priority': instance.priority,
  'description': instance.description,
  'sub_location': instance.subLocation,
  'site': instance.site?.toJson(),
  'created_at': instance.createdAt,
  'asset': instance.asset?.toJson(),
  'checklists': instance.checklists?.map((e) => e.toJson()).toList(),
  'tasks': instance.tasks?.map((e) => e.toJson()).toList(),
  'department': instance.department?.toJson(),
  'ppm_plan': instance.ppmPlan?.toJson(),
  'media': instance.media?.map((e) => e.toJson()).toList(),
};

Site _$SiteFromJson(Map<String, dynamic> json) => Site(
  id: (json['id'] as num?)?.toInt(),
  siteCode: json['site_code'] as String?,
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$SiteToJson(Site instance) => <String, dynamic>{
  'id': instance.id,
  'site_code': instance.siteCode,
  'name': instance.name?.toJson(),
};

Asset _$AssetFromJson(Map<String, dynamic> json) => Asset(
  id: (json['id'] as num?)?.toInt(),
  serial_number: json['site_code'] as String?,
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$AssetToJson(Asset instance) => <String, dynamic>{
  'id': instance.id,
  'site_code': instance.serial_number,
  'name': instance.name?.toJson(),
};

Name _$NameFromJson(Map<String, dynamic> json) =>
    Name(ar: json['ar'] as String?, en: json['en'] as String?);

Map<String, dynamic> _$NameToJson(Name instance) => <String, dynamic>{
  'ar': instance.ar,
  'en': instance.en,
};
