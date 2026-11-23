import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';

part 'building_response.g.dart';

@JsonSerializable()
class BuildingResponse {
  final String? message;
  final List<Building>? data;

  const BuildingResponse({this.message, this.data});

  factory BuildingResponse.fromJson(Map<String, dynamic> json) =>
      _$BuildingResponseFromJson(json);

  Map<String, dynamic> toJson() => _$BuildingResponseToJson(this);
}
