// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'complete_order_dto.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

CompleteOrderDto _$CompleteOrderDtoFromJson(Map<String, dynamic> json) =>
    CompleteOrderDto(
      notes: json['notes'] as String?,
      photos: (json['photos'] as List<dynamic>?)
          ?.map((e) => e as String)
          .toList(),
    );

Map<String, dynamic> _$CompleteOrderDtoToJson(CompleteOrderDto instance) =>
    <String, dynamic>{'notes': instance.notes, 'photos': instance.photos};
