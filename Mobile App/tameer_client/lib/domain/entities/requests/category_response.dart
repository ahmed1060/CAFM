import 'package:json_annotation/json_annotation.dart';

part 'category_response.g.dart';

@JsonSerializable()
class CategoryResponse {
  @JsonKey(name: 'data')
  final List<Category>? categories;
  final String? message;

  const CategoryResponse({this.message, this.categories});

  factory CategoryResponse.fromJson(Map<String, dynamic> json) =>
      _$CategoryResponseFromJson(json);

  Map<String, dynamic> toJson() => _$CategoryResponseToJson(this);
}

@JsonSerializable()
class Category {
  final int? id;
  final String? name;
  @JsonKey(name: 'maintenance_categories')
  final List<MaintenanceCategories>? maintenanceCategories;

  const Category({this.id, this.name, this.maintenanceCategories});

  factory Category.fromJson(Map<String, dynamic> json) =>
      _$CategoryFromJson(json);

  Map<String, dynamic> toJson() => _$CategoryToJson(this);
}

@JsonSerializable()
class MaintenanceCategories {
  final int? id;
  final String? name;

  const MaintenanceCategories({this.id, this.name});

  factory MaintenanceCategories.fromJson(Map<String, dynamic> json) =>
      _$MaintenanceCategoriesFromJson(json);

  Map<String, dynamic> toJson() => _$MaintenanceCategoriesToJson(this);
}
