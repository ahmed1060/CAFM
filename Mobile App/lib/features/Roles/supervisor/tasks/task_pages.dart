import '../../../../domain/entities/tasks/tasks_response.dart';

/// The supervisor's task list, page by page (MOB-14, P1-40): page 1 replaces the list,
/// a later page is added to it, and [hasMore] says whether to ask for the next one.
class TaskPages {
  final List<Task> tasks;
  final int page;
  final int lastPage;

  const TaskPages({this.tasks = const [], this.page = 0, this.lastPage = 1});

  bool get hasMore => page < lastPage;

  int get nextPage => page + 1;

  TaskPages add(TasksResponse response) {
    final current = response.pagination?.currentPage ?? 1;
    final last = response.pagination?.lastPage ?? current;
    final items = response.data ?? const <Task>[];
    return TaskPages(
      tasks: current <= 1 ? items : [...tasks, ...items],
      page: current,
      lastPage: last,
    );
  }
}
