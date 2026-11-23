import 'package:json_annotation/json_annotation.dart';

import '../orders/order.dart';

part 'assets_categories_reponse.g.dart';

@JsonSerializable()
class AssetsCategoriesReponse {
  @JsonKey(name: 'message')
  final String? message;
  final List<AssetCategory>? data;

  const AssetsCategoriesReponse({
    this.message,
    this.data,
  });

  factory AssetsCategoriesReponse.fromJson(Map<String, dynamic> json) =>
      _$AssetsCategoriesReponseFromJson(json);

  Map<String, dynamic> toJson() => _$AssetsCategoriesReponseToJson(this);
}

@JsonSerializable()
class AssetCategory {
  final int? id;
  @JsonKey(name: 'parent_id')
  final int? parentId;
  final int? level;
  final Name? name;
  final String? code;
  @JsonKey(name: 'sub_categories_count')
  final int? subCategoriesCount;
  @JsonKey(name: 'types_count')
  final int? typesCount;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  @JsonKey(name: 'updated_at')
  final String? updatedAt;

  const AssetCategory({
    this.id,
    this.parentId,
    this.level,
    this.name,
    this.code,
    this.subCategoriesCount,
    this.typesCount,
    this.createdAt,
    this.updatedAt,
  });

  factory AssetCategory.fromJson(Map<String, dynamic> json) =>
      _$AssetCategoryFromJson(json);

  Map<String, dynamic> toJson() => _$AssetCategoryToJson(this);
}
