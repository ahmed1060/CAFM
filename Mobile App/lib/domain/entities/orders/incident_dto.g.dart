// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'incident_dto.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

IncidentDto _$IncidentDtoFromJson(Map<String, dynamic> json) => IncidentDto(
  incidentType: json['incident_type'] as String?,
  classification: (json['classification'] as num?)?.toInt(),
  assetId: (json['asset_id'] as num?)?.toInt(),
  severity: (json['severity'] as num?)?.toInt(),
  location: json['location'] as String?,
  description: json['description'] as String?,
  occurredAt: json['occurred_at'] as String?,
);

Map<String, dynamic> _$IncidentDtoToJson(IncidentDto instance) =>
    <String, dynamic>{
      'incident_type': instance.incidentType,
      'classification': ?instance.classification,
      'asset_id': ?instance.assetId,
      'severity': instance.severity,
      'location': instance.location,
      'description': instance.description,
      'occurred_at': instance.occurredAt,
    };
