// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'notification_content.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

AppNotificationContent _$AppNotificationContentFromJson(
  Map<String, dynamic> json,
) => AppNotificationContent(
  json['title'] as String,
  json['body'] as String,
  json['deepLink'] as String,
  json['image'] as String,
);

Map<String, dynamic> _$AppNotificationContentToJson(
  AppNotificationContent instance,
) => <String, dynamic>{
  'title': instance.title,
  'body': instance.body,
  'deepLink': instance.deepLink,
  'image': instance.image,
};
