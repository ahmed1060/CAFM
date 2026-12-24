import 'dart:convert';
import 'dart:io' hide HttpException;
import 'dart:math';

import 'package:hive/hive.dart';
import 'package:injectable/injectable.dart' hide Order;
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/network/network_info.dart';
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/general_response.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_dto.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_response.dart';
import 'package:tameer_client/domain/entities/orders/incident_dto.dart';
import 'package:tameer_client/domain/entities/orders/meter_reading.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/orders/order_check_list.dart';
import 'package:tameer_client/domain/entities/orders/order_response.dart';
import 'package:tameer_client/domain/entities/orders/orders_response.dart';
import 'package:tameer_client/domain/entities/orders/scan_qrcode_response.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_constants.dart';
import 'package:tameer_client/domain/gateways/local/local_gateway.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_store.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';

abstract class TechnicianPendingMutationTypes {
  static const markChecklist = 'mark_checklist';
  static const completeCorrective = 'complete_corrective';
  static const completePpm = 'complete_ppm';
  static const holdCorrective = 'hold_corrective';
  static const holdPpm = 'hold_ppm';
  static const extendPpmHold = 'extend_ppm_hold';
  static const progressCorrective = 'progress_corrective';
  static const progressPpm = 'progress_ppm';
  static const createIncident = 'create_incident';
  static const scanQr = 'scan_qr';
}

abstract class TechnicianWorkOrdersRepository {
  Future<int> syncPendingOfflineChanges();

  Future<OrdersResponse> getTechnicianOrders(int? workOrderType);

  Future<TechnicianStats> getTechnicianStats();

  Future<TechnicianPerformance> getTechnicianPerformance();

  Future<GeneralResponse> createIncident(IncidentDto dto);

  Future<ScanQrcodeResponse> scanQrcode(String assetId);

  Future<OrderResponse> getCorrectiveOrderDetails(int id);

  Future<OrderResponse> getPpmOrderDetails(int id);

  Future<GeneralResponse> markCheckList(int taskId, int orderId);

  Order? readCachedOrderDetail(int orderId);

  Future<CompleteOrderResponse> completeCorrectiveOrder(
    int id,
    CompleteOrderDto dto,
  );

  /// [reading] is the machine's counter, on a PPM of a running-hours plan (V7 S4). It is sent
  /// before the finish, so a refused reading leaves the PPM open.
  Future<CompleteOrderResponse> completePpmOrder(
    int id,
    CompleteOrderDto dto, {
    MeterReadingDto? reading,
  });

  /// The machine's last counter reading; null offline or when it has none.
  Future<double?> lastMachineHours(int assetId);

  /// [reasonCode] and [expectedUntil] follow the PPM hold rules (CC-23); older calls leave them out.
  Future<CompleteOrderResponse> holdPpmOrder(
    int id,
    String reason,
    String remark, {
    String? reasonCode,
    DateTime? expectedUntil,
  });

  Future<CompleteOrderResponse> extendPpmHold(
    int id,
    DateTime expectedUntil,
    String note,
  );

  Future<CompleteOrderResponse> holdCorrectiveOrder(
    int id,
    String reason,
    String remark,
  );

  Future<CompleteOrderResponse> progressCorrectiveOrder(int id);

  Future<CompleteOrderResponse> progressPpmOrder(int id);
}

@Singleton(as: TechnicianWorkOrdersRepository)
class TechnicianWorkOrdersRepositoryImpl implements TechnicianWorkOrdersRepository {
  TechnicianWorkOrdersRepositoryImpl(
    this._remote,
    this._offlineStore,
    this._networkInfo, {
    int? Function()? currentUserId,
  }) : _currentUserId =
            currentUserId ?? (() => getIt<LocalGateway>().getUser()?.id);

  final RequestRepository _remote;
  final TechnicianOfflineStore _offlineStore;
  final NetworkInfo _networkInfo;
  // Queued changes belong to the user who made them (P1-21, MOB-06).
  final int? Function() _currentUserId;
  final Random _rand = Random();
  Future<int>? _flushInFlight;

  Future<bool> _online() async => _networkInfo.isConnected;

