import 'package:json_annotation/json_annotation.dart';

part 'incident_dto.g.dart';

@JsonSerializable()
class IncidentDto {
  @JsonKey(name: 'incident_type')
  final String? incidentType;

  /// IncidentClassificationEnum id, sent only for the type Other (CLS-05).
  @JsonKey(includeIfNull: false)
  final int? classification;

  /// The Industrial machine it happened on, if any.
  @JsonKey(name: 'asset_id', includeIfNull: false)
  final int? assetId;
  final int? severity;
  final String? location;
  final String? description;
  @JsonKey(name: 'occurred_at')
  final String? occurredAt;

  const IncidentDto({
    this.incidentType,
    this.classification,
    this.assetId,
    this.severity,
    this.location,
    this.description,
    this.occurredAt,
  });

  factory IncidentDto.fromJson(Map<String, dynamic> json) =>
      _$IncidentDtoFromJson(json);

  Map<String, dynamic> toJson() => _$IncidentDtoToJson(this);
}
