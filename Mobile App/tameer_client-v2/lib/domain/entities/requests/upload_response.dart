import 'package:json_annotation/json_annotation.dart';
part 'upload_response.g.dart';

@JsonSerializable()
class UploadResponse {
  @JsonKey(name: "message")
  String? message;
  @JsonKey(name: "path")
  String? path;
  @JsonKey(name: "success")
  bool? success;

  UploadResponse();

  factory UploadResponse.fromJson(Map<String, dynamic> json) => _$UploadResponseFromJson(json);

  Map<String, dynamic> toJson() => _$UploadResponseToJson(this);

}
