import 'dart:async';

import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/domain/entities/manager/assets_categories_reponse.dart';
import 'package:tameer_client/domain/entities/manager/assets_response.dart';
import 'package:tameer_client/domain/entities/manager/manager_analytices_response.dart';
import 'package:tameer_client/domain/entities/manager/manager_dashboard_response.dart';
import 'package:tameer_client/domain/entities/manager/manager_home_data.dart';
import 'package:tameer_client/domain/entities/manager/manager_report_response.dart';
import 'package:tameer_client/domain/entities/manager/ppm_plans_response.dart';
import 'package:tameer_client/domain/respositories/manager_repo.dart';


part 'manager_event.dart';

part 'manager_state.dart';

@injectable
class ManagerBloc extends Bloc<ManagerEvent, ManagerState> {
  final ManagerRepository repo;
  int _assetsRequestId = 0;

  ManagerBloc(this.repo) : super(ManagerInitial()) {
    on<GetHomeDataEvent>(_getHomeData);
    on<GetAssetsCategoriesEvent>(_getAssetsCategories);
    on<GetAnalyticsEvent>(_getAnalytics);
    on<GetAssetsEvent>(_getAssets);
    on<GetPpmPlansEvent>(getPpmPlans);
    on<GetDashboardEvent>(_getManagerDashboard);
    on<GetReportEvent>(_getManagerReport);
  }

  Future<void> refresh(ManagerEvent Function(Completer<void>) request) {
    if (isClosed || state is ManagerLoadingState) return Future.value();
    final completion = Completer<void>();
    add(request(completion));
    return completion.future;
  }

  Future<void> _getHomeData(
    GetHomeDataEvent event,
    Emitter<ManagerState> emit,
  ) => _load(
    event,
    emit,
    () async => HomeDataLoaded(await repo.getManagerStats()),
  );

  FutureOr<void> _getAssetsCategories(
    GetAssetsCategoriesEvent event,
    Emitter<ManagerState> emit,
  ) async {
    try {
      emit(ManagerLoadingState());
      final results = await repo.getAssetsCategories();
      emit(AssetsCategoriesLoaded(results.data ?? []));
    } on Exception catch (e) {
      emit(ManagerFailedWithException(e));
      return;
    } catch (e) {
      emit(ManagerFailedWithException(Exception()));
    }
  }

  Future<void> _getAnalytics(
    GetAnalyticsEvent event,
    Emitter<ManagerState> emit,
  ) => _load(
    event,
    emit,
    () async => AnalyticsLoadedState(await repo.getManagerAnalytics()),
  );

  Future<void> _getAssets(GetAssetsEvent event, Emitter<ManagerState> emit) {
    final requestId = ++_assetsRequestId;
    return _load(event, emit, () async {
      final results = await repo.getAssets(
        event.typeId,
        event.status,
        event.page,
        event.size,
      );
      return AssetsLoadedState(results.data ?? [], typeId: event.typeId);
    }, isCurrent: () => requestId == _assetsRequestId);
  }

  FutureOr<void> getPpmPlans(
    GetPpmPlansEvent event,
    Emitter<ManagerState> emit,
  ) async {
    try {
      emit(ManagerLoadingState());
      final results = await repo.getPpmPlans(event.dueFilter);
      emit(PpmPlansLoadedState(results.data ?? []));
    } on Exception catch (e) {
      emit(ManagerFailedWithException(e));
      return;
    } catch (e) {
      emit(ManagerFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getManagerDashboard(
    GetDashboardEvent event,
    Emitter<ManagerState> emit,
  ) async {
    try {
      emit(ManagerLoadingState());
      final results = await repo.getManagerDashboard();
      emit(ManagerDashboardState(results));
    } on Exception catch (e) {
      emit(ManagerFailedWithException(e));
      return;
    } catch (e) {
      emit(ManagerFailedWithException(Exception()));
    }
  }

  Future<void> _getManagerReport(
    GetReportEvent event,
    Emitter<ManagerState> emit,
  ) => _load(
    event,
    emit,
    () async => ManagerReportState(await repo.getManagerReport()),
  );

  Future<void> _load(
    ManagerEvent event,
    Emitter<ManagerState> emit,
    Future<ManagerState> Function() request, {
    bool Function()? isCurrent,
  }) async {
    final completion = event.refreshCompletion;
    try {
      if (completion == null) emit(ManagerLoadingState());
      final loaded = await request();
      if (isCurrent?.call() ?? true) emit(loaded);
    } catch (error) {
      if (isCurrent?.call() ?? true) {
        emit(
          ManagerFailedWithException(error is Exception ? error : Exception()),
        );
      }
    } finally {
      completion?.complete();
    }
  }
}
