// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'building_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

BuildingResponse _$BuildingResponseFromJson(Map<String, dynamic> json) =>
    BuildingResponse(
      message: json['message'] as String?,
      data: (json['data'] as List<dynamic>?)
          ?.map((e) => Building.fromJson(e as Map<String, dynamic>))
          .toList(),
    );

Map<String, dynamic> _$BuildingResponseToJson(BuildingResponse instance) =>
    <String, dynamic>{'message': instance.message, 'data': instance.data};
