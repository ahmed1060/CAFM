// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'category_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

CategoryResponse _$CategoryResponseFromJson(Map<String, dynamic> json) =>
    CategoryResponse(
      message: json['message'] as String?,
      categories: (json['data'] as List<dynamic>?)
          ?.map((e) => Category.fromJson(e as Map<String, dynamic>))
          .toList(),
    );

Map<String, dynamic> _$CategoryResponseToJson(CategoryResponse instance) =>
    <String, dynamic>{'data': instance.categories, 'message': instance.message};

Category _$CategoryFromJson(Map<String, dynamic> json) => Category(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] as String?,
  maintenanceCategories: (json['maintenance_categories'] as List<dynamic>?)
      ?.map((e) => MaintenanceCategories.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$CategoryToJson(Category instance) => <String, dynamic>{
  'id': instance.id,
  'name': instance.name,
  'maintenance_categories': instance.maintenanceCategories,
};

MaintenanceCategories _$MaintenanceCategoriesFromJson(
  Map<String, dynamic> json,
) => MaintenanceCategories(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] as String?,
);

Map<String, dynamic> _$MaintenanceCategoriesToJson(
  MaintenanceCategories instance,
) => <String, dynamic>{'id': instance.id, 'name': instance.name};
