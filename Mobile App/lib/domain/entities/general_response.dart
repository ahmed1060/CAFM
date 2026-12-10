import 'package:json_annotation/json_annotation.dart';
part 'general_response.g.dart';

@JsonSerializable()
class GeneralResponse {
  @JsonKey(name: "message")
  String? message;
  @JsonKey(name: "success")
  bool? success;

  GeneralResponse();

  factory GeneralResponse.fromJson(Map<String, dynamic> json) => _$GeneralResponseFromJson(json);

  Map<String, dynamic> toJson() => _$GeneralResponseToJson(this);

}
