import 'package:flutter/cupertino.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/domain/entities/orders/meter_reading.dart';
import 'package:tameer_client/domain/entities/orders/order_check_list.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart'
    show RequestMedia;
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../core/utils/enums.dart';

part 'order.g.dart';

@JsonSerializable(explicitToJson: true)
class Order {
  final int? id;
  @JsonKey(name: 'wo_number')
  final String? woNumber;
  @JsonKey(name: 'work_order_type')
  final int? workOrderType;
  final int? status;
  final int? priority;
  final String? description;
  @JsonKey(name: 'sub_location')
  final String? subLocation;
  final Site? site;
  @JsonKey(name: 'created_at')
  final String? createdAt;
  final Asset? asset;
  final List<OrderCheckList>? checklists;
  final List<MaintenanceTasks>? tasks;
  final WorkOrderDepartment? department;
  // V7 S4: a PPM's plan, with its running-hours interval when it has one.
  @JsonKey(name: 'ppm_plan', fromJson: OrderPpmPlan.fromJsonOrNull)
  final OrderPpmPlan? ppmPlan;
  final List<RequestMedia>? media;

  const Order({
    this.id,
    this.woNumber,
    this.workOrderType,
    this.status,
    this.priority,
    this.description,
    this.subLocation,
    this.site,
    this.createdAt,
    this.asset,
    this.checklists,
    this.tasks,
    this.department,
    this.ppmPlan,
    this.media,
  });

  factory Order.fromJson(Map<String, dynamic> json) => _$OrderFromJson(json);

  Map<String, dynamic> toJson() => _$OrderToJson(this);

  WorkOrderTypeEnum? get orderType =>
      WorkOrderTypeEnum.fromIdOrNull(workOrderType);

  /// Finishing this PPM needs the machine's counter reading (S4, decision Q4).
  bool get needsCounterReading => ppmPlan?.hoursInterval != null && asset?.id != null;

  bool canCompleteOrder() {
    bool allCheckListCompleted = true;
    final checkList = tasks ?? [];
    for (var action in checkList) {
      bool isRequired = action.required ?? false;
      if (isRequired && action.completed != 1) {
        allCheckListCompleted = false;
        break;
      }
    }
    return allCheckListCompleted;
  }
}

@JsonSerializable(explicitToJson: true)
class Site {
  final int? id;
  @JsonKey(name: 'site_code')
  final String? siteCode;
  final Name? name;

  const Site({this.id, this.siteCode, this.name});

  factory Site.fromJson(Map<String, dynamic> json) => _$SiteFromJson(json);

  Map<String, dynamic> toJson() => _$SiteToJson(this);
}

@JsonSerializable(explicitToJson: true)
class Asset {
  final int? id;
  @JsonKey(name: 'site_code')
  final String? serial_number;
  final Name? name;

  const Asset({this.id, this.serial_number, this.name});

  factory Asset.fromJson(Map<String, dynamic> json) => _$AssetFromJson(json);

  Map<String, dynamic> toJson() => _$AssetToJson(this);
}

@JsonSerializable()
class Name {
  final String? ar;
  final String? en;

  const Name({this.ar, this.en});

  factory Name.fromJson(Map<String, dynamic> json) => _$NameFromJson(json);

  /// An empty translation comes from the server as `[]`, not null.
  static Name? fromJsonOrNull(Object? json) =>
      json is Map<String, dynamic> ? Name.fromJson(json) : null;

  Map<String, dynamic> toJson() => _$NameToJson(this);

  String getName(BuildContext context) {
    if (AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
      return ar ?? '';
    } else {
      return en ?? '';
    }
  }
}

/// The department of a work order, PPM order or PPM plan (P1-31/P1-32, contracts C3 and C4).
/// Written by hand (not generated): its name may come as {en, ar} or as one string.
class WorkOrderDepartment {
  final int? id;
  final Name? name;
  final String? code;
  final String? serviceClass;

  const WorkOrderDepartment({this.id, this.name, this.code, this.serviceClass});

  factory WorkOrderDepartment.fromJson(Map<String, dynamic> json) {
    final raw = json['name'];
    return WorkOrderDepartment(
      id: (json['id'] as num?)?.toInt(),
      name: raw is Map<String, dynamic>
          ? Name.fromJson(raw)
          : raw is String
              ? Name(en: raw, ar: raw)
              : null,
      code: json['code'] as String?,
      // The API sends the class as `service_class`, a number (P1-31).
      serviceClass: (json['service_class'] ?? json['class'])?.toString(),
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
    'id': id,
    'name': name?.toJson(),
    'code': code,
    'class': serviceClass,
  };

  static WorkOrderDepartment? fromJsonOrNull(Object? json) =>
      json is Map<String, dynamic> ? WorkOrderDepartment.fromJson(json) : null;
}

/// A technician's "specialty": all their departments when the API lists them
/// (WO-10, P1-42), otherwise the single label it sent before.
String specialtyText(
  BuildContext context, {
  List<WorkOrderDepartment>? departments,
  String? fallback,
}) {
  final names = (departments ?? const <WorkOrderDepartment>[])
      .map((d) => d.name?.getName(context) ?? '')
      .where((n) => n.isNotEmpty)
      .toList();
  return names.isNotEmpty ? names.join(' · ') : (fallback ?? '');
}

List<WorkOrderDepartment>? departmentsFromJson(Object? json) => json is List
    ? json.whereType<Map<String, dynamic>>().map(WorkOrderDepartment.fromJson).toList()
    : null;
