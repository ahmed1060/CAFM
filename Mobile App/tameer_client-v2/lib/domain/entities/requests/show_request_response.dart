import 'package:json_annotation/json_annotation.dart';
import 'request_order.dart';

part 'show_request_response.g.dart';

@JsonSerializable()
class ShowRequestResponse {
  @JsonKey(name: 'data')
  final RequestOrder? request;
  final String? message;

  const ShowRequestResponse({this.request,this.message});

  factory ShowRequestResponse.fromJson(Map<String, dynamic> json) =>
      _$ShowRequestResponseFromJson(json);

  Map<String, dynamic> toJson() => _$ShowRequestResponseToJson(this);
}