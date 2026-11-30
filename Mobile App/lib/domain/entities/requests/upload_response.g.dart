// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'upload_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

UploadResponse _$UploadResponseFromJson(Map<String, dynamic> json) =>
    UploadResponse()
      ..message = json['message'] as String?
      ..path = json['path'] as String?
      ..success = json['success'] as bool?;

Map<String, dynamic> _$UploadResponseToJson(UploadResponse instance) =>
    <String, dynamic>{
      'message': instance.message,
      'path': instance.path,
      'success': instance.success,
    };
