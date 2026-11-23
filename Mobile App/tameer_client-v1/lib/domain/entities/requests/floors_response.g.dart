// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'floors_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

FloorResponse _$FloorResponseFromJson(Map<String, dynamic> json) =>
    FloorResponse(
      message: json['message'] as String?,
      data: (json['data'] as List<dynamic>?)
          ?.map((e) => Floor.fromJson(e as Map<String, dynamic>))
          .toList(),
    );

Map<String, dynamic> _$FloorResponseToJson(FloorResponse instance) =>
    <String, dynamic>{'message': instance.message, 'data': instance.data};
