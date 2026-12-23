// V7 parts catalog (owner, Dec 23): the spare parts list under an Industrial machine and the parts
// of a work order, as the server sends them. Stock is the machine's site's; null means unknown, not 0.
//   GET  /assets/{id}/spare-parts        the machine's list, a page at a time (search, page, per_page),
//                                        with meta.industrial and meta.can_manage
//   POST /assets/{id}/spare-parts        add a part under the machine (spare_parts.manage)
//   GET  /work-orders/{id}/parts         the work order's parts
//   GET  /work-orders/{id}/part-options  an Industrial work order's machine's parts, searched on the server
//   POST /work-orders/{id}/parts         request a part, or record one fitted, by asset_spare_part_id
import 'package:dio/dio.dart';
import 'package:tameer_client/core/utils/app_constants.dart';

double? _number(dynamic value) {
  if (value == null) return null;
  if (value is num) return value.toDouble();
  return double.tryParse(value.toString());
}

String? _text(dynamic value) {
  if (value == null) return null;
  final text = value.toString().trim();
  return text.isEmpty ? null : text;
}

/// "12.0" -> "12", 2.5 -> "2.5", null -> null.
String? formatNumber(double? value) {
  if (value == null) return null;
  return value == value.roundToDouble() ? value.toInt().toString() : value.toString();
}

class PartStock {
  final double? onHand;
  final double? minStock;
  final bool belowMin;
  final bool isTestData;

  const PartStock({this.onHand, this.minStock, this.belowMin = false, this.isTestData = false});

  factory PartStock.fromJson(Map<String, dynamic>? json) => PartStock(
        onHand: _number(json?['quantity_on_hand']),
        minStock: _number(json?['min_stock']),
        belowMin: json?['below_min'] == true,
        isTestData: json?['is_test_data'] == true,
      );
}

/// One part at one place on a machine, or on one of its units or components.
class MachinePart {
  final int id;
  final int? assetId;
  final String? assetName;
  final String partNumber;
  final String? maker;
  final String? description;
  final String? assemblyNo;
  final String? assemblyGroup;
  final String? position;
  final double? quantity;
  final String? unit;
  final bool isCritical;
  final String? note;
  final PartStock stock;
  final List<String> suppliers;

  const MachinePart({
    required this.id,
    required this.partNumber,
    this.assetId,
    this.assetName,
    this.maker,
    this.description,
    this.assemblyNo,
    this.assemblyGroup,
    this.position,
    this.quantity,
    this.unit,
    this.isCritical = false,
    this.note,
    this.stock = const PartStock(),
    this.suppliers = const [],
  });

  factory MachinePart.fromJson(Map<String, dynamic> json, {String lang = 'en'}) {
    final asset = json['asset'] is Map ? Map<String, dynamic>.from(json['asset'] as Map) : null;
    final names = asset?['name'] is Map ? Map<String, dynamic>.from(asset!['name'] as Map) : const <String, dynamic>{};
    return MachinePart(
      id: (json['id'] as num).toInt(),
      assetId: (json['asset_id'] as num?)?.toInt(),
      assetName: _text(names[lang]) ?? _text(names['en']) ?? _text(asset?['serial_number']),
      partNumber: _text(json['part_number']) ?? '',
      maker: _text(json['maker']),
      description: _text(json['description']),
      assemblyNo: _text(json['assembly_no']),
      assemblyGroup: _text(json['assembly_group']),
      position: _text(json['position']),
      quantity: _number(json['quantity']),
      unit: _text(json['unit']),
      isCritical: json['is_critical'] == true,
      note: _text(json['note']),
      stock: PartStock.fromJson(json['stock'] is Map ? Map<String, dynamic>.from(json['stock'] as Map) : null),
      suppliers: [
        for (final s in (json['suppliers'] as List? ?? const []))
          if (s is Map && _text(s['name']) != null) _text(s['name'])!,
      ],
    );
  }

  /// Number, description, then where it sits (assembly, group, position), for a picker. Many
  /// places share a number and description, so the group tells them apart.
  String get label => [
        partNumber,
        if (description != null) description!,
        if (assemblyNo != null || assemblyGroup != null || position != null)
          [assemblyNo, assemblyGroup, position].whereType<String>().join(' / '),
      ].join(' · ');
}

/// One page of a machine's list; [total] counts every part that matches, on all pages.
class MachinePartsList {
  final List<MachinePart> parts;
  final bool industrial;
  final bool canManage;
  final int total;
  final int currentPage;
  final int lastPage;

  const MachinePartsList({
    this.parts = const [],
    this.industrial = false,
    this.canManage = false,
    this.total = 0,
    this.currentPage = 1,
    this.lastPage = 1,
  });

  bool get hasMore => currentPage < lastPage;
}

