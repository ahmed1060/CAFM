// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'notification.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

Notification _$NotificationFromJson(Map<String, dynamic> json) => Notification()
  ..id = (json['id'] as num?)?.toInt()
  ..userId = (json['user_id'] as num?)?.toInt()
  ..title = (json['title'] as Map<String, dynamic>?)?.map(
    (k, e) => MapEntry(k, e as String),
  )
  ..content = (json['content'] as Map<String, dynamic>?)?.map(
    (k, e) => MapEntry(k, e as String),
  )
  ..referenceId = (json['reference_id'] as num?)?.toInt()
  ..referenceKind = json['reference_kind'] as String?
  ..readAt = json['read_at'] as String?
  ..createdAt = json['created_at'] as String?;

Map<String, dynamic> _$NotificationToJson(Notification instance) =>
    <String, dynamic>{
      'id': instance.id,
      'user_id': instance.userId,
      'title': instance.title,
      'content': instance.content,
      'reference_id': instance.referenceId,
      'reference_kind': instance.referenceKind,
      'read_at': instance.readAt,
      'created_at': instance.createdAt,
    };
