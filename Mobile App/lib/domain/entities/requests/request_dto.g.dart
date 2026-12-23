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
  departmentCategoryId: (json['department_category_id'] as num?)?.toInt(),
  subLocation: json['sub_location'] as String?,
  priority: (json['priority'] as num?)?.toInt(),
  description: json['description'] as String?,
  photos: (json['photos'] as List<dynamic>?)?.map((e) => e as String).toList(),
  assetId: (json['asset_id'] as num?)?.toInt(),
  scanToken: json['scan_token'] as String?,
  machineNote: json['machine_note'] as String?,
  requestDomain: (json['request_domain'] as num?)?.toInt(),
);

Map<String, dynamic> _$RequestDtoToJson(RequestDto instance) =>
    <String, dynamic>{
      'site_id': instance.siteId,
      'building_id': instance.buildingId,
      'floor_id': instance.floorId,
      'department_id': instance.departmentId,
      'department_category_id': instance.departmentCategoryId,
      'sub_location': instance.subLocation,
      'priority': instance.priority,
      'description': instance.description,
      'photos': instance.photos,
      'asset_id': ?instance.assetId,
      'scan_token': ?instance.scanToken,
      'machine_note': ?instance.machineNote,
      'request_domain': ?instance.requestDomain,
    };
