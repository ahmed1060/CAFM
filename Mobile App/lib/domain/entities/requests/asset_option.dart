import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';

part 'asset_option.g.dart';

/// An asset's name: {en, ar} as the server sends it, or one string; anything else is no name.
class _NameConverter implements JsonConverter<Name?, Object?> {
  const _NameConverter();

  @override
  Name? fromJson(Object? json) {
    if (json is Map) {
      return Name(en: json['en']?.toString(), ar: json['ar']?.toString());
    }
    if (json is String) return Name(en: json, ar: json);
    return null;
  }

  @override
  Object? toJson(Name? name) => name?.toJson();
}

/// Asset domains, as the backend's AssetDomainEnum.
class AssetDomain {
  static const int facility = 1;
  static const int industrial = 2;
}

/// A machine (asset) the request form can pick, from GET /assets/options or, after a scan,
/// GET /assets/lookup (V7 / CAFM Industrial, S2). Every role that can create a request may read
/// these, at its own site only.
@JsonSerializable()
class AssetOption {
  final int? id;
  @JsonKey(name: 'serial_number')
  final String? serialNumber;
  @_NameConverter()
  final Name? name;
  @JsonKey(name: 'asset_domain')
  final int? assetDomain;
  @JsonKey(name: 'industrial_level')
  final int? industrialLevel;

  /// For a component or sub-assembly: the machine it belongs to.
  final AssetOptionMachine? machine;

  /// Merge decision (Dec 22): an Industrial machine with a work order In progress or On hold
  /// carries it, so the form can warn; the user still chooses whether to send the request.
  @JsonKey(name: 'open_work_order')
  final OpenWorkOrder? openWorkOrder;

  /// Only from a scan: proves to the server that this user scanned the sticker just now.
  @JsonKey(name: 'scan_token')
  final String? scanToken;

  const AssetOption({
    this.id,
    this.serialNumber,
    this.name,
    this.assetDomain,
    this.industrialLevel,
    this.machine,
    this.openWorkOrder,
    this.scanToken,
  });

  bool get isIndustrial => assetDomain == AssetDomain.industrial;

  factory AssetOption.fromJson(Map<String, dynamic> json) =>
      _$AssetOptionFromJson(json);

  /// A request with no machine sends null.
  static AssetOption? fromJsonOrNull(Object? json) =>
      json is Map<String, dynamic> ? AssetOption.fromJson(json) : null;

  Map<String, dynamic> toJson() => _$AssetOptionToJson(this);
}

@JsonSerializable()
class AssetOptionMachine {
  final int? id;
  @JsonKey(name: 'serial_number')
  final String? serialNumber;
  @_NameConverter()
  final Name? name;

  const AssetOptionMachine({this.id, this.serialNumber, this.name});

  factory AssetOptionMachine.fromJson(Map<String, dynamic> json) =>
      _$AssetOptionMachineFromJson(json);

  Map<String, dynamic> toJson() => _$AssetOptionMachineToJson(this);
}

@JsonSerializable()
class OpenWorkOrder {
  final int? id;
  @JsonKey(name: 'wo_number')
  final String? woNumber;

  /// 4 in progress, 5 on hold (WorkOrderStatusEnum).
  final int? status;
  @JsonKey(name: 'work_order_type')
  final int? workOrderType;

  const OpenWorkOrder({this.id, this.woNumber, this.status, this.workOrderType});

  factory OpenWorkOrder.fromJson(Map<String, dynamic> json) =>
      _$OpenWorkOrderFromJson(json);

  Map<String, dynamic> toJson() => _$OpenWorkOrderToJson(this);
}

@JsonSerializable()
class AssetOptionsMeta {
  /// The site's "Require machine scan" setting (decision M2).
  @JsonKey(name: 'require_machine_scan')
  final bool? requireMachineScan;

  /// The site's domain (Dec 22): 1 Facility, 2 Industrial, 3 Both.
  @JsonKey(name: 'site_domain')
  final int? siteDomain;

  /// IC-11 (owner, 24 Dec): the list holds Industrial machines only (a client user), so on a
  /// Facility site the form shows no machine field, as in v2.
  @JsonKey(name: 'industrial_only')
  final bool? industrialOnly;

  const AssetOptionsMeta({this.requireMachineScan, this.siteDomain, this.industrialOnly});

  factory AssetOptionsMeta.fromJson(Map<String, dynamic> json) =>
      _$AssetOptionsMetaFromJson(json);

  Map<String, dynamic> toJson() => _$AssetOptionsMetaToJson(this);
}

@JsonSerializable()
class AssetOptionsResponse {
  final List<AssetOption>? data;
  final AssetOptionsMeta? meta;

  const AssetOptionsResponse({this.data, this.meta});

  factory AssetOptionsResponse.fromJson(Map<String, dynamic> json) =>
      _$AssetOptionsResponseFromJson(json);

  Map<String, dynamic> toJson() => _$AssetOptionsResponseToJson(this);
}

@JsonSerializable()
class AssetLookupResponse {
  final AssetOption? data;

  const AssetLookupResponse({this.data});

  factory AssetLookupResponse.fromJson(Map<String, dynamic> json) =>
      _$AssetLookupResponseFromJson(json);

  Map<String, dynamic> toJson() => _$AssetLookupResponseToJson(this);
}
