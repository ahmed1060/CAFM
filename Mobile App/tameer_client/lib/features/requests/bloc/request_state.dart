part of 'request_bloc.dart';

abstract class RequestState extends Equatable {
  const RequestState();
}

class RequestInitial extends RequestState {
  @override
  List<Object> get props => [];
}

class RequestLoadingState extends RequestState {
  @override
  List<Object> get props => [];
}

class RequestCategoryLoaded extends RequestState {
  final List<Category> list;

  const RequestCategoryLoaded(this.list);

  @override
  List<Object> get props => [list];
}

class RequestListLoaded extends RequestState {
  final List<RequestOrder> list;

  const RequestListLoaded(this.list);

  @override
  List<Object> get props => [list];
}

class GetRequestLoaded extends RequestState {
  final RequestOrder request;

  const GetRequestLoaded(this.request);

  @override
  List<Object> get props => [request];
}

class GetRequestStatsLoaded extends RequestState {
  final RequestStats requestStats;
  final List<RequestOrder> list;

  const GetRequestStatsLoaded(this.requestStats, this.list);

  @override
  List<Object> get props => [requestStats, list];
}

class CreateRequestLoaded extends RequestState {
  final RequestOrder requestOrder;

  const CreateRequestLoaded(this.requestOrder);

  @override
  List<Object> get props => [requestOrder];
}

class PhotoRequestUploaded extends RequestState {
  final File file;
  final String photoPath;

  const PhotoRequestUploaded(this.photoPath, this.file);

  @override
  List<Object> get props => [photoPath, file];
}

class BuildingsLoaded extends RequestState {
  final List<Building> list;

  const BuildingsLoaded(this.list);

  @override
  List<Object> get props => [list];
}

class FloorsLoaded extends RequestState {
  final List<Floor> list;

  const FloorsLoaded(this.list);

  @override
  List<Object> get props => [list];
}

class DepartmentsLoaded extends RequestState {
  final List<Department> list;

  const DepartmentsLoaded(this.list);

  @override
  List<Object> get props => [list];
}

class RequestErrorState extends RequestState {
  final String error;

  const RequestErrorState(this.error);

  @override
  List<Object?> get props => [error];
}

class RequestFailedWithException extends RequestState {
  final Exception exception;

  const RequestFailedWithException(this.exception);

  @override
  List<Object> get props => [exception];
}
