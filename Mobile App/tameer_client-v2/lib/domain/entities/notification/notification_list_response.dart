import 'package:equatable/equatable.dart';
import 'package:json_annotation/json_annotation.dart';
import 'notification.dart';

part 'notification_list_response.g.dart';

@JsonSerializable()
class NotificationListResponse {
  @JsonKey(name: "message")
  String? message;
  @JsonKey(name: "success")
  bool? success;
  @JsonKey(name: "data")
  List<Notification>? data;

  NotificationListResponse(this.message,this.success,this.data);

  factory NotificationListResponse.fromJson(Map<String, dynamic> json) =>
      _$NotificationListResponseFromJson(json);

  Map<String, dynamic> toJson() => _$NotificationListResponseToJson(this);


}
