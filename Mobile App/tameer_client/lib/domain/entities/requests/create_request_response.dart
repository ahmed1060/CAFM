import 'package:json_annotation/json_annotation.dart';
import 'request_order.dart';
part 'create_request_response.g.dart';

@JsonSerializable()
class CreateRequestResponse {
  @JsonKey(name: 'data')
  final RequestOrder? request;
  final String? message;

  const CreateRequestResponse({
    this.request,
    this.message,
  });

  factory CreateRequestResponse.fromJson(Map<String, dynamic> json) =>
      _$CreateRequestResponseFromJson(json);

  Map<String, dynamic> toJson() => _$CreateRequestResponseToJson(this);
}