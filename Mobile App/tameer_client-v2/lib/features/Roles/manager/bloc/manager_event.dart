part of 'manager_bloc.dart';

abstract class ManagerEvent extends Equatable {
  const ManagerEvent();
}


class GetHomeDataEvent extends ManagerEvent {
  @override
  List<Object?> get props => [];
}

class GetAssetsCategoriesEvent extends ManagerEvent {
  @override
  List<Object?> get props => [];
}

class GetAnalyticsEvent extends ManagerEvent {
  @override
  List<Object?> get props => [];
}

class GetAssetsEvent extends ManagerEvent {
  final int? typeId;
  final int? status;
  final int? page;
  final int? size;

  const GetAssetsEvent(this.typeId,this.status, this.page, this.size);

  @override
  List<Object?> get props => [typeId,status, page, size];
}

class GetPpmPlansEvent extends ManagerEvent {
  final String? dueFilter;

  const GetPpmPlansEvent(this.dueFilter);

  @override
  List<Object?> get props => [dueFilter];
}

class GetDashboardEvent extends ManagerEvent {

  const GetDashboardEvent();

  @override
  List<Object?> get props => [];
}

class GetReportEvent extends ManagerEvent {

  const GetReportEvent();

  @override
  List<Object?> get props => [];
}