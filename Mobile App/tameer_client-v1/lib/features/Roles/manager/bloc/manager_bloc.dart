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

import '../../../../domain/entities/tasks/supervisor_home_response.dart';

part 'manager_event.dart';

part 'manager_state.dart';

@injectable
class ManagerBloc extends Bloc<ManagerEvent, ManagerState> {
  final ManagerRepository repo;

  ManagerBloc(this.repo) : super(ManagerInitial()) {
    on<GetHomeDataEvent>(_getHomeData);
    on<GetAssetsCategoriesEvent>(_getAssetsCategories);
    on<GetAnalyticsEvent>(_getAnalytics);
    on<GetAssetsEvent>(_getAssets);
    on<GetPpmPlansEvent>(getPpmPlans);
    on<GetDashboardEvent>(_getManagerDashboard);
    on<GetReportEvent>(_getManagerReport);
  }

  FutureOr<void> _getHomeData(
    GetHomeDataEvent event,
    Emitter<ManagerState> emit,
  ) async {
    try {
      emit(ManagerLoadingState());
      final results = await repo.getManagerStats();
      emit(HomeDataLoaded(results));
    } on Exception catch (e) {
      emit(ManagerFailedWithException(e));
      return;
    } catch (e) {
      emit(ManagerFailedWithException(Exception()));
    }
  }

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

  FutureOr<void> _getAnalytics(
    GetAnalyticsEvent event,
    Emitter<ManagerState> emit,
  ) async {
    try {
      emit(ManagerLoadingState());
      final results = await repo.getManagerAnalytics();
      emit(AnalyticsLoadedState(results));
    } on Exception catch (e) {
      emit(ManagerFailedWithException(e));
      return;
    } catch (e) {
      emit(ManagerFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getAssets(
    GetAssetsEvent event,
    Emitter<ManagerState> emit,
  ) async {
    try {
      emit(ManagerLoadingState());
      final results = await repo.getAssets(
        event.typeId,
        event.status,
        event.page,
        event.size,
      );
      emit(AssetsLoadedState(results.data ?? []));
    } on Exception catch (e) {
      emit(ManagerFailedWithException(e));
      return;
    } catch (e) {
      emit(ManagerFailedWithException(Exception()));
    }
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

  FutureOr<void> _getManagerReport(
    GetReportEvent event,
    Emitter<ManagerState> emit,
  ) async {
    try {
      emit(ManagerLoadingState());
      final results = await repo.getManagerReport();
      emit(ManagerReportState(results));
    } on Exception catch (e) {
      emit(ManagerFailedWithException(e));
      return;
    } catch (e) {
      emit(ManagerFailedWithException(Exception()));
    }
  }
}
