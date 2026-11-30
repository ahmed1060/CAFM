// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'scan_qrcode_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

ScanQrcodeResponse _$ScanQrcodeResponseFromJson(Map<String, dynamic> json) =>
    ScanQrcodeResponse(
      success: json['success'] as bool?,
      message: json['message'] as String?,
      order: json['open_work_order'] == null
          ? null
          : Order.fromJson(json['open_work_order'] as Map<String, dynamic>),
      assetInfo: json['asset_info'] == null
          ? null
          : AssetInfo.fromJson(json['asset_info'] as Map<String, dynamic>),
      maintenanceSchedule: json['maintenance_schedule'] == null
          ? null
          : MaintenanceSchedule.fromJson(
              json['maintenance_schedule'] as Map<String, dynamic>,
            ),
      hasOpenWorkOrder: json['has_open_work_order'] as bool?,
    );

Map<String, dynamic> _$ScanQrcodeResponseToJson(ScanQrcodeResponse instance) =>
    <String, dynamic>{
      'success': instance.success,
      'message': instance.message,
      'open_work_order': instance.order,
      'asset_info': instance.assetInfo,
      'maintenance_schedule': instance.maintenanceSchedule,
      'has_open_work_order': instance.hasOpenWorkOrder,
    };

AssetInfo _$AssetInfoFromJson(Map<String, dynamic> json) => AssetInfo(
  id: (json['id'] as num?)?.toInt(),
  assetId: json['asset_id'] as String?,
  type: json['type'] as String?,
  location: json['location'] as String?,
  status: (json['status'] as num?)?.toInt(),
  statusLabel: json['status_label'] as String?,
);

Map<String, dynamic> _$AssetInfoToJson(AssetInfo instance) => <String, dynamic>{
  'id': instance.id,
  'asset_id': instance.assetId,
  'type': instance.type,
  'location': instance.location,
  'status': instance.status,
  'status_label': instance.statusLabel,
};

MaintenanceSchedule _$MaintenanceScheduleFromJson(Map<String, dynamic> json) =>
    MaintenanceSchedule(
      lastMaintenance: json['last_maintenance'] == null
          ? null
          : LastMaintenance.fromJson(
              json['last_maintenance'] as Map<String, dynamic>,
            ),
      nextMaintenance: json['next_maintenance'] == null
          ? null
          : LastMaintenance.fromJson(
              json['next_maintenance'] as Map<String, dynamic>,
            ),
    );

Map<String, dynamic> _$MaintenanceScheduleToJson(
  MaintenanceSchedule instance,
) => <String, dynamic>{
  'last_maintenance': instance.lastMaintenance,
  'next_maintenance': instance.nextMaintenance,
};

LastMaintenance _$LastMaintenanceFromJson(Map<String, dynamic> json) =>
    LastMaintenance(
      date: json['date'] as String?,
      description: json['description'] as String?,
    );

Map<String, dynamic> _$LastMaintenanceToJson(LastMaintenance instance) =>
    <String, dynamic>{
      'date': instance.date,
      'description': instance.description,
    };
