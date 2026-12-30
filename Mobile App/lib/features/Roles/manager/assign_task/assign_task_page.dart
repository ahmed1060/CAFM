import 'package:tameer_client/domain/entities/orders/order.dart' show specialtyText;
import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/tasks/tasks_response.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/details/request_photos.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../domain/entities/tasks/task_response.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../../supervisor/tasks/bloc/tasks_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

// --- Data Models ---

enum TechnicianStatus { available, offDuty }

@RoutePage()
class AssignTaskPage extends StatefulWidget {
  final int taskId;

  const AssignTaskPage({super.key, required this.taskId});

  @override
  State<AssignTaskPage> createState() => _AssignTaskPageState();
}

class _AssignTaskPageState extends State<AssignTaskPage> {
  final loading = LoadingOverlay();
  final tasksBloc = getIt<TasksBloc>();

  @override
  void initState() {
    super.initState();
    tasksBloc.add(GetTaskDetailsEvent(widget.taskId));
  }

  int? _selectedTechnicianIndex;

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => tasksBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        appBar: AppBar(
          backgroundColor: AppColors.scaffoldBackground,
          elevation: 0,
          leading: const BackButton(color: AppColors.textPrimary),
          centerTitle: false,
          title: Text(
            AppLocalizations.of(context)!.assign_task,
            style: TextStyle(
              fontSize: 18.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
        ),
        body: BlocConsumer<TasksBloc, TasksState>(
          listener: _listenToTasksBloc,
          bloc: tasksBloc,
          buildWhen: (previous, current) => current is TaskDetailsLoadedState,
          builder: (context, state) {
            if (state is TaskDetailsLoadedState) {
              return _buildPageContent(context, state.taskResponse);
            } else {
              return const SizedBox.shrink();
            }
          },
        ),
      ),
    );
  }

  _buildPageContent(BuildContext context, TaskResponse taskResponse) {
    final technicians = taskResponse.availableTechnicians ?? [];
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Column(
        children: [
          // Scrolls, so the pictures and a long list leave the button in place
          Expanded(
            child: SingleChildScrollView(
              child: Column(
                children: [
                  const SizedBox(height: 8),
                  if (taskResponse.task != null)
                    _TaskDetailsCard(task: taskResponse.task!),
                  RequestPhotos(
                    media: taskResponse.task?.media,
                    padding: const EdgeInsets.only(top: 16),
                  ),
                  const SizedBox(height: 16),
                  _TechnicianSelector(
                    technicians: technicians,
                    selectedIndex: _selectedTechnicianIndex,
                    onSelected: (index) {
                      final tech = technicians[index];
                      if (tech.availabilityStatus ==
                          TechnicianStatus.available.name) {
                        setState(() => _selectedTechnicianIndex = index);
                      }
                    },
                  ),
                  const SizedBox(height: 16),
                ],
              ),
            ),
          ),
          _AssignButton(
            enabled:
                _selectedTechnicianIndex != null &&
                taskResponse.availableTechnicians?.isNotEmpty == true,
            onPressed: () {
              final technicianId =
                  taskResponse
                      .availableTechnicians![_selectedTechnicianIndex!]
                      .id ??
                  0;
              // Handle assign
              tasksBloc.add(AssignTaskEvent(
                widget.taskId,
                technicianId,
                workOrderType: taskResponse.task?.workOrderType,
              ));
            },
          ),

          const SizedBox(height: 24),
        ],
      ),
    );
  }

  void _listenToTasksBloc(BuildContext context, TasksState state) {
    if (state is TasksLoadingState) {
      loading.show(context);
    } else if (state is AssignTaskLoadedState) {
      loading.hide();
      AlertMessages(context).showAlertSuccess(
        AppLocalizations.of(context)!.task_is_assigned_successfully,
      );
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
    super.dispose();
  }
}

// --- Task Details Card ---

class _TaskDetailsCard extends StatelessWidget {
  final Task task;

  const _TaskDetailsCard({required this.task});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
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
          Text(
            AppLocalizations.of(context)!.task_details,
            style: TextStyle(
              fontSize: 15.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 12),
          _DetailRow(
            label: AppLocalizations.of(context)!.task_id,
            value: task.code ?? '',
          ),
          _DetailRow(
            label: AppLocalizations.of(context)!.description,
            value: task.title ?? task.description ?? '',
          ),
          _DetailRow(
            label: AppLocalizations.of(context)!.site,
            value: task.site?.name?.getName(context) ?? '',
          ),
          if (task.department?.name != null)
            _DetailRow(
              label: AppLocalizations.of(context)!.department,
              value: task.department!.name!.getName(context),
            ),
          _PriorityRow(priority: task.priority),
        ],
      ),
    );
  }
}

