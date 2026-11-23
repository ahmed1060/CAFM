import 'dart:async';

import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_analytics_response.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_home_response.dart';
import 'package:tameer_client/domain/entities/tasks/task_response.dart';
import 'package:tameer_client/domain/entities/tasks/tasks_response.dart';
import 'package:tameer_client/domain/entities/tasks/team_member_response.dart';
import 'package:tameer_client/domain/respositories/supervisor_repo.dart';

part 'tasks_event.dart';

part 'tasks_state.dart';

@injectable
class TasksBloc extends Bloc<TasksEvent, TasksState> {
  final SupervisorRepository repository;

  TasksBloc(this.repository) : super(TasksInitial()) {
    on<GetHomeDataEvent>(_getHomeData);
    on<GetTeamMembersEvent>(_getTeamMembers);
    on<GetTasksEvent>(_getTasks);
    on<GetAnalyticsEvent>(_getAnalytics);
    on<GetTaskDetailsEvent>(_getTaskDetails);
    on<AssignTaskEvent>(_assignTask);
  }

  FutureOr<void> _getHomeData(
    GetHomeDataEvent event,
    Emitter<TasksState> emit,
  ) async {
    try {
      emit(TasksLoadingState());
      final results = await repository.getSupervisorStats();
      emit(HomeDataLoaded(results));
    } on Exception catch (e) {
      emit(TasksFailedWithException(e));
      return;
    } catch (e) {
      emit(TasksFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getTeamMembers(
    GetTeamMembersEvent event,
    Emitter<TasksState> emit,
  ) async {
    try {
      emit(TasksLoadingState());
      final results = await repository.getTeamMembers();
      emit(TeamMembersLoaded(results));
    } on Exception catch (e) {
      emit(TasksFailedWithException(e));
      return;
    } catch (e) {
      emit(TasksFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getTasks(
    GetTasksEvent event,
    Emitter<TasksState> emit,
  ) async {
    try {
      emit(TasksLoadingState());
      final results = await repository.getAllTasks(
        event.status,
        event.page,
        event.size,
      );
      emit(TasksLoaded(results));
    } on Exception catch (e) {
      emit(TasksFailedWithException(e));
      return;
    } catch (e) {
      emit(TasksFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getAnalytics(
    GetAnalyticsEvent event,
    Emitter<TasksState> emit,
  ) async {
    try {
      emit(TasksLoadingState());
      final results = await repository.getSupervisorAnalytics();
      emit(AnalyticsLoadedState(results));
    } on Exception catch (e) {
      emit(TasksFailedWithException(e));
      return;
    } catch (e) {
      emit(TasksFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getTaskDetails(
    GetTaskDetailsEvent event,
    Emitter<TasksState> emit,
  ) async {
    try {
      emit(TasksLoadingState());
      final results = await repository.getTaskDetails(event.id);
      emit(TaskDetailsLoadedState(results));
    } on Exception catch (e) {
      emit(TasksFailedWithException(e));
      return;
    } catch (e) {
      emit(TasksFailedWithException(Exception()));
    }
  }

  FutureOr<void> _assignTask(
    AssignTaskEvent event,
    Emitter<TasksState> emit,
  ) async {
    try {
      emit(TasksLoadingState());
      final results = await repository.assignTask(event.id, event.assignTo);
      emit(AssignTaskLoadedState());
    } on Exception catch (e) {
      emit(TasksFailedWithException(e));
      return;
    } catch (e) {
      emit(TasksFailedWithException(Exception()));
    }
  }
}
