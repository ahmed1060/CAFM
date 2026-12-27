import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:hive_flutter/hive_flutter.dart';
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

  /// Whether a change made on this work order still waits to be sent.
  bool hasPendingFor(int orderId) => readPendingOperations().any((op) {
        final payload = op['payload'];
        return payload is Map && payload['orderId'] == orderId;
      });

  Future<void> enqueueOperation(Map<String, dynamic> operation) async {
    final ops = readPendingOperations();
    ops.add(operation);
    await overwritePendingOperations(ops);
  }

  /// Removes one queued change by its id, reading the queue fresh, so a change queued while a
  /// sync runs is never lost (P1-21, MOB-06: the sync used to overwrite the whole queue).
  Future<void> removePendingOperation(String id) async {
    final ops = readPendingOperations()..removeWhere((op) => op['id'] == id);
    await overwritePendingOperations(ops);
  }

  /// Rewrites one queued change in place, reading the queue fresh; does nothing if it is gone.
  Future<void> updatePendingOperation(Map<String, dynamic> operation) async {
    final ops = readPendingOperations();
    final index = ops.indexWhere((op) => op['id'] == operation['id']);
    if (operation['id'] == null || index < 0) return;
    ops[index] = operation;
    await overwritePendingOperations(ops);
  }

  /// Moves a queued change the server refused for good to the failed list, with the reason.
  Future<void> markOperationFailed(Map<String, dynamic> operation, String reason) async {
    final failed = readFailedOperations()
      ..add({
        ...operation,
        'failedReason': reason,
        'failedAtMs': DateTime.now().millisecondsSinceEpoch,
      });
    await _box.put(TechnicianOfflineConstants.failedOperationsKey, jsonEncode(failed));
    final id = operation['id'];
    if (id is String) await removePendingOperation(id);
  }

  List<Map<String, dynamic>> readFailedOperations() {
    final raw = _box.get(TechnicianOfflineConstants.failedOperationsKey);
    if (raw == null || raw.isEmpty) return [];
    try {
      final list = jsonDecode(raw) as List<dynamic>;
      return list.map((e) => Map<String, dynamic>.from(e as Map)).toList();
    } catch (_) {
      return [];
    }
  }

  /// Tells the home page when the failed list changes.
  ValueListenable<Box<String>> get failedOperationsListenable =>
      _box.listenable(keys: const [TechnicianOfflineConstants.failedOperationsKey]);

  Future<void> dismissFailedOperations() async {
    await _box.delete(TechnicianOfflineConstants.failedOperationsKey);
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

  /// Clears the cached work orders and stats but keeps the queued changes and the failed list
  /// (P1-21, MOB-06): signing out, or a session that ended, no longer throws away work done
  /// offline. Each queued change carries its user's id and only syncs for that user.
  Future<void> clearCachedData() async {
    if (!Hive.isBoxOpen(TechnicianOfflineConstants.hiveBoxName)) {
      return;
    }
    const keep = {
      TechnicianOfflineConstants.pendingOperationsKey,
      TechnicianOfflineConstants.failedOperationsKey,
    };
    final keys = _box.keys.where((key) => !keep.contains(key.toString())).toList();
    await _box.deleteAll(keys);
  }
}
