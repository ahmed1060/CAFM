import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../domain/entities/tasks/tasks_response.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/app_filter_chip.dart';
import '../../../general_components/overlay_loading.dart';
import 'bloc/tasks_bloc.dart';
import 'task_pages.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class TasksPage extends StatefulWidget {
  const TasksPage({super.key});

  @override
  State<TasksPage> createState() => _TasksPageState();
}

enum TaskStatus { unassigned, pending, done }

class _TasksPageState extends State<TasksPage> {
  final loading = LoadingOverlay();
  final tasksBloc = getIt<TasksBloc>();
  static const _pageSize = 30;

  TaskStatus? _selectedFilter; // null = All
  TaskPages _pages = const TaskPages();
  bool _loadingMore = false;
  bool _loaded = false; // the chosen tab's answer is here
  final _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_loadMore);
    tasksBloc.add(const GetTasksEvent(null, 1, _pageSize));
  }

  void _selectFilter(TaskStatus? filter) {
    if (filter == _selectedFilter) return;
    setState(() {
      _selectedFilter = filter;
      _pages = const TaskPages();
      _loaded = false;
    });
    tasksBloc.add(GetTasksEvent(filter?.name, 1, _pageSize));
  }

  // Near the end of the list: ask for the next page (MOB-14; it showed 30 tasks at most).
  void _loadMore() {
    if (!_scrollController.hasClients || _loadingMore || !_pages.hasMore) return;
    final position = _scrollController.position;
    if (position.pixels >= position.maxScrollExtent - 200) {
      _loadingMore = true;
      tasksBloc.add(GetTasksEvent(_selectedFilter?.name, _pages.nextPage, _pageSize));
    }
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => tasksBloc,
      lazy: false,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        appBar: AppBar(
          backgroundColor: AppColors.scaffoldBackground,
          elevation: 0,
          leading: const BackButton(color: AppColors.textPrimary),
          title: Text(
            AppLocalizations.of(context)!.nav_tasks,
            style: TextStyle(
              fontSize: 18.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
        ),
        body: BlocConsumer<TasksBloc, TasksState>(
          buildWhen: (_, state) => state is TasksLoaded,
          listener: _listenToTasksBloc,
          bloc: tasksBloc,
          builder: (context, state) => _buildPageContent(context, _pages.tasks),
        ),
      ),
    );
  }

  _buildPageContent(BuildContext context, List<Task> data) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Filter tabs
        _FilterBar(
          selected: _selectedFilter,
          onSelected: _selectFilter,
        ),
        const SizedBox(height: 16),
        // Task list
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => tasksBloc.refreshTasks(_selectedFilter?.name, 1, _pageSize),
            child: ListView.separated(
              controller: _scrollController,
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.symmetric(horizontal: 16),
              itemCount: _loaded && data.isEmpty ? 1 : data.length,
              separatorBuilder: (_, __) => const SizedBox(height: 12),
              itemBuilder: (context, index) => data.isEmpty
                  ? Padding(
                      padding: const EdgeInsets.only(top: 48),
                      child: Center(
                        child: Text(AppLocalizations.of(context)!.no_orders_found),
                      ),
                    )
                  : _TaskCard(
                      task: data[index],
                      onChanged: () => tasksBloc.refreshTasks(
                        _selectedFilter?.name,
                        1,
                        _pageSize,
                      ),
                    ),
            ),
          ),
        ),
      ],
    );
  }

  void _listenToTasksBloc(BuildContext context, TasksState state) {
    if (state is TasksLoaded && state.status == _selectedFilter?.name) {
      setState(() {
        _pages = _pages.add(state.tasksResponse);
        _loaded = true;
        _loadingMore = false;
      });
    } else if (state is TasksFailedWithException || state is TasksErrorState) {
      _loadingMore = false;
    }
    if (state is TasksLoadingState) {
      loading.show(context);
    } else if (state is TasksFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is TasksErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
    } else {
      loading.hide();
    }
  }

  @override
  void dispose() {
    loading.hide();
    _scrollController.dispose();
    super.dispose();
  }
}

// --- Filter Bar ---

class _FilterBar extends StatelessWidget {
  final TaskStatus? selected;
  final ValueChanged<TaskStatus?> onSelected;

  const _FilterBar({required this.selected, required this.onSelected});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Row(
        children: [
          AppFilterChip(
            label: AppLocalizations.of(context)!.all,
            isSelected: selected == null,
            onTap: () => onSelected(null),
          ),
          const SizedBox(width: 8),
          AppFilterChip(
            label: AppLocalizations.of(context)!.unassigned,
            isSelected: selected == TaskStatus.unassigned,
            onTap: () => onSelected(TaskStatus.unassigned),
          ),
          const SizedBox(width: 8),
          AppFilterChip(
            label: AppLocalizations.of(context)!.pending,
            isSelected: selected == TaskStatus.pending,
            onTap: () => onSelected(TaskStatus.pending),
          ),
          const SizedBox(width: 8),
          AppFilterChip(
            label: AppLocalizations.of(context)!.done,
            isSelected: selected == TaskStatus.done,
            onTap: () => onSelected(TaskStatus.done),
          ),
        ],
      ),
    );
  }
}

// --- Task Card ---

class _TaskCard extends StatelessWidget {
  final Task task;
  final VoidCallback onChanged;

  const _TaskCard({required this.task, required this.onChanged});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () {
        if (task.status == WorkOrderStatusEnum.submitted.id) {
          context.router.push(AssignTaskRoute(taskId: task.id ?? 0));
        } else if (task.workOrderType == WorkOrderTypeEnum.corrective.id) {
          // Close it, send it back or change its technician (CC-35).
          context.router.push(
            RequestDetailsRoute(requestId: task.id ?? 0, onChanged: onChanged),
          );
        }
      },
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(14),
          boxShadow: [
            BoxShadow(
              color: AppColors.textPrimary.withOpacity(0.05),
              blurRadius: 8,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Title + priority badge
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    task.title ?? '',
                    style: TextStyle(
                      fontSize: 15.sp,
                      fontWeight: FontWeight.w600,
                      color: AppColors.textPrimary,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                PriorityShip(priority: task.priority?.value ?? 0),
              ],
            ),

            const SizedBox(height: 5),

            // Task ID + site
            Text(
              '${task.code} • ${task.site?.name?.getName(context)}'
              '${task.department?.name == null ? '' : ' • ${task.department!.name!.getName(context)}'}',
              style: TextStyle(fontSize: 11.sp, color: AppColors.textSecondary),
            ),

            const SizedBox(height: 10),

            // Status badge + assignee
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                StatusWidget(id: task.status ?? 0),
                Text(
                  task.assignToName ?? '',
                  style: TextStyle(
                    fontSize: 11.sp,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
