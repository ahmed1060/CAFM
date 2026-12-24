part of 'orders_bloc.dart';

abstract class OrdersEvent extends Equatable {
  const OrdersEvent();
}

class GetOrdersEvent extends OrdersEvent {
  final int? id;
  final Completer<void>? completion;

  const GetOrdersEvent({this.id, this.completion});

  @override
  List<Object?> get props => [id];
}

class CompletePpmOrderEvent extends OrdersEvent {
  final int id;
  final CompleteOrderDto dto;

  /// The machine's counter, on a running-hours PPM (V7 S4).
  final MeterReadingDto? reading;

  const CompletePpmOrderEvent(this.id, this.dto, {this.reading});

  @override
  List<Object?> get props => [id, dto, reading];
}

class CompleteCorrectiveOrderEvent extends OrdersEvent {
  final int id;
  final CompleteOrderDto dto;

  const CompleteCorrectiveOrderEvent(this.id, this.dto);

  @override
  List<Object?> get props => [id, dto];
}

class HoldOrderEvent extends OrdersEvent {
  final int id;
  final int workType;
  final String reason;
  final String remarks;

  /// PPM hold rules (CC-23): a reason from the list and the expected end.
  final String? reasonCode;
  final DateTime? expectedUntil;

  const HoldOrderEvent(
    this.id,
    this.workType,
    this.reason,
    this.remarks, {
    this.reasonCode,
    this.expectedUntil,
  });

  @override
  List<Object?> get props => [id, workType, reason, remarks, reasonCode, expectedUntil];
}

/// CC-23: ask the supervisor for more time on a PPM hold.
class ExtendPpmHoldEvent extends OrdersEvent {
  final int id;
  final DateTime expectedUntil;
  final String note;

  const ExtendPpmHoldEvent(this.id, this.expectedUntil, this.note);

  @override
  List<Object?> get props => [id, expectedUntil, note];
}

class ProgressOrderEvent extends OrdersEvent {
  final int id;
  final int workType;

  const ProgressOrderEvent(this.id, this.workType);

  @override
  List<Object?> get props => [id, workType];
}

class GetPerformanceEvent extends OrdersEvent {
  final Completer<void>? completion;

  const GetPerformanceEvent({this.completion});

  @override
  List<Object?> get props => [];
}

class MarkCheckListEvent extends OrdersEvent {
  final int id;
  final int orderId;
  final bool canCompleteOrder;

  const MarkCheckListEvent(this.id, this.orderId, this.canCompleteOrder);

  @override
  List<Object?> get props => [id, orderId];
}

class GetPpmOrderEvent extends OrdersEvent {
  final int id;

  const GetPpmOrderEvent(this.id);

  @override
  List<Object?> get props => [id];
}

class GetCorrectiveOrderEvent extends OrdersEvent {
  final int id;

  const GetCorrectiveOrderEvent(this.id);

  @override
  List<Object?> get props => [id];
}

class GetTechnicianStatsEvent extends OrdersEvent {
  final Completer<void>? completion;

  const GetTechnicianStatsEvent({this.completion});

  @override
  List<Object?> get props => [];
}

class ScanQrCodeEvent extends OrdersEvent {
  final String assetId;

  const ScanQrCodeEvent(this.assetId);

  @override
  List<Object?> get props => [assetId];
}

class CreateIncidentEvent extends OrdersEvent {
  final IncidentDto dto;

  const CreateIncidentEvent(this.dto);

  @override
  List<Object?> get props => [dto];
}