  OrdersResponse _offlineOrdersSnapshot(int? workOrderType) {
    final cached = _offlineStore.readOrdersSnapshot(workOrderType);
    if (cached != null) return cached;

    if (workOrderType != null) {
      final all = _offlineStore.readOrdersSnapshot(null);
      if (all != null) {
        final filtered = (all.requests ?? [])
            .where((o) => o.workOrderType == workOrderType)
            .toList();
        return OrdersResponse(requests: filtered, message: all.message);
      }
    }

    return OrdersResponse(requests: const []);
  }

  String _opId() =>
      '${DateTime.now().microsecondsSinceEpoch}_${_rand.nextInt(1 << 24)}';

  Order _cloneOrder(Order o, {List<MaintenanceTasks>? tasks, int? status}) {
    return Order(
      id: o.id,
      woNumber: o.woNumber,
      workOrderType: o.workOrderType,
      status: status ?? o.status,
      priority: o.priority,
      description: o.description,
      subLocation: o.subLocation,
      site: o.site,
      createdAt: o.createdAt,
      asset: o.asset,
      checklists: o.checklists,
      tasks: tasks ?? o.tasks,
      department: o.department,
      ppmPlan: o.ppmPlan,
    );
  }

  /// A list row carries no checklist, tasks or department. Cached over the order's details it
  /// used to wipe them, and the checklist was gone offline; what the row lacks is kept.
  Order _withKnownDetails(Order row) {
    final known = row.id == null ? null : _offlineStore.readOrderDetail(row.id!);
    if (known == null) return row;
    return Order(
      id: row.id,
      woNumber: row.woNumber,
      workOrderType: row.workOrderType,
      status: row.status,
      priority: row.priority,
      description: row.description,
      subLocation: row.subLocation ?? known.subLocation,
      site: row.site,
      createdAt: row.createdAt,
      asset: row.asset,
      checklists: row.checklists ?? known.checklists,
      tasks: row.tasks ?? known.tasks,
      department: row.department ?? known.department,
      ppmPlan: row.ppmPlan ?? known.ppmPlan,
    );
  }

  Order _patchTaskCompleted(Order order, int taskId) {
    final tasks = order.tasks;
    if (tasks == null) return order;

    final newTasks = tasks
        .map(
          (t) => t.id == taskId
              ? MaintenanceTasks(
                  id: t.id,
                  checklistId: t.checklistId,
                  name: t.name,
                  description: t.description,
                  required: t.required,
                  completed: 1,
                  order: t.order,
                )
              : t,
        )
        .toList();

    return _cloneOrder(order, tasks: newTasks);
  }

  Order? _baselineOrder(int orderId) {
    return _offlineStore.readOrderDetail(orderId) ??
        _offlineStore.findOrderInCachedSnapshots(orderId);
  }

  Future<void> _persistOrderEverywhere(Order order) async {
    final id = order.id;
    if (id == null) return;
    await _offlineStore.cacheOrderDetail(order);
    await _upsertOrdersListSnapshots(order);
  }

  Box<String> get _hiveBox =>
      Hive.box<String>(TechnicianOfflineConstants.hiveBoxName);

  Future<void> _upsertOrdersListSnapshots(Order order) async {
    final id = order.id;
    if (id == null) return;

    for (final keyDyn in _hiveBox.keys) {
      final key = keyDyn.toString();
      if (!key.startsWith('orders_')) continue;
      final raw = _hiveBox.get(key);
      if (raw == null || raw.isEmpty) continue;

      OrdersResponse decoded;
      try {
        decoded = OrdersResponse.fromJson(
          jsonDecode(raw) as Map<String, dynamic>,
        );
      } catch (_) {
        continue;
      }

      final list = decoded.requests ?? [];
      var touched = false;
      final updated = list.map((o) {
        if (o.id == order.id) {
          touched = true;
          return order;
        }
        return o;
      }).toList();

      if (!touched) continue;

      final next =
          OrdersResponse(requests: updated, message: decoded.message);
      await _hiveBox.put(key, jsonEncode(next.toJson()));
    }
  }

  bool _isRemoteImagePath(String p) =>
      p.startsWith('http://') || p.startsWith('https://');

  Future<List<String>> _materializePhotoUrls(List<String> paths) async {
    final out = <String>[];
    for (final p in paths) {
      if (_isRemoteImagePath(p)) {
        out.add(p);
      } else {
        final file = File(p);
        if (!await file.exists()) {
          throw StateError('Missing photo file for sync: $p');
        }
        final upload = await _remote.uploadFile(file);
        final url = upload.path;
        if (url == null || url.isEmpty) {
          throw StateError('Upload failed for $p');
        }
        out.add(url);
      }
    }
    return out;
  }

