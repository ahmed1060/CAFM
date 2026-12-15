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
  int _readRequestId = 0;

  TasksBloc(this.repository) : super(TasksInitial()) {
    on<GetHomeDataEvent>(_getHomeData);
    on<GetTeamMembersEvent>(_getTeamMembers);
    on<GetTasksEvent>(_getTasks);
    on<GetAnalyticsEvent>(_getAnalytics);
    on<GetTaskDetailsEvent>(_getTaskDetails);
    on<AssignTaskEvent>(_assignTask);
  }

  Future<void> refreshHome() =>
      _refresh((completion) => GetHomeDataEvent(completion: completion));

  Future<void> refreshTeamMembers() =>
      _refresh((completion) => GetTeamMembersEvent(completion: completion));

  Future<void> refreshTasks(String? status, int page, int size) => _refresh(
    (completion) => GetTasksEvent(status, page, size, completion: completion),
  );

  Future<void> refreshAnalytics() =>
      _refresh((completion) => GetAnalyticsEvent(completion: completion));

  Future<void> _refresh(_TasksReadEvent Function(Completer<void>) createEvent) {
    if (isClosed) return Future<void>.value();
    final completion = Completer<void>();
    add(createEvent(completion));
    return completion.future;
  }

  Future<void> _getHomeData(
    GetHomeDataEvent event,
    Emitter<TasksState> emit,
  ) => _fetch(event, emit, repository.getSupervisorStats, HomeDataLoaded.new);

  Future<void> _getTeamMembers(
    GetTeamMembersEvent event,
    Emitter<TasksState> emit,
  ) => _fetch(event, emit, repository.getTeamMembers, TeamMembersLoaded.new);

  Future<void> _getTasks(
    GetTasksEvent event,
    Emitter<TasksState> emit,
  ) => _fetch(
    event,
    emit,
    () => repository.getAllTasks(event.status, event.page, event.size),
    (results) => TasksLoaded(results, status: event.status),
  );

  Future<void> _getAnalytics(
    GetAnalyticsEvent event,
    Emitter<TasksState> emit,
  ) => _fetch(
    event,
    emit,
    repository.getSupervisorAnalytics,
    AnalyticsLoadedState.new,
  );

  Future<void> _fetch<T>(
    _TasksReadEvent event,
    Emitter<TasksState> emit,
    Future<T> Function() fetch,
    TasksState Function(T) loaded,
  ) async {
    final requestId = ++_readRequestId;
    bool isCurrent() => requestId == _readRequestId && !emit.isDone;

    try {
      if (event.completion == null) emit(TasksLoadingState());
      final results = await fetch();
      if (isCurrent()) emit(loaded(results));
    } catch (error) {
      if (isCurrent()) {
        emit(TasksFailedWithException(error is Exception ? error : Exception()));
      }
    } finally {
      event.completion?.complete();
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
      await repository.assignTask(
        event.id,
        event.assignTo,
        workOrderType: event.workOrderType,
      );
      emit(AssignTaskLoadedState());
    } on Exception catch (e) {
      emit(TasksFailedWithException(e));
      return;
    } catch (e) {
      emit(TasksFailedWithException(Exception()));
    }
  }
}
