// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'sites_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

SitesResponse _$SitesResponseFromJson(Map<String, dynamic> json) =>
    SitesResponse(
      data: (json['data'] as List<dynamic>?)
          ?.map((e) => RegisterSite.fromJson(e as Map<String, dynamic>))
          .toList(),
    );

Map<String, dynamic> _$SitesResponseToJson(SitesResponse instance) =>
    <String, dynamic>{'data': instance.data};

RegisterSite _$RegisterSiteFromJson(Map<String, dynamic> json) => RegisterSite(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] as String?,
  city: json['city'] as String?,
  address: json['address'] as String?,
  adminName: json['admin_name'] as String?,
);

Map<String, dynamic> _$RegisterSiteToJson(RegisterSite instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': instance.name,
      'city': instance.city,
      'address': instance.address,
      'admin_name': instance.adminName,
    };
