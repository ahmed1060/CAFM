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
  });

  factory RequestDto.fromJson(Map<String, dynamic> json) =>
      _$RequestDtoFromJson(json);

  Map<String, dynamic> toJson() => _$RequestDtoToJson(this);
}
