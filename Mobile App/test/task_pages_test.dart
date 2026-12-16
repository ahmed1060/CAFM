import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/tasks/tasks_response.dart';
import 'package:tameer_client/features/Roles/supervisor/tasks/task_pages.dart';

// P1-40 (MOB-14): the supervisor's task list pages instead of stopping at 30.
TasksResponse page(int current, int last, List<int> ids) => TasksResponse(
  data: [for (final id in ids) Task(id: id)],
  pagination: Pagination(currentPage: current, lastPage: last),
);

void main() {
  test('page 1 fills the list and says there is more', () {
    final pages = const TaskPages().add(page(1, 3, [1, 2]));

    expect(pages.tasks.map((t) => t.id), [1, 2]);
    expect(pages.hasMore, isTrue);
    expect(pages.nextPage, 2);
  });

  test('a later page is added; the last page stops it', () {
    final pages = const TaskPages().add(page(1, 2, [1, 2])).add(page(2, 2, [3]));

    expect(pages.tasks.map((t) => t.id), [1, 2, 3]);
    expect(pages.hasMore, isFalse);
  });

  test('page 1 again (refresh or a new filter) replaces the list', () {
    final pages = const TaskPages().add(page(1, 2, [1, 2])).add(page(2, 2, [3])).add(page(1, 1, [9]));

    expect(pages.tasks.map((t) => t.id), [9]);
    expect(pages.hasMore, isFalse);
  });

  test('a response without pagination is one page', () {
    final pages = const TaskPages().add(const TasksResponse(data: [Task(id: 1)]));

    expect(pages.tasks.length, 1);
    expect(pages.hasMore, isFalse);
  });
}
