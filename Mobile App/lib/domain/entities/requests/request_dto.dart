import 'package:json_annotation/json_annotation.dart';

part 'request_dto.g.dart';

@JsonSerializable()
class RequestDto {
  @JsonKey(name: 'site_id')
  final int? siteId;
  @JsonKey(name: 'building_id')
  final int? buildingId;
  @JsonKey(name: 'floor_id')
  final int? floorId;
  // The department is the request's type, the category optional (P1-31, contract C3);
  // service_type and maintenance_category are no longer sent.
  @JsonKey(name: 'department_id')
  final int? departmentId;
  @JsonKey(name: 'department_category_id')
  final int? departmentCategoryId;
  @JsonKey(name: 'sub_location')
  final String? subLocation;
  final int? priority;
  final String? description;
  final List<String>? photos;

  /// V7 / CAFM Industrial (S2): the machine, optional. Sent only when chosen.
  @JsonKey(name: 'asset_id', includeIfNull: false)
  final int? assetId;

  /// The token GET /assets/lookup gave after a scan of the machine's sticker (decision M2).
  @JsonKey(name: 'scan_token', includeIfNull: false)
  final String? scanToken;

  /// Why the machine was picked from the list on a scan-only site (staff only, decision M2).
  @JsonKey(name: 'machine_note', includeIfNull: false)
  final String? machineNote;

  /// Site domain (Dec 22): on a Both site with no machine, the user picks Facility (1) or
  /// Industrial (2). Sent only then.
  @JsonKey(name: 'request_domain', includeIfNull: false)
  final int? requestDomain;

  const RequestDto({
    this.siteId,
    this.buildingId,
    this.floorId,
    this.departmentId,
    this.departmentCategoryId,
    this.subLocation,
    this.priority,
    this.description,
    this.photos,
    this.assetId,
    this.scanToken,
    this.machineNote,
    this.requestDomain,
  });

  factory RequestDto.fromJson(Map<String, dynamic> json) =>
      _$RequestDtoFromJson(json);

  Map<String, dynamic> toJson() => _$RequestDtoToJson(this);
}
