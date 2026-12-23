// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'department_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

DepartmentResponse _$DepartmentResponseFromJson(Map<String, dynamic> json) =>
    DepartmentResponse(
      message: json['message'] as String?,
      data: (json['data'] as List<dynamic>?)
          ?.map((e) => Department.fromJson(e as Map<String, dynamic>))
          .toList(),
    );

Map<String, dynamic> _$DepartmentResponseToJson(DepartmentResponse instance) =>
    <String, dynamic>{'message': instance.message, 'data': instance.data};

Department _$DepartmentFromJson(Map<String, dynamic> json) => Department(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
  categories: (json['categories'] as List<dynamic>?)
      ?.map((e) => DepartmentCategory.fromJson(e as Map<String, dynamic>))
      .toList(),
  serviceClass: (json['service_class'] as num?)?.toInt(),
);

Map<String, dynamic> _$DepartmentToJson(Department instance) =>
    <String, dynamic>{
      'id': instance.id,
      'name': instance.name,
      'categories': instance.categories,
      'service_class': instance.serviceClass,
    };

DepartmentCategory _$DepartmentCategoryFromJson(Map<String, dynamic> json) =>
    DepartmentCategory(
      id: (json['id'] as num?)?.toInt(),
      name: json['name'] == null
          ? null
          : Name.fromJson(json['name'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$DepartmentCategoryToJson(DepartmentCategory instance) =>
    <String, dynamic>{'id': instance.id, 'name': instance.name};
