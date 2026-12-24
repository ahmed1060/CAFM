part of 'orders_bloc.dart';

abstract class OrdersState extends Equatable {
  const OrdersState();
}

class OrdersInitial extends OrdersState {
  @override
  List<Object> get props => [];
}

class MarkCheckListLoadedState extends OrdersState {
  final int id;
  final int orderId;
  final bool canCompleteOrder;

  const MarkCheckListLoadedState(this.id, this.orderId, this.canCompleteOrder);

  @override
  List<Object> get props => [id, orderId, canCompleteOrder];
}

class OrdersListLoaded extends OrdersState {
  final List<Order> list;
  final int? workOrderType;

  const OrdersListLoaded(this.list, {this.workOrderType});

  @override
  List<Object?> get props => [list, workOrderType];
}

class OrderHoldLoaded extends OrdersState {
  const OrderHoldLoaded();

  @override
  List<Object> get props => [];
}

class PpmHoldMoreTimeSent extends OrdersState {
  const PpmHoldMoreTimeSent();

  @override
  List<Object> get props => [];
}

class OrderProcessLoaded extends OrdersState {
  const OrderProcessLoaded();

  @override
  List<Object> get props => [];
}

class OrderDetailsLoaded extends OrdersState {
  final Order order;

  const OrderDetailsLoaded(this.order);

  @override
  List<Object> get props => [order];
}

class TechnicianStatsLoaded extends OrdersState {
  final TechnicianStats stats;

  const TechnicianStatsLoaded(this.stats);

  @override
  List<Object> get props => [stats];
}

class QrcodeScannedState extends OrdersState {
  final ScanQrcodeResponse result;

  const QrcodeScannedState(this.result);

  @override
  List<Object> get props => [result];
}

class OrderCreatedState extends OrdersState {
  final Order order;

  const OrderCreatedState(this.order);

  @override
  List<Object> get props => [order];
}

class GetPerformanceLoaded extends OrdersState {
  final TechnicianPerformance technicianPerformance;

  const GetPerformanceLoaded(this.technicianPerformance);

  @override
  List<Object> get props => [technicianPerformance];
}

class CreateIncidentLoaded extends OrdersState {
  const CreateIncidentLoaded();

  @override
  List<Object> get props => [];
}

class OrdersLoadingState extends OrdersState {
  @override
  List<Object> get props => [];
}

class OrdersErrorState extends OrdersState {
  final String error;

  const OrdersErrorState(this.error);

  @override
  List<Object?> get props => [error];
}

class OrdersFailedWithException extends OrdersState {
  final Exception exception;

  const OrdersFailedWithException(this.exception);

  @override
  List<Object> get props => [exception];
}
