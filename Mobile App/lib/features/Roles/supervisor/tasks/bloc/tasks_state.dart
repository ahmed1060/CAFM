part of 'tasks_bloc.dart';

abstract class TasksState extends Equatable {
  const TasksState();
}

class TasksInitial extends TasksState {
  @override
  List<Object> get props => [];
}

class HomeDataLoaded extends TasksState {
  final SupervisorHomeResponse data;

  const HomeDataLoaded(this.data);

  @override
  List<Object> get props => [data];
}

class TeamMembersLoaded extends TasksState {
  final TeamMemberResponse teamMembers;

  const TeamMembersLoaded(this.teamMembers);

  @override
  List<Object> get props => [teamMembers];
}

class TasksLoaded extends TasksState {
  final TasksResponse tasksResponse;
  final String? status;
  const TasksLoaded(this.tasksResponse, {this.status});

  @override
  List<Object?> get props => [tasksResponse, status];
}

class AnalyticsLoadedState extends TasksState {
  final SupervisorAnalyticsResponse analyticsResponse;

  const AnalyticsLoadedState(this.analyticsResponse);

  @override
  List<Object> get props => [analyticsResponse];
}

class TaskDetailsLoadedState extends TasksState {
  final TaskResponse taskResponse;

  const TaskDetailsLoadedState(this.taskResponse);

  @override
  List<Object> get props => [taskResponse];
}

class AssignTaskLoadedState extends TasksState {
  @override
  List<Object> get props => [];
}

class TasksLoadingState extends TasksState {
  @override
  List<Object> get props => [];
}

class TasksErrorState extends TasksState {
  final String error;

  const TasksErrorState(this.error);

  @override
  List<Object?> get props => [error];
}

class TasksFailedWithException extends TasksState {
  final Exception exception;

  const TasksFailedWithException(this.exception);

  @override
  List<Object> get props => [exception];
}
