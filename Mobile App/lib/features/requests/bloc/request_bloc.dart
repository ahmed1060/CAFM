import 'dart:async';
import 'dart:io';

import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/network/network_info.dart';
import 'package:tameer_client/domain/entities/requests/request_dto.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/entities/requests/request_stats.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';


part 'request_event.dart';

part 'request_state.dart';

@injectable
class RequestBloc extends Bloc<RequestEvent, RequestState> {
  final RequestRepository requestRepo;
  final NetworkInfo networkInfo;
  Future<void>? _statsRead;

  RequestBloc(this.requestRepo, this.networkInfo) : super(RequestInitial()) {
    on<GetRequestEvent>(_getRequestDetails);
    on<GetRequestListEvent>(_getRequestList);
    on<GetRequestStatsEvent>(_getRequestStats);
    on<CreateRequestEvent>(_createRequest);
    on<UploadRequestPhotoEvent>(_uploadPhoto);
    on<GetBuildingsEvent>(_getBuildings);
    on<GetFloorsEvent>(_getFloors);
    on<GetDepartmentsEvent>(_getDepartments);
  }

  FutureOr<void> _getRequestDetails(
    GetRequestEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.getRequest(event.id);
      if (results.request != null) {
        emit(GetRequestLoaded(results.request!));
      } else {
        emit(RequestErrorState(results.message ?? "Something went wrong!"));
      }
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getRequestList(
    GetRequestListEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.getRequests(event.page, event.status);
      if (results.requests != null) {
        emit(RequestListLoaded(results.requests ?? []));
      } else {
        emit(RequestErrorState(results.message ?? "Something went wrong!"));
      }
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }

  Future<void> refreshStats() {
    if (isClosed) return Future.value();
    final completion = Completer<void>();
    add(GetRequestStatsEvent(completion: completion));
    return completion.future;
  }

  Future<void> _getRequestStats(
    GetRequestStatsEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      await (_statsRead ??= _loadRequestStats(
        emit,
        showLoading: event.completion == null,
      ).whenComplete(() => _statsRead = null));
    } finally {
      event.completion?.complete();
    }
  }

  Future<void> _loadRequestStats(
    Emitter<RequestState> emit, {
    required bool showLoading,
  }) async {
    try {
      if (showLoading) emit(RequestLoadingState());
      final results = await requestRepo.getRequestStats();
      emit(GetRequestStatsLoaded(results, results.list ?? []));
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
    } catch (_) {
      emit(RequestFailedWithException(Exception()));
    }
  }

  FutureOr<void> _createRequest(
    CreateRequestEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.createRequest(event.requestDto);
      if (results.request != null) {
        emit(CreateRequestLoaded(results.request!));
      } else {
        emit(RequestErrorState(results.message ?? "Something went wrong!"));
      }
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }

  FutureOr<void> _uploadPhoto(
    UploadRequestPhotoEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      if (!(await networkInfo.isConnected)) {
        emit(PhotoRequestUploaded(event.file.path, event.file));
        return;
      }
      final results = await requestRepo.uploadFile(event.file);
      if (results.path != null) {
        emit(PhotoRequestUploaded(results.path ?? "", event.file));
      } else {
        emit(RequestErrorState(results.message ?? "Something went wrong!"));
      }
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getFloors(
    GetFloorsEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.getFloors(event.buildingId);
      emit(FloorsLoaded(results.data ?? []));
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getBuildings(
    GetBuildingsEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.getBuildings(siteId: event.siteId);
      emit(BuildingsLoaded(results.data ?? []));
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getDepartments(
    GetDepartmentsEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.getDepartments(siteId: event.siteId);
      emit(DepartmentsLoaded(results.data ?? []));
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }
}
