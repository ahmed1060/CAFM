// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'asset_option.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

AssetOption _$AssetOptionFromJson(Map<String, dynamic> json) => AssetOption(
  id: (json['id'] as num?)?.toInt(),
  serialNumber: json['serial_number'] as String?,
  name: const _NameConverter().fromJson(json['name']),
  assetDomain: (json['asset_domain'] as num?)?.toInt(),
  industrialLevel: (json['industrial_level'] as num?)?.toInt(),
  machine: json['machine'] == null
      ? null
      : AssetOptionMachine.fromJson(json['machine'] as Map<String, dynamic>),
  openWorkOrder: json['open_work_order'] == null
      ? null
      : OpenWorkOrder.fromJson(json['open_work_order'] as Map<String, dynamic>),
  scanToken: json['scan_token'] as String?,
);

Map<String, dynamic> _$AssetOptionToJson(AssetOption instance) =>
    <String, dynamic>{
      'id': instance.id,
      'serial_number': instance.serialNumber,
      'name': const _NameConverter().toJson(instance.name),
      'asset_domain': instance.assetDomain,
      'industrial_level': instance.industrialLevel,
      'machine': instance.machine,
      'open_work_order': instance.openWorkOrder,
      'scan_token': instance.scanToken,
    };

AssetOptionMachine _$AssetOptionMachineFromJson(Map<String, dynamic> json) =>
    AssetOptionMachine(
      id: (json['id'] as num?)?.toInt(),
      serialNumber: json['serial_number'] as String?,
      name: const _NameConverter().fromJson(json['name']),
    );

Map<String, dynamic> _$AssetOptionMachineToJson(AssetOptionMachine instance) =>
    <String, dynamic>{
      'id': instance.id,
      'serial_number': instance.serialNumber,
      'name': const _NameConverter().toJson(instance.name),
    };

OpenWorkOrder _$OpenWorkOrderFromJson(Map<String, dynamic> json) =>
    OpenWorkOrder(
      id: (json['id'] as num?)?.toInt(),
      woNumber: json['wo_number'] as String?,
      status: (json['status'] as num?)?.toInt(),
      workOrderType: (json['work_order_type'] as num?)?.toInt(),
    );

Map<String, dynamic> _$OpenWorkOrderToJson(OpenWorkOrder instance) =>
    <String, dynamic>{
      'id': instance.id,
      'wo_number': instance.woNumber,
      'status': instance.status,
      'work_order_type': instance.workOrderType,
    };

AssetOptionsMeta _$AssetOptionsMetaFromJson(Map<String, dynamic> json) =>
    AssetOptionsMeta(
      requireMachineScan: json['require_machine_scan'] as bool?,
      siteDomain: (json['site_domain'] as num?)?.toInt(),
      industrialOnly: json['industrial_only'] as bool?,
    );

Map<String, dynamic> _$AssetOptionsMetaToJson(AssetOptionsMeta instance) =>
    <String, dynamic>{
      'require_machine_scan': instance.requireMachineScan,
      'site_domain': instance.siteDomain,
      'industrial_only': instance.industrialOnly,
    };

AssetOptionsResponse _$AssetOptionsResponseFromJson(
  Map<String, dynamic> json,
) => AssetOptionsResponse(
  data: (json['data'] as List<dynamic>?)
      ?.map((e) => AssetOption.fromJson(e as Map<String, dynamic>))
      .toList(),
  meta: json['meta'] == null
      ? null
      : AssetOptionsMeta.fromJson(json['meta'] as Map<String, dynamic>),
);

Map<String, dynamic> _$AssetOptionsResponseToJson(
  AssetOptionsResponse instance,
) => <String, dynamic>{'data': instance.data, 'meta': instance.meta};

AssetLookupResponse _$AssetLookupResponseFromJson(Map<String, dynamic> json) =>
    AssetLookupResponse(
      data: json['data'] == null
          ? null
          : AssetOption.fromJson(json['data'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$AssetLookupResponseToJson(
  AssetLookupResponse instance,
) => <String, dynamic>{'data': instance.data};
