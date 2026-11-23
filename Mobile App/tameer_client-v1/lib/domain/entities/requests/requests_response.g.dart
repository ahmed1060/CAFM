// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'requests_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

RequestsResponse _$RequestsResponseFromJson(Map<String, dynamic> json) =>
    RequestsResponse(
      requests: (json['data'] as List<dynamic>?)
          ?.map((e) => RequestOrder.fromJson(e as Map<String, dynamic>))
          .toList(),
      metaData: json['meta'] == null
          ? null
          : MetaData.fromJson(json['meta'] as Map<String, dynamic>),
      message: json['message'] as String?,
    );

Map<String, dynamic> _$RequestsResponseToJson(RequestsResponse instance) =>
    <String, dynamic>{
      'data': instance.requests,
      'meta': instance.metaData,
      'message': instance.message,
    };

MetaData _$MetaDataFromJson(Map<String, dynamic> json) => MetaData(
  currentPage: (json['current_page'] as num?)?.toInt(),
  from: (json['from'] as num?)?.toInt(),
  lastPage: (json['last_page'] as num?)?.toInt(),
  perPage: (json['per_page'] as num?)?.toInt(),
  to: (json['to'] as num?)?.toInt(),
  total: (json['total'] as num?)?.toInt(),
);

Map<String, dynamic> _$MetaDataToJson(MetaData instance) => <String, dynamic>{
  'current_page': instance.currentPage,
  'from': instance.from,
  'last_page': instance.lastPage,
  'per_page': instance.perPage,
  'to': instance.to,
  'total': instance.total,
};
