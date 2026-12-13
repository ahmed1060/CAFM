// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'create_request_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

CreateRequestResponse _$CreateRequestResponseFromJson(
  Map<String, dynamic> json,
) => CreateRequestResponse(
  request: json['data'] == null
      ? null
      : RequestOrder.fromJson(json['data'] as Map<String, dynamic>),
  message: json['message'] as String?,
);

Map<String, dynamic> _$CreateRequestResponseToJson(
  CreateRequestResponse instance,
) => <String, dynamic>{'data': instance.request, 'message': instance.message};