class _DetailRow extends StatelessWidget {
  final String label;
  final String value;

  const _DetailRow({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: TextStyle(fontSize: 13.sp, color: AppColors.textSecondary),
          ),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: TextStyle(
                fontSize: 13.sp,
                color: AppColors.textPrimary,
                fontWeight: FontWeight.w400,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _PriorityRow extends StatelessWidget {
  final Priority? priority;

  const _PriorityRow({required this.priority});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            AppLocalizations.of(context)!.priority,
            style: TextStyle(fontSize: 13.sp, color: AppColors.textSecondary),
          ),
          PriorityShip(priority: priority?.value ?? 0),
        ],
      ),
    );
  }
}

// --- Technician Selector ---

class _TechnicianSelector extends StatelessWidget {
  final List<AvailableTechnicians> technicians;
  final int? selectedIndex;
  final ValueChanged<int> onSelected;

  const _TechnicianSelector({
    required this.technicians,
    required this.selectedIndex,
    required this.onSelected,
  });

  @override
  Widget build(BuildContext context) {
    return CardView(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            AppLocalizations.of(context)!.select_technician,
            style: TextStyle(
              fontSize: 15.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 12),
          ...List.generate(technicians.length, (index) {
            final isLast = index == technicians.length - 1;
            return Column(
              children: [
                _TechnicianTile(
                  technician: technicians[index],
                  isSelected: selectedIndex == index,
                  onTap: () => onSelected(index),
                ),
                if (!isLast) const Divider(height: 1, color: AppColors.gray100),
              ],
            );
          }),
        ],
      ),
    );
  }
}

class _TechnicianTile extends StatelessWidget {
  final AvailableTechnicians technician;
  final bool isSelected;
  final VoidCallback onTap;

  const _TechnicianTile({
    required this.technician,
    required this.isSelected,
    required this.onTap,
  });

  bool get _isAvailable =>
      technician.availabilityStatus == TechnicianStatus.available.name;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: _isAvailable ? onTap : null,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
        margin: const EdgeInsets.symmetric(vertical: 4),
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: AppColors.gray200),
          color: isSelected ? AppColors.gray200 : Colors.transparent,
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    technician.fullName ?? '',
                    style: TextStyle(
                      fontSize: 15.sp,
                      fontWeight: FontWeight.w600,
                      color: _isAvailable
                          ? AppColors.textPrimary
                          : AppColors.textTertiary,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    '${specialtyText(context, departments: technician.departments, fallback: technician.specialty?.getName(context))} • ${technician.activeTasksCount} ${AppLocalizations.of(context)!.open_tasks}',
                    style: TextStyle(
                      fontSize: 11.sp,
                      color: _isAvailable
                          ? AppColors.textSecondary
                          : AppColors.textTertiary,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            _StatusBadge(status: technician.availabilityStatus ?? ''),
          ],
        ),
      ),
    );
  }
}

class _StatusBadge extends StatelessWidget {
  final String status;

  const _StatusBadge({required this.status});

  bool get _isActive => status == "available";

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
      decoration: BoxDecoration(
        color: _isActive ? AppColors.successLight : AppColors.backgroundHome,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: _isActive
              ? AppColors.success.withOpacity(0.35)
              : AppColors.gray300,
        ),
      ),
      child: Text(
        _isActive
            ? AppLocalizations.of(context)!.technicianAvailable
            : AppLocalizations.of(context)!.technicianOffDuty,
        style: TextStyle(
          fontSize: 11.sp,
          fontWeight: FontWeight.w500,
          color: _isActive ? AppColors.statusCompletedText : AppColors.textTertiary,
        ),
      ),
    );
  }
}
// --- Assign Button ---

class _AssignButton extends StatelessWidget {
  final bool enabled;
  final VoidCallback onPressed;

  const _AssignButton({required this.enabled, required this.onPressed});

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      height: 52,
      child: ElevatedButton(
        onPressed: enabled ? onPressed : null,
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.primary,
          disabledBackgroundColor: AppColors.primary.withOpacity(0.5),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          elevation: 0,
        ),
        child: Text(
          AppLocalizations.of(context)!.assign_task,
          style: TextStyle(
            fontSize: 16.sp,
            fontWeight: FontWeight.w600,
            color: AppColors.white,
          ),
        ),
      ),
    );
  }
}
