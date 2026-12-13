import 'package:json_annotation/json_annotation.dart';
import 'request_order.dart';

part 'requests_response.g.dart';

@JsonSerializable()
class RequestsResponse {
  @JsonKey(name: 'data')
  final List<RequestOrder>? requests;
  @JsonKey(name: 'meta')
  final MetaData? metaData;
  final String? message;

  const RequestsResponse({this.requests,this.metaData, this.message});

  factory RequestsResponse.fromJson(Map<String, dynamic> json) =>
      _$RequestsResponseFromJson(json);

  Map<String, dynamic> toJson() => _$RequestsResponseToJson(this);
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
