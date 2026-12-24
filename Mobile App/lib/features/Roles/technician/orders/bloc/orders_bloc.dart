import 'dart:async';

import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:injectable/injectable.dart' hide Order;
import 'package:tameer_client/domain/entities/orders/complete_order_dto.dart';
import 'package:tameer_client/domain/entities/orders/meter_reading.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/orders/incident_dto.dart';
import 'package:tameer_client/domain/entities/orders/scan_qrcode_response.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
part 'orders_event.dart';

part 'orders_state.dart';

@injectable
class OrdersBloc extends Bloc<OrdersEvent, OrdersState> {
  final TechnicianWorkOrdersRepository repository;

  OrdersBloc(this.repository) : super(OrdersInitial()) {
    on<GetOrdersEvent>(_getOrders, transformer: _serializeReads);
    on<GetTechnicianStatsEvent>(_getOrdersStats, transformer: _serializeReads);
    on<GetPerformanceEvent>(_getPerformance, transformer: _serializeReads);
    on<CreateIncidentEvent>(_createIncident);
    on<ScanQrCodeEvent>(_scanQrCode);
    on<GetPpmOrderEvent>(_getPpmOrder);
    on<GetCorrectiveOrderEvent>(_getCorrectiveOrder);
    on<MarkCheckListEvent>(_markCheckList);
    on<CompleteCorrectiveOrderEvent>(_completeCorrectiveOrder);
    on<CompletePpmOrderEvent>(_completePpmOrder);
    on<HoldOrderEvent>(_holdOrder);
    on<ExtendPpmHoldEvent>(_extendPpmHold);
    on<ProgressOrderEvent>(_progressOrder);
  }

  Future<void> refreshOrders(int? workOrderType) => _refresh(
    (completion) => GetOrdersEvent(id: workOrderType, completion: completion),
  );

  Future<void> refreshTechnicianStats() =>
      _refresh((completion) => GetTechnicianStatsEvent(completion: completion));

  Future<void> refreshPerformance() =>
      _refresh((completion) => GetPerformanceEvent(completion: completion));

  Future<void> _refresh(OrdersEvent Function(Completer<void>) event) {
    final completion = Completer<void>();
    add(event(completion));
    return completion.future;
  }

  static Stream<E> _serializeReads<E extends OrdersEvent>(
    Stream<E> events,
    EventMapper<E> mapper,
  ) => events.asyncExpand(mapper);

  FutureOr<void> _getOrders(
    GetOrdersEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      if (event.completion == null) emit(OrdersLoadingState());
      final results = await repository.getTechnicianOrders(event.id);
      final list = results.requests;
      if (list != null) {
        emit(OrdersListLoaded(list, workOrderType: event.id));
      } else {
        emit(OrdersErrorState(results.message ?? 'Something went wrong!'));
      }
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    } finally {
      event.completion?.complete();
    }
  }

  FutureOr<void> _getOrdersStats(
    GetTechnicianStatsEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      if (event.completion == null) emit(OrdersLoadingState());
      final results = await repository.getTechnicianStats();
      emit(TechnicianStatsLoaded(results));
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    } finally {
      event.completion?.complete();
    }
  }

  FutureOr<void> _getPerformance(
    GetPerformanceEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      if (event.completion == null) emit(OrdersLoadingState());
      final results = await repository.getTechnicianPerformance();
      emit(GetPerformanceLoaded(results));
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    } finally {
      event.completion?.complete();
    }
  }

  FutureOr<void> _createIncident(
    CreateIncidentEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      await repository.createIncident(event.dto);
      emit(const CreateIncidentLoaded());
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _scanQrCode(
    ScanQrCodeEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.scanQrcode(event.assetId);
      if (results.assetInfo != null || results.order != null) {
        emit(QrcodeScannedState(results));
      } else {
        emit(OrdersErrorState(results.message ?? 'Something went wrong'));
      }
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getCorrectiveOrder(
    GetCorrectiveOrderEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.getCorrectiveOrderDetails(event.id);
      if (results.order != null) {
        emit(OrderDetailsLoaded(results.order!));
      } else {
        emit(OrdersErrorState(results.message ?? 'Something went wrong'));
      }
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getPpmOrder(
    GetPpmOrderEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.getPpmOrderDetails(event.id);
      if (results.order != null) {
        emit(OrderDetailsLoaded(results.order!));
      } else {
        emit(OrdersErrorState(results.message ?? 'Something went wrong'));
      }
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _markCheckList(
    MarkCheckListEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      final response = await repository.markCheckList(event.id, event.orderId);
      if (response.success == false) {
        emit(OrdersErrorState(response.message ?? 'Something went wrong'));
        return;
      }

      final order = repository.readCachedOrderDetail(event.orderId);
      if (order != null) {
        emit(OrderDetailsLoaded(order));
      } else {
        emit(
          MarkCheckListLoadedState(
            event.id,
            event.orderId,
            event.canCompleteOrder,
          ),
        );
      }
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception('$e')));
    }
  }

  FutureOr<void> _completeCorrectiveOrder(
    CompleteCorrectiveOrderEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.completeCorrectiveOrder(
        event.id,
        event.dto,
      );
      if (results.order != null) {
        emit(OrderCreatedState(results.order!));
      } else {
        emit(OrdersErrorState(results.message ?? "Something went wrong"));
      }
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _completePpmOrder(
    CompletePpmOrderEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.completePpmOrder(
        event.id,
        event.dto,
        reading: event.reading,
      );
      if (results.order != null) {
        emit(OrderCreatedState(results.order!));
      } else {
        emit(OrdersErrorState(results.message ?? "Something went wrong"));
      }
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _holdOrder(
    HoldOrderEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      if (event.workType == 1) {
        await repository.holdPpmOrder(
          event.id,
          event.reason,
          event.remarks,
          reasonCode: event.reasonCode,
          expectedUntil: event.expectedUntil,
        );
      } else {
        await repository.holdCorrectiveOrder(
          event.id,
          event.reason,
          event.remarks,
        );
      }

      emit(const OrderHoldLoaded());
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _extendPpmHold(
    ExtendPpmHoldEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      await repository.extendPpmHold(event.id, event.expectedUntil, event.note);
      emit(const PpmHoldMoreTimeSent());
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _progressOrder(
    ProgressOrderEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      if (event.workType == 1) {
        await repository.progressPpmOrder(event.id);
      } else {
        await repository.progressCorrectiveOrder(event.id);
      }

      emit(const OrderProcessLoaded());
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }
}
