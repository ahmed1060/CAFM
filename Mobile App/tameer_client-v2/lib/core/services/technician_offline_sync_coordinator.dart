import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/network/network_info.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';

/// Listens for connectivity and flushes the technician offline mutation queue.
@singleton
class TechnicianOfflineSyncCoordinator {
  TechnicianOfflineSyncCoordinator(
    this._technicianRepo,
    this._connectivity,
    this._networkInfo,
  );

  final TechnicianWorkOrdersRepository _technicianRepo;
  final Connectivity _connectivity;
  final NetworkInfo _networkInfo;

  StreamSubscription<ConnectivityResult>? _subscription;

  void initialize() {
    _subscription?.cancel();
    _subscription = _connectivity.onConnectivityChanged.listen((_) {
      _kick();
    });
    _kick();
  }

  void _kick() {
    Future.microtask(() async {
      if (!(await _networkInfo.isConnected)) return;
      await _technicianRepo.syncPendingOfflineChanges();
    });
  }

  void dispose() {
    _subscription?.cancel();
    _subscription = null;
  }
}
