import 'dart:developer';

import 'package:flutter/widgets.dart';
import 'package:json_annotation/json_annotation.dart';

import '../../../core/utils/enum_catalog.dart';
import '../orders/order.dart';
import 'asset_option.dart';
import 'department_response.dart';

part 'request_order.g.dart';

@JsonSerializable()
class RequestOrder {
  final int? id;
  @JsonKey(name: 'work_order_type')
  final int? workOrderType;
  @JsonKey(name: 'wo_number')
  final String? woNumber;
  @JsonKey(name: 'service_type')
  final int? serviceTypeId;
  @JsonKey(name: 'maintenance_category')
  final int? maintenanceCategoryId;
  final int? priority;
  final int? status;
  final String? description;
  @JsonKey(name: 'sub_location')
  final String? subLocation;
  final String? location;
  @JsonKey(name: 'site_id')
  final int? siteId;
  final Site? site;
  final Building? building;
  final FloorOrder? floor;
  final CreatedBy? createdBy;
  final ReportedBy? reportedBy;
  final AssignedTo? assignedTo;
  @JsonKey(name: 'status_history')
  final List<AssignmentHistory>? assignmentHistory;
  @JsonKey(name: 'media')
  final List<RequestMedia>? media;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  @JsonKey(fromJson: WorkOrderDepartment.fromJsonOrNull)
  final WorkOrderDepartment? department;
  // The list sends the department's name alone.
  @JsonKey(name: 'department_name', fromJson: Name.fromJsonOrNull)
  final Name? departmentName;
  @JsonKey(name: 'department_category')
  final DepartmentCategory? departmentCategory;
  // V7 S2: the machine, and how it was chosen (1 scanned, 2 picked from the list).
  @JsonKey(fromJson: AssetOption.fromJsonOrNull)
  final AssetOption? asset;
  @JsonKey(name: 'machine_source')
  final int? machineSource;
  @JsonKey(name: 'machine_note')
  final String? machineNote;
  // CC-28: set while the work waits for a new technician; only the details send it.
  @JsonKey(name: 'technician_unavailable')
  final Map<String, dynamic>? technicianUnavailable;

  const RequestOrder({
    this.id,
    this.workOrderType,
    this.woNumber,
    this.serviceTypeId,
    this.maintenanceCategoryId,
    this.priority,
    this.status,
    this.description,
    this.subLocation,
    this.location,
    this.siteId,
    this.site,
    this.building,
    this.floor,
    this.createdBy,
    this.reportedBy,
    this.assignedTo,
    this.assignmentHistory,
    this.media,
    this.createdAt,
    this.department,
    this.departmentName,
    this.departmentCategory,
    this.asset,
    this.machineSource,
    this.machineNote,
    this.technicianUnavailable,
  });

  factory RequestOrder.fromJson(Map<String, dynamic> json) =>
      _$RequestOrderFromJson(json);

  Map<String, dynamic> toJson() => _$RequestOrderToJson(this);

  /// Department and category; requests made before departments show their old type.
  String categoryText(BuildContext context) {
    final names = [
      (department?.name ?? departmentName)?.getName(context),
      departmentCategory?.name?.getName(context),
    ].where((name) => name != null && name.isNotEmpty);
    if (names.isNotEmpty) return names.join(' • ');
    return [
      enumLabelById(context, EnumGroup.serviceType, serviceTypeId),
      enumLabelById(context, EnumGroup.maintenanceCategory, maintenanceCategoryId),
    ].whereType<String>().join(' • ');
  }
}

@JsonSerializable()
class Site {
  final int? id;
  @JsonKey(name: 'company_id')
  final int? companyId;
  final Name? name;
  @JsonKey(name: 'site_type')
  final int? siteType;
  final int? status;
  @JsonKey(fromJson: Address.fromJsonOrNull)
  final Address? address;
  final String? city;
  final String? country;
  final double? latitude;
  final double? longitude;

  const Site({
    this.id,
    this.companyId,
    this.name,
    this.siteType,
    this.status,
    this.address,
    this.city,
    this.country,
    this.latitude,
    this.longitude
  });

  factory Site.fromJson(Map<String, dynamic> json) =>
      _$SiteFromJson(json);

  Map<String, dynamic> toJson() => _$SiteToJson(this);
}

@JsonSerializable()
class Address {
  final String? ar;
  final String? en;

  const Address({
    this.ar,
    this.en,
  });

  factory Address.fromJson(Map<String, dynamic> json) =>
      _$AddressFromJson(json);

  /// A site without an address comes from the server as `[]`, not null.
  static Address? fromJsonOrNull(Object? json) =>
      json is Map<String, dynamic> ? Address.fromJson(json) : null;

  Map<String, dynamic> toJson() => _$AddressToJson(this);
}

@JsonSerializable()
class RequestMedia {
  final int? id;
  @JsonKey(name: 'file_url')
  final String? fileUrl;

  const RequestMedia({
    this.id,
    this.fileUrl,
  });

  factory RequestMedia.fromJson(Map<String, dynamic> json) =>
      _$RequestMediaFromJson(json);

  Map<String, dynamic> toJson() => _$RequestMediaToJson(this);
}

@JsonSerializable()
class Building {
  final int? id;
  @JsonKey(name: 'site_id')
  final int? siteId;
  final Name? name;

  const Building({
    this.id,
    this.siteId,
    this.name
  });

  factory Building.fromJson(Map<String, dynamic> json) =>
      _$BuildingFromJson(json);

  Map<String, dynamic> toJson() => _$BuildingToJson(this);
}


