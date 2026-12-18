import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';

part 'orders_response.g.dart';

@JsonSerializable(explicitToJson: true)
class OrdersResponse {
  @JsonKey(name: 'data')
  final List<Order>? requests;
  @JsonKey(name: 'meta')
  final MetaData? metaData;
  final String? message;

  const OrdersResponse({this.requests, this.metaData, this.message});

  factory OrdersResponse.fromJson(Map<String, dynamic> json) =>
      _$OrdersResponseFromJson(json);

  Map<String, dynamic> toJson() => _$OrdersResponseToJson(this);
}

@JsonSerializable()
class MetaData {
  @JsonKey(name: 'current_page')
  final int? currentPage;
  final int? from;
  @JsonKey(name: 'last_page')
  final int? lastPage;
  @JsonKey(name: 'per_page')
  final int? perPage;
  final int? to;
  final int? total;

  const MetaData({
    this.currentPage,
    this.from,
    this.lastPage,
    this.perPage,
    this.to,
    this.total,
  });

  factory MetaData.fromJson(Map<String, dynamic> json) =>
      _$MetaDataFromJson(json);

  Map<String, dynamic> toJson() => _$MetaDataToJson(this);
}
