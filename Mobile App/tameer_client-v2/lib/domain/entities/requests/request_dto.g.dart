// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'request_dto.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

RequestDto _$RequestDtoFromJson(Map<String, dynamic> json) => RequestDto(
  siteId: (json['site_id'] as num?)?.toInt(),
  buildingId: (json['building_id'] as num?)?.toInt(),
  floorId: (json['floor_id'] as num?)?.toInt(),
  departmentId: (json['department_id'] as num?)?.toInt(),
  serviceType: (json['service_type'] as num?)?.toInt(),
  subLocation: json['sub_location'] as String?,
  priority: (json['priority'] as num?)?.toInt(),
  description: json['description'] as String?,
  maintenanceCategory: (json['maintenance_category'] as num?)?.toInt(),
  photos: (json['photos'] as List<dynamic>?)?.map((e) => e as String).toList(),
);

Map<String, dynamic> _$RequestDtoToJson(RequestDto instance) =>
    <String, dynamic>{
      'site_id': instance.siteId,
      'building_id': instance.buildingId,
      'floor_id': instance.floorId,
      'department_id': instance.departmentId,
      'service_type': instance.serviceType,
      'sub_location': instance.subLocation,
      'priority': instance.priority,
      'description': instance.description,
      'maintenance_category': instance.maintenanceCategory,
      'photos': instance.photos,
    };
