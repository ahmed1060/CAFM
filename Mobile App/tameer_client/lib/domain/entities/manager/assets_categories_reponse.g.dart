// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'assets_categories_reponse.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

AssetsCategoriesReponse _$AssetsCategoriesReponseFromJson(
  Map<String, dynamic> json,
) => AssetsCategoriesReponse(
  message: json['message'] as String?,
  data: (json['data'] as List<dynamic>?)
      ?.map((e) => AssetCategory.fromJson(e as Map<String, dynamic>))
      .toList(),
);

Map<String, dynamic> _$AssetsCategoriesReponseToJson(
  AssetsCategoriesReponse instance,
) => <String, dynamic>{'message': instance.message, 'data': instance.data};

AssetCategory _$AssetCategoryFromJson(Map<String, dynamic> json) =>
    AssetCategory(
      id: (json['id'] as num?)?.toInt(),
      parentId: (json['parent_id'] as num?)?.toInt(),
      level: (json['level'] as num?)?.toInt(),
      name: json['name'] == null
          ? null
          : Name.fromJson(json['name'] as Map<String, dynamic>),
      code: json['code'] as String?,
      subCategoriesCount: (json['sub_categories_count'] as num?)?.toInt(),
      typesCount: (json['types_count'] as num?)?.toInt(),
      createdAt: json['created_at'] as String?,
      updatedAt: json['updated_at'] as String?,
    );

Map<String, dynamic> _$AssetCategoryToJson(AssetCategory instance) =>
    <String, dynamic>{
      'id': instance.id,
      'parent_id': instance.parentId,
      'level': instance.level,
      'name': instance.name,
      'code': instance.code,
      'sub_categories_count': instance.subCategoriesCount,
      'types_count': instance.typesCount,
      'created_at': instance.createdAt,
      'updated_at': instance.updatedAt,
    };
