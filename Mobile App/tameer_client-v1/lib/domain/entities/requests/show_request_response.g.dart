// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'show_request_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

ShowRequestResponse _$ShowRequestResponseFromJson(Map<String, dynamic> json) =>
    ShowRequestResponse(
      request: json['data'] == null
          ? null
          : RequestOrder.fromJson(json['data'] as Map<String, dynamic>),
      message: json['message'] as String?,
    );

Map<String, dynamic> _$ShowRequestResponseToJson(
  ShowRequestResponse instance,
) => <String, dynamic>{'data': instance.request, 'message': instance.message};
