import 'package:json_annotation/json_annotation.dart';

import '../orders/order.dart';

part 'assets_response.g.dart';

@JsonSerializable()
class AssetsResponse {
  final String? message;
  final List<Asset>? data;

  const AssetsResponse({
    this.message,
    this.data,
  });

  factory AssetsResponse.fromJson(Map<String, dynamic> json) =>
      _$AssetsResponseFromJson(json);

  Map<String, dynamic> toJson() => _$AssetsResponseToJson(this);
}

@JsonSerializable()
class Asset {
  final int? id;
  @JsonKey(name: 'serial_number')
  final String? serialNumber;
  final Name? name;
  @JsonKey(name: 'category_id')
  final int? categoryId;
  final String? manufacturer;
  final String? model;
  @JsonKey(name: 'status')
  final int? status;
  @JsonKey(name: 'site_id')
  final int? siteId;
  @JsonKey(name: 'location_details')
  final String? locationDetails;
  @JsonKey(name: 'qr_code_url')
  final String? qrCodeUrl;
  @JsonKey(name: 'installation_date')
  final String? installationDate;
  @JsonKey(name: 'warranty_expiry')
  final String? warrantyExpiry;
  @JsonKey(name: 'last_maintenance_date')
  final String? lastMaintenanceDate;
  final Site? site;
  @JsonKey(name: 'category_hierarchy')
  final CategoryHierarchy? categoryHierarchy;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  @JsonKey(name: 'updated_at')
  final String? updatedAt;

  const Asset({
    this.id,
    this.serialNumber,
    this.name,
    this.categoryId,
    this.manufacturer,
    this.model,
    this.status,
    this.siteId,
    this.locationDetails,
    this.qrCodeUrl,
    this.installationDate,
    this.warrantyExpiry,
    this.lastMaintenanceDate,
    this.site,
    this.categoryHierarchy,
    this.createdAt,
    this.updatedAt,
  });

  factory Asset.fromJson(Map<String, dynamic> json) =>
      _$AssetFromJson(json);

  Map<String, dynamic> toJson() => _$AssetToJson(this);
}

@JsonSerializable()
class Site {
  final int? id;
  @JsonKey(name: 'site_code')
  final String? siteCode;
  @JsonKey(name: 'company_id')
  final int? companyId;
  final Name? name;

  const Site({
    this.id,
    this.siteCode,
    this.companyId,
    this.name,
  });

  factory Site.fromJson(Map<String, dynamic> json) =>
      _$SiteFromJson(json);

  Map<String, dynamic> toJson() => _$SiteToJson(this);
}

@JsonSerializable()
class CategoryHierarchy {
  final Category? category;
  @JsonKey(name: 'sub_category')
  final SubCategory? subCategory;

  const CategoryHierarchy({
    this.category,
    this.subCategory,
  });

  factory CategoryHierarchy.fromJson(Map<String, dynamic> json) =>
      _$CategoryHierarchyFromJson(json);

  Map<String, dynamic> toJson() => _$CategoryHierarchyToJson(this);
}

@JsonSerializable()
class Category {
  final int? id;
  final Name? name;

  const Category({
    this.id,
    this.name,
  });

  factory Category.fromJson(Map<String, dynamic> json) =>
      _$CategoryFromJson(json);

  Map<String, dynamic> toJson() => _$CategoryToJson(this);
}

@JsonSerializable()
class SubCategory {
  final int? id;
  final Name? name;

  const SubCategory({
    this.id,
    this.name,
  });

  factory SubCategory.fromJson(Map<String, dynamic> json) =>
      _$SubCategoryFromJson(json);

  Map<String, dynamic> toJson() => _$SubCategoryToJson(this);
}
