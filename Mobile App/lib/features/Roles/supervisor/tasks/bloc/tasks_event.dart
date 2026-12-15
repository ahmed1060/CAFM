part of 'tasks_bloc.dart';

abstract class TasksEvent extends Equatable {
  const TasksEvent();
}

abstract class _TasksReadEvent extends TasksEvent {
  const _TasksReadEvent({this.completion});

  final Completer<void>? completion;

  @override
  List<Object?> get props => [];
}

class GetHomeDataEvent extends _TasksReadEvent {
  const GetHomeDataEvent({super.completion});
}

class GetTeamMembersEvent extends _TasksReadEvent {
  const GetTeamMembersEvent({super.completion});
}

class GetAnalyticsEvent extends _TasksReadEvent {
  const GetAnalyticsEvent({super.completion});
}

class GetTasksEvent extends _TasksReadEvent {
  final String? status;
  final int? page;
  final int? size;

  const GetTasksEvent(this.status, this.page, this.size, {super.completion});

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
  // 1 PPM, 2 corrective (WorkOrderTypeEnum): picks the assign endpoint.
  final int? workOrderType;

  const AssignTaskEvent(this.id, this.assignTo, {this.workOrderType});

  @override
  List<Object?> get props => [id, assignTo, workOrderType];
}
