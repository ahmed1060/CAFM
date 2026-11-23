import 'dart:convert';

import 'package:hive/hive.dart';
import 'package:injectable/injectable.dart' hide Order;
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/orders/orders_response.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';

import 'technician_offline_constants.dart';

/// Persists technician work-order snapshots and pending mutation queue only.
@lazySingleton
class TechnicianOfflineStore {
  Box<String> get _box =>
      Hive.box<String>(TechnicianOfflineConstants.hiveBoxName);

  Future<void> cacheOrdersSnapshot(
    int? workOrderType,
    OrdersResponse response,
  ) async {
    final key =
        TechnicianOfflineConstants.ordersCacheKey(workOrderType);
    await _box.put(key, jsonEncode(response.toJson()));
  }

  OrdersResponse? readOrdersSnapshot(int? workOrderType) {
    final key =
        TechnicianOfflineConstants.ordersCacheKey(workOrderType);
    final raw = _box.get(key);
    if (raw == null || raw.isEmpty) return null;
    try {
      return OrdersResponse.fromJson(
        jsonDecode(raw) as Map<String, dynamic>,
      );
    } catch (_) {
      return null;
    }
  }

  Future<void> cacheOrderDetail(Order order) async {
    final id = order.id;
    if (id == null) return;
    await _box.put(
      TechnicianOfflineConstants.detailKey(id),
      jsonEncode(order.toJson()),
    );
  }

  Order? readOrderDetail(int orderId) {
    final raw = _box.get(TechnicianOfflineConstants.detailKey(orderId));
    if (raw == null || raw.isEmpty) return null;
    try {
      return Order.fromJson(jsonDecode(raw) as Map<String, dynamic>);
    } catch (_) {
      return null;
    }
  }

  Future<void> cacheStats(TechnicianStats stats) async {
    await _box.put(
      TechnicianOfflineConstants.statsCacheKey,
      jsonEncode(stats.toJson()),
    );
  }

  TechnicianStats? readStats() {
    final raw = _box.get(TechnicianOfflineConstants.statsCacheKey);
    if (raw == null || raw.isEmpty) return null;
    try {
      return TechnicianStats.fromJson(
        jsonDecode(raw) as Map<String, dynamic>,
      );
    } catch (_) {
      return null;
    }
  }

  Future<void> cachePerformance(TechnicianPerformance perf) async {
    await _box.put(
      TechnicianOfflineConstants.perfCacheKey,
      jsonEncode(perf.toJson()),
    );
  }

  TechnicianPerformance? readPerformance() {
    final raw = _box.get(TechnicianOfflineConstants.perfCacheKey);
    if (raw == null || raw.isEmpty) return null;
    try {
      return TechnicianPerformance.fromJson(
        jsonDecode(raw) as Map<String, dynamic>,
      );
    } catch (_) {
      return null;
    }
  }

  Future<void> overwritePendingOperations(
    List<Map<String, dynamic>> ops,
  ) async {
    await _box.put(
      TechnicianOfflineConstants.pendingOperationsKey,
      jsonEncode(ops),
    );
  }

  List<Map<String, dynamic>> readPendingOperations() {
    final raw = _box.get(TechnicianOfflineConstants.pendingOperationsKey);
    if (raw == null || raw.isEmpty) return [];

    try {
      final list = jsonDecode(raw) as List<dynamic>;
      return list.map((e) => Map<String, dynamic>.from(e as Map)).toList();
    } catch (_) {
      return [];
    }
  }

  Future<void> enqueueOperation(Map<String, dynamic> operation) async {
    final ops = readPendingOperations();
    ops.add(operation);
    await overwritePendingOperations(ops);
  }

  /// Used when patching checklist without an explicit detail cache hit.
  Order? findOrderInCachedSnapshots(int orderId) {
    for (final keyDyn in _box.keys) {
      final key = keyDyn.toString();
      if (!key.startsWith('orders_')) continue;
      final raw = _box.get(key);
      if (raw == null || raw.isEmpty) continue;
      try {
        final resp = OrdersResponse.fromJson(
          jsonDecode(raw) as Map<String, dynamic>,
        );
        for (final o in resp.requests ?? []) {
          if (o.id == orderId) return o;
        }
      } catch (_) {}
    }
    return null;
  }

  Future<void> clearAll() async {
    if (!Hive.isBoxOpen(TechnicianOfflineConstants.hiveBoxName)) {
      return;
    }
    await _box.clear();
  }
}