  @override
  Future<int> syncPendingOfflineChanges() async {
    final existing = _flushInFlight;
    if (existing != null) return existing;

    final job = _runFlushInternal();
    _flushInFlight = job;
    try {
      return await job;
    } finally {
      if (identical(_flushInFlight, job)) _flushInFlight = null;
    }
  }

  Future<int> _runFlushInternal() async {
    if (!(await _online())) return 0;

    final userId = _currentUserId();
    if (userId == null) return 0;

    // Only this user's changes (older ones, queued before changes carried a user, count as
    // theirs). Each one is removed by id once it went through, so changes queued meanwhile
    // stay (P1-21, MOB-06).
    final mine = _offlineStore
        .readPendingOperations()
        .where((op) => op['userId'] == null || op['userId'] == userId)
        .toList();
    if (mine.isEmpty) return 0;

    var synced = 0;
    for (final op in mine) {
      final outcome = await _replayOneMutation(op);
      final id = op['id'];
      switch (outcome.result) {
        case ReplayResult.synced:
          synced++;
          if (id is String) await _offlineStore.removePendingOperation(id);
          break;
        case ReplayResult.refused:
          await _offlineStore.markOperationFailed(op, outcome.reason ?? '');
          break;
        case ReplayResult.retryLater:
          break;
        case ReplayResult.signedOut:
          // The session ended: keep everything for when this user signs in again.
          return synced;
      }
    }
    return synced;
  }

  Future<ReplayOutcome> _replayOneMutation(Map<String, dynamic> op) async {
    final type = op['type'] as String?;

    Map<String, dynamic>? payload;
    final rawPayload = op['payload'];
    if (rawPayload is Map) {
      payload = Map<String, dynamic>.from(rawPayload);
    }

    try {
      switch (type) {
        case TechnicianPendingMutationTypes.markChecklist:
          await _remote.markCheckList(
            payload!['taskId'] as int,
            payload['orderId'] as int,
          );
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.completeCorrective:
          final urls =
              await _materializePhotoUrls(
                List<String>.from(payload!['photos'] as List? ?? []),
              );
          final dto = CompleteOrderDto(
            notes: payload['notes'] as String?,
            photos: urls,
          );
          await _remote.completeCorrectiveOrder(
            payload['orderId'] as int,
            dto,
          );
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.completePpm:
          final urls =
              await _materializePhotoUrls(
                List<String>.from(payload!['photos'] as List? ?? []),
              );
          final dto = CompleteOrderDto(
            notes: payload['notes'] as String?,
            photos: urls,
          );
          await _replayCounterReading(op, payload);
          await _remote.completePpmOrder(payload['orderId'] as int, dto);
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.holdCorrective:
          await _remote.holdCorrectiveOrder(
            payload!['orderId'] as int,
            payload['reason'] as String,
            payload['remark'] as String,
          );
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.holdPpm:
          await _remote.holdPpmOrder(
            payload!['orderId'] as int,
            payload['reason'] as String,
            payload['remark'] as String,
            // Holds queued by an older build have neither field.
            reasonCode: payload['reasonCode'] as String?,
            expectedUntil: payload['expectedUntil'] == null
                ? null
                : DateTime.tryParse(payload['expectedUntil'] as String),
          );
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.extendPpmHold:
          await _remote.extendPpmHold(
            payload!['orderId'] as int,
            DateTime.parse(payload['expectedUntil'] as String),
            payload['note'] as String,
          );
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.progressCorrective:
          await _remote.progressCorrectiveOrder(payload!['orderId'] as int);
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.progressPpm:
          await _remote.progressPpmOrder(payload!['orderId'] as int);
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.createIncident:
          await _remote.createIncident(
            IncidentDto.fromJson(
              Map<String, dynamic>.from(payload ?? {}),
            ),
          );
          return const ReplayOutcome.synced();
        case TechnicianPendingMutationTypes.scanQr:
          await _remote.scanQrcode(payload!['assetId'] as String);
          return const ReplayOutcome.synced();
        default:
          return const ReplayOutcome.synced();
      }
    } catch (error) {
      return classifyReplayError(error);
    }
  }

