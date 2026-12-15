import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:hive/hive.dart';
import 'package:tameer_client/core/network/network_info.dart';
import 'package:tameer_client/core/services/firebase/app_notification.dart';
import 'package:tameer_client/core/utils/response_extension.dart' as app;
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/entities/general_response.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_constants.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_store.dart';
import 'package:tameer_client/domain/respositories/auth_repo.dart';
import 'package:tameer_client/domain/respositories/location_repository.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

// P1-21: the offline queue, sign-out and push notifications on the mobile side.
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  late Directory hiveDir;
  late TechnicianOfflineStore store;

  setUp(() async {
    hiveDir = Directory.systemTemp.createTempSync('offline_queue_test');
    Hive.init(hiveDir.path);
    await Hive.openBox<String>(TechnicianOfflineConstants.hiveBoxName);
    store = TechnicianOfflineStore();
  });

  tearDown(() async {
    await Hive.close();
    hiveDir.deleteSync(recursive: true);
  });

  Map<String, dynamic> op(String id, int? userId, {int taskId = 1}) => {
        'id': id,
        'type': TechnicianPendingMutationTypes.markChecklist,
        'payload': {'taskId': taskId, 'orderId': 9},
        if (userId != null) 'userId': userId,
      };

  group('replay errors (MOB-06)', () {
    test('network trouble and server faults are tried again later', () {
      expect(classifyReplayError(app.CantReachServerException()).result, ReplayResult.retryLater);
      expect(classifyReplayError(app.ConnectionTimeOut()).result, ReplayResult.retryLater);
      expect(classifyReplayError(app.InternalServerErrorException()).result, ReplayResult.retryLater);
      expect(classifyReplayError(app.HttpException(503, null, null)).result, ReplayResult.retryLater);
    });

    test('a refusal by the server is permanent and keeps its reason', () {
      final outcome = classifyReplayError(app.ValidationException('The order is already closed.'));
      expect(outcome.result, ReplayResult.refused);
      expect(outcome.reason, 'The order is already closed.');
      expect(classifyReplayError(app.HttpException(405, {'message': 'Method not allowed.'}, null)).reason,
          'Method not allowed.');
      expect(classifyReplayError(StateError('Missing photo file for sync: x.jpg')).result, ReplayResult.refused);
    });

    test('a 401 means the session ended', () {
      expect(classifyReplayError(app.UnauthorizedException()).result, ReplayResult.signedOut);
    });
  });

  group('offline store (MOB-06)', () {
    test('removing one change by id keeps the others', () async {
      await store.enqueueOperation(op('a', 1));
      await store.enqueueOperation(op('b', 1));

      await store.removePendingOperation('a');

      expect(store.readPendingOperations().map((o) => o['id']), ['b']);
    });

    test('a refused change moves to the failed list with its reason', () async {
      await store.enqueueOperation(op('a', 1));

      await store.markOperationFailed(op('a', 1), 'Refused.');

      expect(store.readPendingOperations(), isEmpty);
      expect(store.readFailedOperations().single['failedReason'], 'Refused.');
      await store.dismissFailedOperations();
      expect(store.readFailedOperations(), isEmpty);
    });

    test('clearing the cache on sign-out keeps queued and failed changes', () async {
      await store.enqueueOperation(op('a', 1));
      await store.markOperationFailed(op('x', 1), 'Refused.');
      await Hive.box<String>(TechnicianOfflineConstants.hiveBoxName).put('detail_9', '{}');

      await store.clearCachedData();

      final box = Hive.box<String>(TechnicianOfflineConstants.hiveBoxName);
      expect(box.containsKey('detail_9'), isFalse);
      expect(store.readPendingOperations().map((o) => o['id']), ['a']);
      expect(store.readFailedOperations(), hasLength(1));
    });
  });

  test('a sync sends only this user\'s changes, keeps new ones and sets refusals aside (MOB-06)',
      () async {
    final remote = _Remote(store);
    await store.enqueueOperation(op('ok', 1, taskId: 1));
    await store.enqueueOperation(op('other-user', 2, taskId: 1));
    await store.enqueueOperation(op('refused', 1, taskId: 2));
    await store.enqueueOperation(op('offline', 1, taskId: 3));
    await store.enqueueOperation(op('legacy', null, taskId: 1));
    final repository = TechnicianWorkOrdersRepositoryImpl(
      remote,
      store,
      _Online(),
      currentUserId: () => 1,
    );

    final synced = await repository.syncPendingOfflineChanges();

    expect(synced, 2);
    final pending = store.readPendingOperations().map((o) => o['id']).toList();
    expect(pending, containsAll(['other-user', 'offline', 'queued-during-sync']));
    expect(pending, isNot(contains('ok')));
    expect(pending, isNot(contains('refused')));
    expect(store.readFailedOperations().single['id'], 'refused');
    expect(store.readFailedOperations().single['failedReason'], 'Task already done.');
  });

  test('notifications keep their title (MOB-09)', () {
    final content = AppNotifications().getNotificationContent({
      'title': 'Work order assigned',
      'body': 'WO-12 was assigned to you.',
    });

    expect(content?.title, 'Work order assigned');
    expect(content?.body, 'WO-12 was assigned to you.');
  });

  test('sign-out works without the server and clears the device (MOB-07)', () async {
    final auth = _SignOutRepository();
    final bloc = AuthBloc(auth, _NoLocation());

    bloc.add(const LogoutEvent());
    await bloc.stream.firstWhere((state) => state is LogoutLoadedState);
    await bloc.close();

    expect(auth.removedDeviceToken, isTrue);
    expect(auth.cleared, isTrue);
    expect(bloc.user, isNull);
  });
}

class _Online implements NetworkInfo {
  @override
  Future<bool> get isConnected async => true;
}

/// Task 1 goes through (and queues another change meanwhile), task 2 is refused, task 3 has
/// no network.
class _Remote implements RequestRepository {
  _Remote(this.store);

  final TechnicianOfflineStore store;
  bool queuedDuringSync = false;

  @override
  Future<GeneralResponse> markCheckList(int id, int orderId) async {
    if (id == 2) throw app.ValidationException('Task already done.');
    if (id == 3) throw app.CantReachServerException();
    if (!queuedDuringSync) {
      queuedDuringSync = true;
      await store.enqueueOperation({
        'id': 'queued-during-sync',
        'type': TechnicianPendingMutationTypes.markChecklist,
        'payload': {'taskId': 3, 'orderId': 9},
        'userId': 1,
      });
    }
    return GeneralResponse();
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _SignOutRepository implements AuthRepository {
  bool removedDeviceToken = false;
  bool cleared = false;

  @override
  Future<void> removeDeviceToken() async {
    removedDeviceToken = true;
  }

  @override
  Future<GeneralResponse> logoutUser() async => throw app.CantReachServerException();

  @override
  Future<void> clearCache() async {
    cleared = true;
  }

  @override
  User? getUser() => null;

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _NoLocation implements LocationRepository {
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}
