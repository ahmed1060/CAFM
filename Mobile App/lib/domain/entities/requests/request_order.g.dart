// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'request_order.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

RequestOrder _$RequestOrderFromJson(Map<String, dynamic> json) => RequestOrder(
  id: (json['id'] as num?)?.toInt(),
  workOrderType: (json['work_order_type'] as num?)?.toInt(),
  woNumber: json['wo_number'] as String?,
  serviceTypeId: (json['service_type'] as num?)?.toInt(),
  maintenanceCategoryId: (json['maintenance_category'] as num?)?.toInt(),
  priority: (json['priority'] as num?)?.toInt(),
  status: (json['status'] as num?)?.toInt(),
  description: json['description'] as String?,
  subLocation: json['sub_location'] as String?,
  location: json['location'] as String?,
  siteId: (json['site_id'] as num?)?.toInt(),
  site: json['site'] == null
      ? null
      : Site.fromJson(json['site'] as Map<String, dynamic>),
  building: json['building'] == null
      ? null
      : Building.fromJson(json['building'] as Map<String, dynamic>),
  floor: json['floor'] == null
      ? null
      : FloorOrder.fromJson(json['floor'] as Map<String, dynamic>),
  createdBy: json['createdBy'] == null
      ? null
      : CreatedBy.fromJson(json['createdBy'] as Map<String, dynamic>),
  reportedBy: json['reportedBy'] == null
      ? null
      : ReportedBy.fromJson(json['reportedBy'] as Map<String, dynamic>),
  assignedTo: json['assignedTo'] == null
      ? null
      : AssignedTo.fromJson(json['assignedTo'] as Map<String, dynamic>),
  assignmentHistory: (json['status_history'] as List<dynamic>?)
      ?.map((e) => AssignmentHistory.fromJson(e as Map<String, dynamic>))
      .toList(),
  media: (json['media'] as List<dynamic>?)
      ?.map((e) => RequestMedia.fromJson(e as Map<String, dynamic>))
      .toList(),
  createdAt: json['created_at'] as String?,
  department: WorkOrderDepartment.fromJsonOrNull(json['department']),
  departmentName: Name.fromJsonOrNull(json['department_name']),
  departmentCategory: json['department_category'] == null
      ? null
      : DepartmentCategory.fromJson(
          json['department_category'] as Map<String, dynamic>,
        ),
  asset: AssetOption.fromJsonOrNull(json['asset']),
  machineSource: (json['machine_source'] as num?)?.toInt(),
  machineNote: json['machine_note'] as String?,
  technicianUnavailable:
      json['technician_unavailable'] as Map<String, dynamic>?,
);

Map<String, dynamic> _$RequestOrderToJson(RequestOrder instance) =>
    <String, dynamic>{
      'id': instance.id,
      'work_order_type': instance.workOrderType,
      'wo_number': instance.woNumber,
      'service_type': instance.serviceTypeId,
      'maintenance_category': instance.maintenanceCategoryId,
      'priority': instance.priority,
      'status': instance.status,
      'description': instance.description,
      'sub_location': instance.subLocation,
      'location': instance.location,
      'site_id': instance.siteId,
      'site': instance.site,
      'building': instance.building,
      'floor': instance.floor,
      'createdBy': instance.createdBy,
      'reportedBy': instance.reportedBy,
      'assignedTo': instance.assignedTo,
      'status_history': instance.assignmentHistory,
      'media': instance.media,
      'created_at': instance.createdAt,
      'department': instance.department,
      'department_name': instance.departmentName,
      'department_category': instance.departmentCategory,
      'asset': instance.asset,
      'machine_source': instance.machineSource,
      'machine_note': instance.machineNote,
      'technician_unavailable': instance.technicianUnavailable,
    };