/// The first matches of a work order's machine's list; [total] counts every match.
class PartOptions {
  final List<MachinePart> parts;
  final bool industrial;
  final bool hasMachine;
  final int total;

  const PartOptions({this.parts = const [], this.industrial = false, this.hasMachine = false, this.total = 0});
}

class WorkOrderPartItem {
  final int id;
  final String description;
  final String? partNumber;
  final double? quantity;
  final String? unit;
  final int? status;
  final String? statusLabel;

  const WorkOrderPartItem({required this.id, required this.description, this.partNumber, this.quantity, this.unit, this.status, this.statusLabel});

  factory WorkOrderPartItem.fromJson(Map<String, dynamic> json) => WorkOrderPartItem(
        id: (json['id'] as num).toInt(),
        description: _text(json['description']) ?? '',
        partNumber: _text(json['part_number']),
        quantity: _number(json['quantity']),
        unit: _text(json['unit']),
        status: (json['status'] as num?)?.toInt(),
        statusLabel: _text(json['status_label']),
      );
}

class SparePartsApi {
  SparePartsApi(this._dio, {String? baseUrl}) : _base = '${baseUrl ?? AppConstants.baseUrl}${AppConstants.prefix}';

  final Dio _dio;
  final String _base;

  List<Map<String, dynamic>> _rows(dynamic body) => [
        for (final row in ((body is Map ? body['data'] : null) as List? ?? const []))
          if (row is Map) Map<String, dynamic>.from(row),
      ];

  Map<String, dynamic> _meta(dynamic body) =>
      body is Map && body['meta'] is Map ? Map<String, dynamic>.from(body['meta'] as Map) : const {};

  Map<String, dynamic> _pagination(dynamic body) =>
      body is Map && body['pagination'] is Map ? Map<String, dynamic>.from(body['pagination'] as Map) : const {};

  Map<String, dynamic> _query(String? search, int page, int perPage) => {
        'page': page,
        'per_page': perPage,
        if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
      };

  /// One page of the machine's list. A machine can carry thousands of parts, so the server pages
  /// and searches (part number, description, maker, assembly, group, position).
  Future<MachinePartsList> machineParts(int assetId, {String lang = 'en', String? search, int page = 1, int perPage = 25}) async {
    final response = await _dio.get('$_base/assets/$assetId/spare-parts', queryParameters: _query(search, page, perPage));
    final meta = _meta(response.data);
    final pages = _pagination(response.data);
    final parts = [for (final row in _rows(response.data)) MachinePart.fromJson(row, lang: lang)];
    return MachinePartsList(
      parts: parts,
      industrial: meta['industrial'] == true,
      canManage: meta['can_manage'] == true,
      total: (pages['total'] as num?)?.toInt() ?? parts.length,
      currentPage: (pages['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (pages['last_page'] as num?)?.toInt() ?? 1,
    );
  }

  /// The form under the machine. Null values are sent as null, which the server keeps as unknown.
  Future<void> addMachinePart(int assetId, Map<String, dynamic> data) async {
    await _dio.post('$_base/assets/$assetId/spare-parts', data: data);
  }

  Future<PartOptions> partOptions(int workOrderId, {String lang = 'en', String? search, int perPage = 25}) async {
    final response = await _dio.get('$_base/work-orders/$workOrderId/part-options', queryParameters: _query(search, 1, perPage));
    final meta = _meta(response.data);
    final parts = [for (final row in _rows(response.data)) MachinePart.fromJson(row, lang: lang)];
    return PartOptions(
      parts: parts,
      industrial: meta['industrial'] == true,
      hasMachine: meta['has_machine'] == true,
      total: (_pagination(response.data)['total'] as num?)?.toInt() ?? parts.length,
    );
  }

  Future<List<WorkOrderPartItem>> workOrderParts(int workOrderId) async {
    final response = await _dio.get('$_base/work-orders/$workOrderId/parts');
    return [for (final row in _rows(response.data)) WorkOrderPartItem.fromJson(row)];
  }

  /// An Industrial work order takes a part from its machine's list only ([placeId]).
  Future<void> addWorkOrderPart(int workOrderId, {required int placeId, required double quantity, String? unit, bool used = false}) async {
    await _dio.post('$_base/work-orders/$workOrderId/parts', data: {
      'asset_spare_part_id': placeId,
      'quantity': quantity,
      if (unit != null) 'unit': unit,
      'used': used,
    });
  }
}

/// The server's message on a refused call, if it sent one.
String? serverMessage(Object error) {
  if (error is DioException) {
    final body = error.response?.data;
    if (body is Map) {
      final errors = body['errors'];
      if (errors is Map && errors.isNotEmpty) {
        final first = errors.values.first;
        if (first is List && first.isNotEmpty) return first.first.toString();
      }
      if (body['message'] != null) return body['message'].toString();
    }
  }
  return null;
}
