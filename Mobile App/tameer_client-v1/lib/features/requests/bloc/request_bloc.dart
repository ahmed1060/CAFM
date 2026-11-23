import 'dart:async';
import 'dart:io';

import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:flutter/material.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/requests/request_dto.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/entities/requests/request_stats.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';

import '../category_page.dart';

part 'request_event.dart';

part 'request_state.dart';

@injectable
class RequestBloc extends Bloc<RequestEvent, RequestState> {
  final RequestRepository requestRepo;

  RequestBloc(this.requestRepo) : super(RequestInitial()) {
    on<GetRequestCategoryEvent>(_getRequestCategory);
    on<GetRequestEvent>(_getRequestDetails);
    on<GetRequestListEvent>(_getRequestList);
    on<GetRequestStatsEvent>(_getRequestStats);
    on<CreateRequestEvent>(_createRequest);
    on<UploadRequestPhotoEvent>(_uploadPhoto);
    on<GetBuildingsEvent>(_getBuildings);
    on<GetFloorsEvent>(_getFloors);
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
      print(e);
      print("HHHHHHHHHHHHHHHHH $e");
      emit(RequestFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getRequestStats(
    GetRequestStatsEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.getRequestStats();
      emit(GetRequestStatsLoaded(results, results.list ?? []));
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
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

  FutureOr<void> _getRequestCategory(
    GetRequestCategoryEvent event,
    Emitter<RequestState> emit,
  ) async {
    try {
      emit(RequestLoadingState());
      //final results = await requestRepo.getAllCategory();

      final List<Category> categories = [
        Category(
          ServiceTypeEnum.maintenance,
          Icons.build_outlined,
          Colors.blue.shade50,
          Colors.blue,
          list: MaintenanceCategoryEnum.list,
        ),
        Category(
          ServiceTypeEnum.cleaning,
          Icons.water,
          Colors.cyan.shade50,
          Colors.cyan,
        ),
        Category(
          ServiceTypeEnum.pestControl,
          Icons.shield_outlined,
          Colors.red.shade50,
          Colors.red,
        ),
        Category(
          ServiceTypeEnum.landscape,
          Icons.grass,
          Colors.green.shade50,
          Colors.green,
        ),
        Category(
          ServiceTypeEnum.security,

          Icons.security,
          Colors.orange.shade50,
          Colors.redAccent,
        ),
        Category(
          ServiceTypeEnum.transportation,
          Icons.emoji_transportation_outlined,
          Colors.purple.shade50,
          Colors.purple,
        ),
      ];
      emit(RequestCategoryLoaded(categories));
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

  FutureOr<void> _getFloors(GetFloorsEvent event, Emitter<RequestState> emit) async{
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.getFloors(event.buildingId);
      emit(FloorsLoaded(results.data ??[]));
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getBuildings(GetBuildingsEvent event, Emitter<RequestState> emit) async{
    try {
      emit(RequestLoadingState());
      final results = await requestRepo.getBuildings();
      emit(BuildingsLoaded(results.data ??[]));
    } on Exception catch (e) {
      emit(RequestFailedWithException(e));
      return;
    } catch (e) {
      emit(RequestFailedWithException(Exception()));
    }
  }
}
