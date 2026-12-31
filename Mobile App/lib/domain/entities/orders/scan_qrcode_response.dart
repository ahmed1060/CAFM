import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:injectable/injectable.dart' hide Order;
import 'package:json_annotation/json_annotation.dart';

import 'order.dart';

part 'scan_qrcode_response.g.dart';

@JsonSerializable()
class ScanQrcodeResponse {
  final bool? success;
  final String? message;
  @JsonKey(name: "open_work_order")
  final Order? order;
  @JsonKey(name: "asset_info")
  final AssetInfo? assetInfo;
  @JsonKey(name: "maintenance_schedule")
  final MaintenanceSchedule? maintenanceSchedule;
  @JsonKey(name: "has_open_work_order")
  final bool? hasOpenWorkOrder;

  const ScanQrcodeResponse({
    this.success,
    this.message,
    this.order,
    this.assetInfo,
    this.maintenanceSchedule,
    this.hasOpenWorkOrder,
  });

  factory ScanQrcodeResponse.fromJson(Map<String, dynamic> json) =>
      _$ScanQrcodeResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$ScanQrcodeResponseToJson(this);
}

@JsonSerializable()
class AssetInfo {
  final int? id;
  @JsonKey(name: 'asset_id')
  final String? assetId;
  final String? type;
  final String? location;
  final int? status;
  @JsonKey(name: 'status_label')
  final String? statusLabel;

  const AssetInfo({this.id, this.assetId, this.type,this.location,this.status,this.statusLabel,});

  factory AssetInfo.fromJson(Map<String, dynamic> json) => _$AssetInfoFromJson(json);

  Map<String, dynamic> toJson() => _$AssetInfoToJson(this);
}

@JsonSerializable()
class MaintenanceSchedule {
  @JsonKey(name: 'last_maintenance')
  final LastMaintenance? lastMaintenance;
  @JsonKey(name: 'next_maintenance')
  final LastMaintenance? nextMaintenance;

  const MaintenanceSchedule({this.lastMaintenance, this.nextMaintenance});

  factory MaintenanceSchedule.fromJson(Map<String, dynamic> json) => _$MaintenanceScheduleFromJson(json);

  Map<String, dynamic> toJson() => _$MaintenanceScheduleToJson(this);
}

@JsonSerializable()
class LastMaintenance {
  final String? date;
  final String? description;

  const LastMaintenance({this.date, this.description});

  factory LastMaintenance.fromJson(Map<String, dynamic> json) => _$LastMaintenanceFromJson(json);

  Map<String, dynamic> toJson() => _$LastMaintenanceToJson(this);
}
