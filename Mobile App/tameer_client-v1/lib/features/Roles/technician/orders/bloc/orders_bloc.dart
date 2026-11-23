import 'dart:async';

import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:injectable/injectable.dart' hide Order;
import 'package:tameer_client/domain/entities/orders/complete_order_dto.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/orders/incident_dto.dart';
import 'package:tameer_client/domain/entities/orders/scan_qrcode_response.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';
import 'package:tameer_client/domain/gateways/remote/location_gateway.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/check_list_widget.dart';

part 'orders_event.dart';

part 'orders_state.dart';

@injectable
class OrdersBloc extends Bloc<OrdersEvent, OrdersState> {
  final RequestRepository repository;

  OrdersBloc(this.repository) : super(OrdersInitial()) {
    on<GetOrdersEvent>(_getOrders);
    on<GetTechnicianStatsEvent>(_getOrdersStats);
    on<GetPerformanceEvent>(_getPerformance);
    on<CreateIncidentEvent>(_createIncident);
    on<ScanQrCodeEvent>(_scanQrCode);
    on<GetPpmOrderEvent>(_getPpmOrder);
    on<GetCorrectiveOrderEvent>(_getCorrectiveOrder);
    on<MarkCheckListEvent>(_markCheckList);
    on<CompleteCorrectiveOrderEvent>(_completeCorrectiveOrder);
    on<CompletePpmOrderEvent>(_completePpmOrder);
    on<HoldOrderEvent>(_holdOrder);
    on<ProgressOrderEvent>(_progressOrder);
  }

  FutureOr<void> _getOrders(
    GetOrdersEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.getTechnicianOrders(event.id);
      if (results.requests != null) {
        emit(OrdersListLoaded(results.requests ?? []));
      } else {
        emit(OrdersErrorState(results.message ?? "Something went wrong!"));
      }
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getOrdersStats(
    GetTechnicianStatsEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.getTechnicianStats();
      emit(TechnicianStatsLoaded(results));
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getPerformance(
    GetPerformanceEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.getTechnicianPerformance();
      emit(GetPerformanceLoaded(results));
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
    }
  }

  FutureOr<void> _createIncident(
    CreateIncidentEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      final results = await repository.createIncident(event.dto);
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
      emit(OrdersLoadingState());
      final results = await repository.markCheckList(event.id, event.orderId);
      emit(
        MarkCheckListLoadedState(
          event.id,
          event.orderId,
          event.canCompleteOrder,
        ),
      );
    } on Exception catch (e) {
      emit(OrdersFailedWithException(e));
      return;
    } catch (e) {
      emit(OrdersFailedWithException(Exception()));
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
      final results = await repository.completePpmOrder(event.id, event.dto);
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
        final results = await repository.holdPpmOrder(
          event.id,
          event.reason,
          event.remarks,
        );
      } else {
        final results = await repository.holdCorrectiveOrder(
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

  FutureOr<void> _progressOrder(
    ProgressOrderEvent event,
    Emitter<OrdersState> emit,
  ) async {
    try {
      emit(OrdersLoadingState());
      if (event.workType == 1) {
        final results = await repository.progressPpmOrder(event.id);
      } else {
        final results = await repository.progressCorrectiveOrder(event.id);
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