  /// Sends the counter reading queued with a PPM finish, once: when the finish itself has to be
  /// tried again later, the reading is not sent a second time. Finishes queued by an older build
  /// carry no reading.
  Future<void> _replayCounterReading(Map<String, dynamic> op, Map<String, dynamic> payload) async {
    final assetId = payload['assetId'];
    final reading = payload['reading'];
    if (assetId is! int || reading is! num || payload['readingSent'] == true) return;
    await _remote.recordMeterReading(
      payload['orderId'] as int,
      MeterReadingDto(
        assetId: assetId,
        reading: reading.toDouble(),
        readAt: DateTime.tryParse(payload['readAt'] as String? ?? ''),
      ),
    );
    payload['readingSent'] = true;
    op['payload'] = payload;
    await _offlineStore.updatePendingOperation(op);
  }

  Future<void> _enqueue(String type, Map<String, dynamic> payload) async {
    await _offlineStore.enqueueOperation({
      'id': _opId(),
      'type': type,
      'payload': payload,
      'userId': _currentUserId(),
      'queuedAtMs': DateTime.now().millisecondsSinceEpoch,
    });
  }

  @override
  Future<OrdersResponse> getTechnicianOrders(int? workOrderType) async {
    if (await _online()) {
      try {
        final res = await _remote.getTechnicianOrders(workOrderType);
        await _offlineStore.cacheOrdersSnapshot(workOrderType, res);

        final list = res.requests ?? [];
        for (final o in list) {
          if (o.id != null) await _offlineStore.cacheOrderDetail(_withKnownDetails(o));
        }
        return res;
      } catch (_) {
        final cached = _offlineStore.readOrdersSnapshot(workOrderType);
        if (cached != null) return cached;
        if (workOrderType != null) {
          final fromAll = _offlineOrdersSnapshot(workOrderType);
          if (fromAll.requests?.isNotEmpty == true) return fromAll;
        }
        rethrow;
      }
    }

    return _offlineOrdersSnapshot(workOrderType);
  }

  @override
  Future<TechnicianStats> getTechnicianStats() async {
    if (await _online()) {
      final s = await _remote.getTechnicianStats();
      await _offlineStore.cacheStats(s);
      return s;
    }
    final c = _offlineStore.readStats();
    if (c != null) return c;
    throw Exception('No offline stats cached. Connect while online.');
  }

  @override
  Future<TechnicianPerformance> getTechnicianPerformance() async {
    if (await _online()) {
      final p = await _remote.getTechnicianPerformance();
      await _offlineStore.cachePerformance(p);
      return p;
    }
    final c = _offlineStore.readPerformance();
    if (c != null) return c;
    throw Exception(
      'No offline performance cached. Connect while online.',
    );
  }

  @override
  Future<OrderResponse> getCorrectiveOrderDetails(int id) async {
    if (await _online()) {
      final res = await _remote.getCorrectiveOrderDetails(id);
      final o = res.order;
      if (o != null) await _persistOrderEverywhere(o);
      return res;
    }
    final offline = _offlineStore.readOrderDetail(id);
    if (offline != null) {
      return OrderResponse(order: offline);
    }
    throw Exception('Order #$id not available offline.');
  }

  @override
  Future<OrderResponse> getPpmOrderDetails(int id) async {
    if (await _online()) {
      final res = await _remote.getPpmOrderDetails(id);
      final o = res.order;
      if (o != null) await _persistOrderEverywhere(o);
      return res;
    }
    final offline = _offlineStore.readOrderDetail(id);
    if (offline != null) {
      return OrderResponse(order: offline);
    }
    throw Exception('Order #$id not available offline.');
  }

  @override
  Order? readCachedOrderDetail(int orderId) => _baselineOrder(orderId);

  @override
  Future<GeneralResponse> markCheckList(int taskId, int orderId) async {
    if (await _online()) {
      final res = await _remote.markCheckList(taskId, orderId);
      final base = _baselineOrder(orderId);
      if (base != null) {
        await _persistOrderEverywhere(_patchTaskCompleted(base, taskId));
      }
      return res;
    }

    final base = _baselineOrder(orderId);
    if (base == null) {
      throw Exception('Cannot offline-toggle checklist until order is cached.');
    }
    await _enqueue(
      TechnicianPendingMutationTypes.markChecklist,
      {'taskId': taskId, 'orderId': orderId},
    );
    await _persistOrderEverywhere(_patchTaskCompleted(base, taskId));

    final g = GeneralResponse();
    g.success = true;
    g.message = 'Queued — will sync when online.';
    return g;
  }

