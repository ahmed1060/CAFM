import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';

import '../orders/order.dart';

part 'floors_response.g.dart';

@JsonSerializable()
class FloorResponse {
  final String? message;
  final List<Floor>? data;

  const FloorResponse({
    this.message,
    this.data,
  });

  factory FloorResponse.fromJson(Map<String, dynamic> json) =>
      _$FloorResponseFromJson(json);

  Map<String, dynamic> toJson() => _$FloorResponseToJson(this);
}