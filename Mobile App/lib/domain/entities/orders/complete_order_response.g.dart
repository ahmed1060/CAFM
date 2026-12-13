// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'complete_order_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

CompleteOrderResponse _$CompleteOrderResponseFromJson(
  Map<String, dynamic> json,
) => CompleteOrderResponse()
  ..message = json['message'] as String?
  ..success = json['success'] as bool?
  ..order = json['data'] == null
      ? null
      : Order.fromJson(json['data'] as Map<String, dynamic>);

Map<String, dynamic> _$CompleteOrderResponseToJson(
  CompleteOrderResponse instance,
) => <String, dynamic>{
  'message': instance.message,
  'success': instance.success,
  'data': instance.order,
};
