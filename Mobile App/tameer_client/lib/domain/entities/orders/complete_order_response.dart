import 'package:json_annotation/json_annotation.dart';

import 'order.dart';
part 'complete_order_response.g.dart';

@JsonSerializable()
class CompleteOrderResponse {
  @JsonKey(name: "message")
  String? message;
  @JsonKey(name: "success")
  bool? success;
  @JsonKey(name: "data")
  Order? order;

  CompleteOrderResponse();

  factory CompleteOrderResponse.fromJson(Map<String, dynamic> json) => _$CompleteOrderResponseFromJson(json);

  Map<String, dynamic> toJson() => _$CompleteOrderResponseToJson(this);

}
