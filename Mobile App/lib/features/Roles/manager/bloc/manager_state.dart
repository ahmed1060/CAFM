part of 'manager_bloc.dart';

abstract class ManagerState extends Equatable {
  const ManagerState();
}

class ManagerInitial extends ManagerState {
  @override
  List<Object> get props => [];
}

class HomeDataLoaded extends ManagerState {
  final ManagerHomeData data;

  const HomeDataLoaded(this.data);

  @override
  List<Object> get props => [data];
}

class AssetsCategoriesLoaded extends ManagerState {
  final List<AssetCategory> list;

  const AssetsCategoriesLoaded(this.list);

  @override
  List<Object> get props => [list];
}

class AnalyticsLoadedState extends ManagerState {
  final ManagerAnalyticesResponse analyticesResponse;

  const AnalyticsLoadedState(this.analyticesResponse);

  @override
  List<Object> get props => [analyticesResponse];
}

class AssetsLoadedState extends ManagerState {
  final List<Asset> list;

  final int? typeId;

  const AssetsLoadedState(this.list, {this.typeId});

  @override
  List<Object?> get props => [list, typeId];
}

class PpmPlansLoadedState extends ManagerState {
  final List<PpmPlan> list;

  const PpmPlansLoadedState(this.list);

  @override
  List<Object> get props => [list];
}

class ManagerDashboardState extends ManagerState {
  final ManagerDashboardResponse dashboard;

  const ManagerDashboardState(this.dashboard);

  @override
  List<Object> get props => [dashboard];
}

class ManagerReportState extends ManagerState {
  final ManagerReportResponse report;

  const ManagerReportState(this.report);

  @override
  List<Object> get props => [report];
}

class ManagerLoadingState extends ManagerState {
  @override
  List<Object> get props => [];
}

class ManagerErrorState extends ManagerState {
  final String error;

  const ManagerErrorState(this.error);

  @override
  List<Object?> get props => [error];
}

class ManagerFailedWithException extends ManagerState {
  final Exception exception;

  const ManagerFailedWithException(this.exception);

  @override
  List<Object> get props => [exception];
}