  @override
  Future<CompleteOrderResponse> completeCorrectiveOrder(
    int id,
    CompleteOrderDto dto,
  ) async {
    if (await _online()) {
      return _remote.completeCorrectiveOrder(id, dto);
    }
    await _enqueue(
      TechnicianPendingMutationTypes.completeCorrective,
      {
        'orderId': id,
        'notes': dto.notes,
        'photos': dto.photos ?? [],
      },
    );

    final base = _baselineOrder(id);
    if (base != null) {
      await _persistOrderEverywhere(
        _cloneOrder(
          base,
          status: WorkOrderStatusEnum.pendingReview.id,
        ),
      );
    }

    final resp = CompleteOrderResponse();
    resp.success = true;
    resp.message = 'Queued — will sync when online.';
    resp.order =
        base != null
            ? _cloneOrder(
              base,
              status: WorkOrderStatusEnum.pendingReview.id,
            )
            : base;
    return resp;
  }

  @override
  Future<double?> lastMachineHours(int assetId) async {
    if (!await _online()) return null;
    try {
      return await _remote.getMachineHours(assetId);
    } catch (_) {
      // Only a hint under the field; the server checks the reading itself.
      return null;
    }
  }

  @override
  Future<CompleteOrderResponse> completePpmOrder(
    int id,
    CompleteOrderDto dto, {
    MeterReadingDto? reading,
  }) async {
    if (await _online()) {
      // Sending the same reading again after a failed finish is allowed by the server.
      if (reading != null) await _remote.recordMeterReading(id, reading);
      return _remote.completePpmOrder(id, dto);
    }
    await _enqueue(
      TechnicianPendingMutationTypes.completePpm,
      {
        'orderId': id,
        'notes': dto.notes,
        'photos': dto.photos ?? [],
        if (reading != null) ...{
          'assetId': reading.assetId,
          'reading': reading.reading,
          'readAt': (reading.readAt ?? DateTime.now()).toUtc().toIso8601String(),
        },
      },
    );

    final base = _baselineOrder(id);
    if (base != null) {
      await _persistOrderEverywhere(
        _cloneOrder(
          base,
          status: WorkOrderStatusEnum.pendingReview.id,
        ),
      );
    }

    final resp = CompleteOrderResponse();
    resp.success = true;
    resp.message = 'Queued — will sync when online.';
    resp.order =
        base != null
            ? _cloneOrder(
              base,
              status: WorkOrderStatusEnum.pendingReview.id,
            )
            : base;
    return resp;
  }

  @override
  Future<CompleteOrderResponse> holdCorrectiveOrder(
    int id,
    String reason,
    String remark,
  ) async {
    if (await _online()) {
      return _remote.holdCorrectiveOrder(id, reason, remark);
    }
    await _enqueue(
      TechnicianPendingMutationTypes.holdCorrective,
      {'orderId': id, 'reason': reason, 'remark': remark},
    );
    final base = _baselineOrder(id);
    if (base != null) {
      await _persistOrderEverywhere(
        _cloneOrder(base, status: WorkOrderStatusEnum.onHold.id),
      );
    }
    final r = CompleteOrderResponse();
    r.success = true;
    return r;
  }

  @override
  Future<CompleteOrderResponse> holdPpmOrder(
    int id,
    String reason,
    String remark, {
    String? reasonCode,
    DateTime? expectedUntil,
  }) async {
    if (await _online()) {
      return _remote.holdPpmOrder(
        id,
        reason,
        remark,
        reasonCode: reasonCode,
        expectedUntil: expectedUntil,
      );
    }
    await _enqueue(
      TechnicianPendingMutationTypes.holdPpm,
      {
        'orderId': id,
        'reason': reason,
        'remark': remark,
        if (reasonCode != null) 'reasonCode': reasonCode,
        if (expectedUntil != null) 'expectedUntil': expectedUntil.toUtc().toIso8601String(),
      },
    );
    final base = _baselineOrder(id);
    if (base != null) {
      await _persistOrderEverywhere(
        _cloneOrder(base, status: WorkOrderStatusEnum.onHold.id),
      );
    }
    final r = CompleteOrderResponse();
    r.success = true;
    return r;
  }

