// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'notification_count_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

NotificationCountResponse _$NotificationCountResponseFromJson(
  Map<String, dynamic> json,
) => NotificationCountResponse(
  json['message'] as String?,
  json['success'] as bool?,
  (json['unread_notifications_count'] as num?)?.toInt(),
);

Map<String, dynamic> _$NotificationCountResponseToJson(
  NotificationCountResponse instance,
) => <String, dynamic>{
  'message': instance.message,
  'success': instance.success,
  'unread_notifications_count': instance.count,
};
