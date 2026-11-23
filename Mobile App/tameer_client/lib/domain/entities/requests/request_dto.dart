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
  @JsonKey(name: 'department_id')
  final int? departmentId;
  @JsonKey(name: 'service_type')
  final int? serviceType;
  @JsonKey(name: 'sub_location')
  final String? subLocation;
  final int? priority;
  final String? description;
  @JsonKey(name: 'maintenance_category')
  final int? maintenanceCategory;
  final List<String>? photos;

  const RequestDto({
    this.siteId,
    this.buildingId,
    this.floorId,
    this.departmentId,
    this.serviceType,
    this.subLocation,
    this.priority,
    this.description,
    this.maintenanceCategory,
    this.photos,
  });

  factory RequestDto.fromJson(Map<String, dynamic> json) =>
      _$RequestDtoFromJson(json);

  Map<String, dynamic> toJson() => _$RequestDtoToJson(this);
}
