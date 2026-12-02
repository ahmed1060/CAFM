part of 'request_bloc.dart';

abstract class RequestEvent extends Equatable {
  const RequestEvent();
}

class GetRequestCategoryEvent extends RequestEvent {
  const GetRequestCategoryEvent();

  @override
  List<Object?> get props => [];
}

class GetRequestEvent extends RequestEvent {
  final int id;

  const GetRequestEvent(this.id);

  @override
  List<Object?> get props => [id];
}

class GetRequestListEvent extends RequestEvent {
  final int page;
  final int? status;

  const GetRequestListEvent(this.page, {this.status});

  @override
  List<Object?> get props => [page, status];
}

class GetRequestStatsEvent extends RequestEvent {
  const GetRequestStatsEvent({this.completion});

  final Completer<void>? completion;

  @override
  List<Object?> get props => [completion];
}

class CreateRequestEvent extends RequestEvent {
  final RequestDto requestDto;

  const CreateRequestEvent(this.requestDto);

  @override
  List<Object?> get props => [requestDto];
}

class UploadRequestPhotoEvent extends RequestEvent {
  final File file;

  const UploadRequestPhotoEvent(this.file);

  @override
  List<Object?> get props => [file];
}

class GetBuildingsEvent extends RequestEvent {
  const GetBuildingsEvent();

  @override
  List<Object?> get props => [];
}

class GetFloorsEvent extends RequestEvent {
  final int buildingId;

  const GetFloorsEvent(this.buildingId);

  @override
  List<Object?> get props => [buildingId];
}

class GetDepartmentsEvent extends RequestEvent {
  const GetDepartmentsEvent();

  @override
  List<Object?> get props => [];
}
