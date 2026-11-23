import 'package:equatable/equatable.dart';
import 'package:json_annotation/json_annotation.dart';

part 'notification_content.g.dart';

@JsonSerializable()
class AppNotificationContent extends Equatable {
  String title = "";
  String body = "";
  String deepLink = "";
  String image = "";

  AppNotificationContent(
      this.title, this.body, this.deepLink, this.image);

  factory AppNotificationContent.fromJson(Map<String, dynamic> json) =>
      _$AppNotificationContentFromJson(json);

  Map<String, dynamic> toJson() => _$AppNotificationContentToJson(this);


  @override
  List<Object?> get props => [title, body, deepLink, image];

}