Site _$SiteFromJson(Map<String, dynamic> json) => Site(
  id: (json['id'] as num?)?.toInt(),
  companyId: (json['company_id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
  siteType: (json['site_type'] as num?)?.toInt(),
  status: (json['status'] as num?)?.toInt(),
  address: Address.fromJsonOrNull(json['address']),
  city: json['city'] as String?,
  country: json['country'] as String?,
  latitude: (json['latitude'] as num?)?.toDouble(),
  longitude: (json['longitude'] as num?)?.toDouble(),
);

Map<String, dynamic> _$SiteToJson(Site instance) => <String, dynamic>{
  'id': instance.id,
  'company_id': instance.companyId,
  'name': instance.name,
  'site_type': instance.siteType,
  'status': instance.status,
  'address': instance.address,
  'city': instance.city,
  'country': instance.country,
  'latitude': instance.latitude,
  'longitude': instance.longitude,
};

Address _$AddressFromJson(Map<String, dynamic> json) =>
    Address(ar: json['ar'] as String?, en: json['en'] as String?);

Map<String, dynamic> _$AddressToJson(Address instance) => <String, dynamic>{
  'ar': instance.ar,
  'en': instance.en,
};

RequestMedia _$RequestMediaFromJson(Map<String, dynamic> json) => RequestMedia(
  id: (json['id'] as num?)?.toInt(),
  fileUrl: json['file_url'] as String?,
);

Map<String, dynamic> _$RequestMediaToJson(RequestMedia instance) =>
    <String, dynamic>{'id': instance.id, 'file_url': instance.fileUrl};

Building _$BuildingFromJson(Map<String, dynamic> json) => Building(
  id: (json['id'] as num?)?.toInt(),
  siteId: (json['site_id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$BuildingToJson(Building instance) => <String, dynamic>{
  'id': instance.id,
  'site_id': instance.siteId,
  'name': instance.name,
};

FloorOrder _$FloorOrderFromJson(Map<String, dynamic> json) => FloorOrder(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] as String?,
);

Map<String, dynamic> _$FloorOrderToJson(FloorOrder instance) =>
    <String, dynamic>{'id': instance.id, 'name': instance.name};

Floor _$FloorFromJson(Map<String, dynamic> json) => Floor(
  id: (json['id'] as num?)?.toInt(),
  name: json['name'] == null
      ? null
      : Name.fromJson(json['name'] as Map<String, dynamic>),
);

Map<String, dynamic> _$FloorToJson(Floor instance) => <String, dynamic>{
  'id': instance.id,
  'name': instance.name,
};

CreatedBy _$CreatedByFromJson(Map<String, dynamic> json) => CreatedBy(
  id: (json['id'] as num?)?.toInt(),
  departmentId: (json['department_id'] as num?)?.toInt(),
  firstName: json['first_name'] as String?,
  lastName: json['last_name'] as String?,
  fullName: json['full_name'] as String?,
  email: json['email'] as String?,
  phone: json['phone'] as String?,
  status: (json['status'] as num?)?.toInt(),
  createdAt: json['created_at'] as String?,
  updatedAt: json['updated_at'] as String?,
);

Map<String, dynamic> _$CreatedByToJson(CreatedBy instance) => <String, dynamic>{
  'id': instance.id,
  'department_id': instance.departmentId,
  'first_name': instance.firstName,
  'last_name': instance.lastName,
  'full_name': instance.fullName,
  'email': instance.email,
  'phone': instance.phone,
  'status': instance.status,
  'created_at': instance.createdAt,
  'updated_at': instance.updatedAt,
};

ReportedBy _$ReportedByFromJson(Map<String, dynamic> json) => ReportedBy(
  id: (json['id'] as num?)?.toInt(),
  departmentId: (json['department_id'] as num?)?.toInt(),
  firstName: json['first_name'] as String?,
  lastName: json['last_name'] as String?,
  fullName: json['full_name'] as String?,
  email: json['email'] as String?,
  phone: json['phone'] as String?,
  status: (json['status'] as num?)?.toInt(),
  createdAt: json['created_at'] as String?,
  updatedAt: json['updated_at'] as String?,
);

Map<String, dynamic> _$ReportedByToJson(ReportedBy instance) =>
    <String, dynamic>{
      'id': instance.id,
      'department_id': instance.departmentId,
      'first_name': instance.firstName,
      'last_name': instance.lastName,
      'full_name': instance.fullName,
      'email': instance.email,
      'phone': instance.phone,
      'status': instance.status,
      'created_at': instance.createdAt,
      'updated_at': instance.updatedAt,
    };

AssignedTo _$AssignedToFromJson(Map<String, dynamic> json) => AssignedTo(
  id: (json['id'] as num?)?.toInt(),
  departmentId: (json['department_id'] as num?)?.toInt(),
  firstName: json['first_name'] as String?,
  lastName: json['last_name'] as String?,
  fullName: json['full_name'] as String?,
  email: json['email'] as String?,
  status: (json['status'] as num?)?.toInt(),
  createdAt: json['created_at'] as String?,
  updatedAt: json['updated_at'] as String?,
);

Map<String, dynamic> _$AssignedToToJson(AssignedTo instance) =>
    <String, dynamic>{
      'id': instance.id,
      'department_id': instance.departmentId,
      'first_name': instance.firstName,
      'last_name': instance.lastName,
      'full_name': instance.fullName,
      'email': instance.email,
      'status': instance.status,
      'created_at': instance.createdAt,
      'updated_at': instance.updatedAt,
    };

AssignmentHistory _$AssignmentHistoryFromJson(Map<String, dynamic> json) =>
    AssignmentHistory(
      status: (json['status'] as num?)?.toInt(),
      comments: json['comments'] as String?,
      createdAt: json['created_at'] as String?,
    );

Map<String, dynamic> _$AssignmentHistoryToJson(AssignmentHistory instance) =>
    <String, dynamic>{
      'status': instance.status,
      'comments': instance.comments,
      'created_at': instance.createdAt,
    };

AssignedToUser _$AssignedToUserFromJson(Map<String, dynamic> json) =>
    AssignedToUser(
      id: (json['id'] as num?)?.toInt(),
      departmentId: (json['department_id'] as num?)?.toInt(),
      firstName: json['first_name'] as String?,
      lastName: json['last_name'] as String?,
      fullName: json['full_name'] as String?,
      email: json['email'] as String?,
      status: (json['status'] as num?)?.toInt(),
      createdAt: json['created_at'] as String?,
      updatedAt: json['updated_at'] as String?,
    );

Map<String, dynamic> _$AssignedToUserToJson(AssignedToUser instance) =>
    <String, dynamic>{
      'id': instance.id,
      'department_id': instance.departmentId,
      'first_name': instance.firstName,
      'last_name': instance.lastName,
      'full_name': instance.fullName,
      'email': instance.email,
      'status': instance.status,
      'created_at': instance.createdAt,
      'updated_at': instance.updatedAt,
    };

AssignedByUser _$AssignedByUserFromJson(Map<String, dynamic> json) =>
    AssignedByUser(
      id: (json['id'] as num?)?.toInt(),
      departmentId: (json['department_id'] as num?)?.toInt(),
      firstName: json['first_name'] as String?,
      lastName: json['last_name'] as String?,
      fullName: json['full_name'] as String?,
      email: json['email'] as String?,
      phone: json['phone'] as String?,
      status: (json['status'] as num?)?.toInt(),
      createdAt: json['created_at'] as String?,
      updatedAt: json['updated_at'] as String?,
    );

Map<String, dynamic> _$AssignedByUserToJson(AssignedByUser instance) =>
    <String, dynamic>{
      'id': instance.id,
      'department_id': instance.departmentId,
      'first_name': instance.firstName,
      'last_name': instance.lastName,
      'full_name': instance.fullName,
      'email': instance.email,
      'phone': instance.phone,
      'status': instance.status,
      'created_at': instance.createdAt,
      'updated_at': instance.updatedAt,
    };