@JsonSerializable()
class FloorOrder {
  final int? id;
  final String? name;

  const FloorOrder({
    this.id,
    this.name,
  });

  factory FloorOrder.fromJson(Map<String, dynamic> json) =>
      _$FloorOrderFromJson(json);

  Map<String, dynamic> toJson() => _$FloorOrderToJson(this);
}
@JsonSerializable()
class Floor {
  final int? id;
  final Name? name;

  const Floor({
    this.id,
    this.name,
  });

  factory Floor.fromJson(Map<String, dynamic> json) =>
      _$FloorFromJson(json);

  Map<String, dynamic> toJson() => _$FloorToJson(this);
}

@JsonSerializable()
class CreatedBy {
  final int? id;
  @JsonKey(name: 'department_id')
  final int? departmentId;
  @JsonKey(name: 'first_name')
  final String? firstName;
  @JsonKey(name: 'last_name')
  final String? lastName;
  @JsonKey(name: 'full_name')
  final String? fullName;
  final String? email;
  final String? phone;
  final int? status;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  @JsonKey(name: 'updated_at')
  final String? updatedAt;

  const CreatedBy({
    this.id,
    this.departmentId,
    this.firstName,
    this.lastName,
    this.fullName,
    this.email,
    this.phone,
    this.status,
    this.createdAt,
    this.updatedAt,
  });

  factory CreatedBy.fromJson(Map<String, dynamic> json) =>
      _$CreatedByFromJson(json);

  Map<String, dynamic> toJson() => _$CreatedByToJson(this);
}

@JsonSerializable()
class ReportedBy {
  final int? id;
  @JsonKey(name: 'department_id')
  final int? departmentId;
  @JsonKey(name: 'first_name')
  final String? firstName;
  @JsonKey(name: 'last_name')
  final String? lastName;
  @JsonKey(name: 'full_name')
  final String? fullName;
  final String? email;
  final String? phone;
  final int? status;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  @JsonKey(name: 'updated_at')
  final String? updatedAt;

  const ReportedBy({
    this.id,
    this.departmentId,
    this.firstName,
    this.lastName,
    this.fullName,
    this.email,
    this.phone,
    this.status,
    this.createdAt,
    this.updatedAt,
  });

  factory ReportedBy.fromJson(Map<String, dynamic> json) =>
      _$ReportedByFromJson(json);

  Map<String, dynamic> toJson() => _$ReportedByToJson(this);
}

@JsonSerializable()
class AssignedTo {
  final int? id;
  @JsonKey(name: 'department_id')
  final int? departmentId;
  @JsonKey(name: 'first_name')
  final String? firstName;
  @JsonKey(name: 'last_name')
  final String? lastName;
  @JsonKey(name: 'full_name')
  final String? fullName;
  final String? email;
  final int? status;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  @JsonKey(name: 'updated_at')
  final String? updatedAt;

  const AssignedTo({
    this.id,
    this.departmentId,
    this.firstName,
    this.lastName,
    this.fullName,
    this.email,
    this.status,
    this.createdAt,
    this.updatedAt,
  });

  factory AssignedTo.fromJson(Map<String, dynamic> json) =>
      _$AssignedToFromJson(json);

  Map<String, dynamic> toJson() => _$AssignedToToJson(this);
}

@JsonSerializable()
class AssignmentHistory {
  final int? status;
  final String? comments;
  @JsonKey(name: 'created_at')
  final String? createdAt;

  const AssignmentHistory({
    this.status,
    this.comments,
    this.createdAt,
  });

  factory AssignmentHistory.fromJson(Map<String, dynamic> json) =>
      _$AssignmentHistoryFromJson(json);

  Map<String, dynamic> toJson() => _$AssignmentHistoryToJson(this);
}

@JsonSerializable()
class AssignedToUser {
  final int? id;
  @JsonKey(name: 'department_id')
  final int? departmentId;
  @JsonKey(name: 'first_name')
  final String? firstName;
  @JsonKey(name: 'last_name')
  final String? lastName;
  @JsonKey(name: 'full_name')
  final String? fullName;
  final String? email;
  final int? status;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  @JsonKey(name: 'updated_at')
  final String? updatedAt;

  const AssignedToUser({
    this.id,
    this.departmentId,
    this.firstName,
    this.lastName,
    this.fullName,
    this.email,
    this.status,
    this.createdAt,
    this.updatedAt,
  });

  factory AssignedToUser.fromJson(Map<String, dynamic> json) =>
      _$AssignedToUserFromJson(json);

  Map<String, dynamic> toJson() => _$AssignedToUserToJson(this);
}

@JsonSerializable()
class AssignedByUser {
  final int? id;
  @JsonKey(name: 'department_id')
  final int? departmentId;
  @JsonKey(name: 'first_name')
  final String? firstName;
  @JsonKey(name: 'last_name')
  final String? lastName;
  @JsonKey(name: 'full_name')
  final String? fullName;
  final String? email;
  final String? phone;
  final int? status;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  @JsonKey(name: 'updated_at')
  final String? updatedAt;

  const AssignedByUser({
    this.id,
    this.departmentId,
    this.firstName,
    this.lastName,
    this.fullName,
    this.email,
    this.phone,
    this.status,
    this.createdAt,
    this.updatedAt,
  });

  factory AssignedByUser.fromJson(Map<String, dynamic> json) =>
      _$AssignedByUserFromJson(json);

  Map<String, dynamic> toJson() => _$AssignedByUserToJson(this);
}