  @override
  Future<CompleteOrderResponse> extendPpmHold(
    int id,
    DateTime expectedUntil,
    String note,
  ) async {
    if (await _online()) {
      return _remote.extendPpmHold(id, expectedUntil, note);
    }
    await _enqueue(
      TechnicianPendingMutationTypes.extendPpmHold,
      {
        'orderId': id,
        'expectedUntil': expectedUntil.toUtc().toIso8601String(),
        'note': note,
      },
    );
    final r = CompleteOrderResponse();
    r.success = true;
    return r;
  }

  @override
  Future<CompleteOrderResponse> progressCorrectiveOrder(int id) async {
    if (await _online()) {
      return _remote.progressCorrectiveOrder(id);
    }
    await _enqueue(
      TechnicianPendingMutationTypes.progressCorrective,
      {'orderId': id},
    );
    final base = _baselineOrder(id);
    if (base != null) {
      await _persistOrderEverywhere(
        _cloneOrder(base, status: WorkOrderStatusEnum.inProgress.id),
      );
    }
    final r = CompleteOrderResponse();
    r.success = true;
    return r;
  }

  @override
  Future<CompleteOrderResponse> progressPpmOrder(int id) async {
    if (await _online()) {
      return _remote.progressPpmOrder(id);
    }
    await _enqueue(
      TechnicianPendingMutationTypes.progressPpm,
      {'orderId': id},
    );
    final base = _baselineOrder(id);
    if (base != null) {
      await _persistOrderEverywhere(
        _cloneOrder(base, status: WorkOrderStatusEnum.inProgress.id),
      );
    }
    final r = CompleteOrderResponse();
    r.success = true;
    return r;
  }

  @override
  Future<GeneralResponse> createIncident(IncidentDto dto) async {
    if (await _online()) {
      return _remote.createIncident(dto);
    }
    await _enqueue(
      TechnicianPendingMutationTypes.createIncident,
      dto.toJson(),
    );

    final g = GeneralResponse();
    g.success = true;
    g.message = 'Queued — will sync when online.';
    return g;
  }

  @override
  Future<ScanQrcodeResponse> scanQrcode(String assetId) async {
    if (await _online()) {
      return _remote.scanQrcode(assetId);
    }
    await _enqueue(
      TechnicianPendingMutationTypes.scanQr,
      {'assetId': assetId},
    );

    return ScanQrcodeResponse(
      success: true,
      message: 'Queued for sync — limited details offline.',
      hasOpenWorkOrder: false,
      order: null,
      maintenanceSchedule: null,
      assetInfo: AssetInfo(
        assetId: assetId,
      ),
    );
  }
}

/// What happened when one queued offline change was sent (P1-21, MOB-06).
enum ReplayResult { synced, retryLater, refused, signedOut }

class ReplayOutcome {
  final ReplayResult result;

  /// For [ReplayResult.refused]: the server's message, or what was wrong locally.
  final String? reason;

  const ReplayOutcome(this.result, [this.reason]);

  const ReplayOutcome.synced() : this(ReplayResult.synced);
}

/// Sorts a replay error: no network, a timeout or a server fault is tried again later; a
/// refusal by the server (validation, forbidden, not found, conflict, a bad request) or a
/// missing photo file never succeeds, so it moves to the failed list shown to the technician
/// instead of being retried forever; a 401 means the session ended.
ReplayOutcome classifyReplayError(Object error) {
  if (error is UnauthorizedException || error is MobileAccessDeniedException) {
    return const ReplayOutcome(ReplayResult.signedOut);
  }
  if (error is CantReachServerException ||
      error is ConnectionTimeOut ||
      error is InternalServerErrorException ||
      error is LimitException) {
    return const ReplayOutcome(ReplayResult.retryLater);
  }
  if (error is HttpException) {
    final status = error.statusCode ?? 0;
    if (status >= 500 || status == 0 || status == 408) {
      return const ReplayOutcome(ReplayResult.retryLater);
    }
    return ReplayOutcome(ReplayResult.refused, serverMessage(error.body) ?? 'HTTP $status');
  }
  if (error is ServerMessageException) {
    return ReplayOutcome(ReplayResult.refused, error.message ?? error.runtimeType.toString());
  }
  if (error is ForbiddenException ||
      error is NotFoundedException ||
      error is ConflictException ||
      error is RecordExpiredException) {
    return ReplayOutcome(ReplayResult.refused, error.runtimeType.toString());
  }
  if (error is StateError) {
    return ReplayOutcome(ReplayResult.refused, error.message);
  }
  return const ReplayOutcome(ReplayResult.retryLater);
}
