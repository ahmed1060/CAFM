part of 'tasks_bloc.dart';

abstract class TasksEvent extends Equatable {
  const TasksEvent();
}

class GetHomeDataEvent extends TasksEvent {
  @override
  List<Object?> get props => [];
}

class GetTeamMembersEvent extends TasksEvent {
  @override
  List<Object?> get props => [];
}

class GetAnalyticsEvent extends TasksEvent {
  @override
  List<Object?> get props => [];
}

class GetTasksEvent extends TasksEvent {
  final String? status;
  final int? page;
  final int? size;

  const GetTasksEvent(this.status, this.page, this.size);

  @override
  List<Object?> get props => [status, page, size];
}

class GetTaskDetailsEvent extends TasksEvent {
  final int id;

  const GetTaskDetailsEvent(this.id);

  @override
  List<Object?> get props => [id];
}
class AssignTaskEvent extends TasksEvent {
  final int id;
  final int assignTo;

  const AssignTaskEvent(this.id,this.assignTo);

  @override
  List<Object?> get props => [id,assignTo];
}
