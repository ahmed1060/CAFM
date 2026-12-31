import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:equatable/equatable.dart';
import 'package:json_annotation/json_annotation.dart';

part 'notification_count_response.g.dart';

@JsonSerializable()
class NotificationCountResponse {
  @JsonKey(name: "message")
  String? message;
  @JsonKey(name: "success")
  bool? success;
  @JsonKey(name: "unread_notifications_count")
  int? count;

  NotificationCountResponse(this.message,this.success,this.count);

  factory NotificationCountResponse.fromJson(Map<String, dynamic> json) =>
      _$NotificationCountResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$NotificationCountResponseToJson(this);

}
