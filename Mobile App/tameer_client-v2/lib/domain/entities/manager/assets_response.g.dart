// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'assets_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

AssetsResponse _$AssetsResponseFromJson(Map<String, dynamic> json) =>
    AssetsResponse(
      message: json['message'] as String?,
      data: (json['data'] as List<dynamic>?)
          ?.map((e) => Asset.fromJson(e as Map<String, dynamic>))
          .toList(),
    );

Map<String, dynamic> _$AssetsResponseToJson(AssetsResponse instance) =>
    <String, dynamic>{'message': instance.message, 'data': instance.data};

Asset _$AssetFromJson(Map<String, dynamic> json) => Asset(
  id: (json['id'] as num?)?.toInt(),
  serialNumber: json['serial_number'] as String?,
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
  categoryId: (json['category_id'] as num?)?.toInt(),
  manufacturer: json['manufacturer'] as String?,
  model: json['model'] as String?,
  status: (json['status'] as num?)?.toInt(),
  siteId: (json['site_id'] as num?)?.toInt(),
  locationDetails: json['location_details'] as String?,
  qrCodeUrl: json['qr_code_url'] as String?,
  installationDate: json['installation_date'] as String?,
  warrantyExpiry: json['warranty_expiry'] as String?,
  lastMaintenanceDate: json['last_maintenance_date'] as String?,
  site: json['site'] == null
      ? null
      : Site.fromJson(json['site'] as Map<String, dynamic>),
  categoryHierarchy: json['category_hierarchy'] == null
      ? null
      : CategoryHierarchy.fromJson(
          json['category_hierarchy'] as Map<String, dynamic>,
        ),
  createdAt: json['created_at'] as String?,
  updatedAt: json['updated_at'] as String?,
);

Map<String, dynamic> _$AssetToJson(Asset instance) => <String, dynamic>{
  'id': instance.id,
  'serial_number': instance.serialNumber,
  'name': instance.name,
  'category_id': instance.categoryId,
  'manufacturer': instance.manufacturer,
  'model': instance.model,
  'status': instance.status,
  'site_id': instance.siteId,
  'location_details': instance.locationDetails,
  'qr_code_url': instance.qrCodeUrl,
  'installation_date': instance.installationDate,
  'warranty_expiry': instance.warrantyExpiry,
  'last_maintenance_date': instance.lastMaintenanceDate,
  'site': instance.site,
  'category_hierarchy': instance.categoryHierarchy,
  'created_at': instance.createdAt,
  'updated_at': instance.updatedAt,
};

Site _$SiteFromJson(Map<String, dynamic> json) => Site(
  id: (json['id'] as num?)?.toInt(),
  siteCode: json['site_code'] as String?,
  companyId: (json['company_id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$SiteToJson(Site instance) => <String, dynamic>{
  'id': instance.id,
  'site_code': instance.siteCode,
  'company_id': instance.companyId,
  'name': instance.name,
};

CategoryHierarchy _$CategoryHierarchyFromJson(Map<String, dynamic> json) =>
    CategoryHierarchy(
      category: json['category'] == null
          ? null
          : Category.fromJson(json['category'] as Map<String, dynamic>),
      subCategory: json['sub_category'] == null
          ? null
          : SubCategory.fromJson(json['sub_category'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$CategoryHierarchyToJson(CategoryHierarchy instance) =>
    <String, dynamic>{
      'category': instance.category,
      'sub_category': instance.subCategory,
    };

Category _$CategoryFromJson(Map<String, dynamic> json) => Category(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$CategoryToJson(Category instance) => <String, dynamic>{
  'id': instance.id,
  'name': instance.name,
};

SubCategory _$SubCategoryFromJson(Map<String, dynamic> json) => SubCategory(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$SubCategoryToJson(SubCategory instance) =>
    <String, dynamic>{'id': instance.id, 'name': instance.name};
