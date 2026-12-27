import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/reload_on_return.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_home_response.dart';
import 'package:tameer_client/domain/entities/tasks/tasks_response.dart';
import 'package:tameer_client/features/Roles/supervisor/tasks/bloc/tasks_bloc.dart';
import 'package:tameer_client/features/app/bloc/app_bloc.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';
import 'package:tameer_client/l10n/app_localizations_ar.dart';

import '../../../../core/di/injection_container.dart';
import '../../../../l10n/app_localizations.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/features/general_components/report_incident_card.dart';

@RoutePage()
class SupervisorHomePage extends StatefulWidget {
  const SupervisorHomePage({super.key});

  @override
  State<SupervisorHomePage> createState() => _SupervisorHomePageState();
}

class _SupervisorHomePageState extends State<SupervisorHomePage> with ReloadOnReturn {
  final loading = LoadingOverlay();
  final tasksBloc = getIt<TasksBloc>();

  @override
  void initState() {
    super.initState();
    tasksBloc.add(const GetHomeDataEvent());
  }

  @override
  void reload() => tasksBloc.add(const GetHomeDataEvent());

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => tasksBloc,
      lazy: false,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        body: RefreshIndicator(
          onRefresh: tasksBloc.refreshHome,
          child: BlocConsumer<TasksBloc, TasksState>(
            buildWhen: (_, state) => state is HomeDataLoaded,
            listener: _listenToTasksBloc,
            bloc: tasksBloc,
            builder: (context, state) {
              if (state is HomeDataLoaded) {
                return _buildPageContent(context, state.data);
              } else {
                return const SingleChildScrollView(
                  physics: AlwaysScrollableScrollPhysics(),
                );
              }
            },
          ),
        ),
      ),
    );
  }

  _buildPageContent(BuildContext context, SupervisorHomeResponse data) {
    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _Header(
            teamCount: data.teamMembersCount ?? 0,
            tasksCount: data.openTasksCount ?? 0,
          ),
          const SizedBox(height: 20),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _StatRow(homeResponse: data),
                const SizedBox(height: 20),
                _PrimaryActions(),
                const SizedBox(height: 12),
                _SecondaryActions(),
                const ReportIncidentSection(padding: EdgeInsets.only(top: 12)),
                const SizedBox(height: 24),
                Text(
                  AppLocalizations.of(context)!.unassigned_tasks,
                  style: TextStyle(
                    fontSize: 16.sp,
                    fontWeight: FontWeight.w700,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 12),
                if (data.unassignedTasks?.isNotEmpty == true)
                  ...data.unassignedTasks!.map(
                    (t) => _UnassignedTaskCard(task: t),
                  ),
                const SizedBox(height: 24),
              ],
            ),
          ),
        ],
      ),
    );
  }

  void _listenToTasksBloc(BuildContext context, TasksState state) {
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
    super.dispose();
  }
}

// --- Header ---

class _Header extends StatelessWidget {
  final int teamCount;
  final int tasksCount;

  const _Header({super.key, required this.teamCount, required this.tasksCount});

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(20, 56, 20, 24),
      decoration: const BoxDecoration(
        color: AppColors.primary,
        borderRadius: BorderRadius.only(
          bottomLeft: Radius.circular(0),
          bottomRight: Radius.circular(0),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              // Avatar
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: AppColors.white.withOpacity(0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.people_outline,
                  color: AppColors.white,
                  size: 24,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      user?.role?.getName(context) ?? '',
                      style: TextStyle(
                        fontSize: 17.sp,
                        fontWeight: FontWeight.w700,
                        color: AppColors.white,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      user?.fullName ?? '',
                      style: TextStyle(
                        fontSize: 13.sp,
                        color: AppColors.white.withOpacity(0.7),
                      ),
                    ),
                  ],
                ),
              ),
              // Bell icon
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: AppColors.white.withOpacity(0.15),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(
                  Icons.notifications_outlined,
                  color: AppColors.white,
                  size: 22,
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          // Stat cards inside header
          Row(
            children: [
              Expanded(
                child: _HeaderStatCard(
                  icon: Icons.people_outline,
                  label: AppLocalizations.of(context)!.team_members,
                  value: '$teamCount',
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _HeaderStatCard(
                  icon: Icons.assignment_outlined,
                  label: AppLocalizations.of(context)!.open_tasks,
                  value: '$tasksCount',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _HeaderStatCard extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _HeaderStatCard({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.accent,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: AppColors.white, size: 18),
              const SizedBox(width: 8),
              Text(
                label,
                style: TextStyle(
                  fontSize: 13.sp,
                  color: AppColors.white,
                  fontWeight: FontWeight.w400,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            value,
            style: TextStyle(
              fontSize: 28.sp,
              fontWeight: FontWeight.w700,
              color: AppColors.white,
            ),
          ),
        ],
      ),
    );
  }
}

// --- Stat Row (Pending / Done) ---

class _StatRow extends StatelessWidget {
  final SupervisorHomeResponse homeResponse;

  const _StatRow({super.key, required this.homeResponse});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: _StatCard(
            icon: Icons.assignment_outlined,
            iconColor: AppColors.secondary,
            iconBg: AppColors.secondarySurface,
            label: AppLocalizations.of(context)!.pending,
            value: '${homeResponse.pendingCount}',
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _StatCard(
            icon: Icons.check_circle_outline,
            iconColor: AppColors.primaryLight,
            iconBg: AppColors.primarySurface,
            label: AppLocalizations.of(context)!.done,
            value: '${homeResponse.doneCount}',
          ),
        ),
      ],
    );
  }
}

class _StatCard extends StatelessWidget {
  final IconData icon;
  final Color iconColor;
  final Color iconBg;
  final String label;
  final String value;

  const _StatCard({
    required this.icon,
    required this.iconColor,
    required this.iconBg,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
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
          Row(
            children: [
              Container(
                width: 30,
                height: 30,
                decoration: BoxDecoration(
                  color: iconBg,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(icon, color: iconColor, size: 17),
              ),
              const SizedBox(width: 8),
              Text(
                label,
                style: TextStyle(fontSize: 13.sp, color: AppColors.textSecondary),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            value,
            style: TextStyle(
              fontSize: 28.sp,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }
}

// --- Primary Action Tiles (Assign Task / Team Status) ---

class _PrimaryActions extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: _PrimaryActionTile(
            icon: Icons.person_add_outlined,
            label: AppLocalizations.of(context)!.assign_task,
            onTap: () {
              context.router.push(const TasksRoute());
            },
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _PrimaryActionTile(
            icon: Icons.people_outline,
            label: AppLocalizations.of(context)!.team_status,
            onTap: () {
              context.router.push(const TeamsRoute());
            },
          ),
        ),
      ],
    );
  }
}

class _PrimaryActionTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback onTap;

  const _PrimaryActionTile({
    required this.icon,
    required this.label,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        height: 110,
        decoration: BoxDecoration(
          color: AppColors.primary,
          borderRadius: BorderRadius.circular(16),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 48,
              height: 48,
              decoration: BoxDecoration(
                color: AppColors.white.withOpacity(0.18),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(icon, color: AppColors.white, size: 26),
            ),
            const SizedBox(height: 10),
            Text(
              label,
              style: TextStyle(
                fontSize: 15.sp,
                fontWeight: FontWeight.w600,
                color: AppColors.white,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// --- Secondary Action Tiles (Dashboard / Reports) ---

class _SecondaryActions extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: _SecondaryActionTile(
            icon: Icons.bar_chart_outlined,
            label: AppLocalizations.of(context)!.dashboard,
            onTap: () {
              context.router.push(const DashboardRoute());
            },
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _SecondaryActionTile(
            icon: Icons.description_outlined,
            label: AppLocalizations.of(context)!.nav_reports,
            onTap: () {
              context.router.push(const SupervisroAnalyticsRoute());
            },
          ),
        ),
      ],
    );
  }
}

class _SecondaryActionTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback onTap;

  const _SecondaryActionTile({
    required this.icon,
    required this.label,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        height: 100,
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(16),
          boxShadow: [
            BoxShadow(
              color: AppColors.textPrimary.withOpacity(0.05),
              blurRadius: 8,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: AppColors.primarySurface,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(icon, color: AppColors.primaryLight, size: 24),
            ),
            const SizedBox(height: 8),
            Text(
              label,
              style: TextStyle(
                fontSize: 13.sp,
                fontWeight: FontWeight.w500,
                color: AppColors.textPrimary,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// --- Unassigned Task Card ---

class _UnassignedTaskCard extends StatelessWidget {
  final UnassignedTasks task;

  const _UnassignedTaskCard({required this.task});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () {
        context.router.push(AssignTaskRoute(taskId: task.id ?? 0));
      },
      child: Container(
        width: double.infinity,
        margin: const EdgeInsets.symmetric(vertical: 5),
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
                PriorityShip(priority: task.priority?.value ?? 0),
              ],
            ),
            const SizedBox(height: 4),
            // Task ID + site
            Text(
              '${task.code} • ${task.site?.name?.getName(context)}',
              style: TextStyle(fontSize: 11.sp, color: AppColors.textSecondary),
            ),
            const SizedBox(height: 10),
            // Status row
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.priorityHighBg,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: AppColors.warning.withOpacity(0.3),
                    ),
                  ),
                  child: Text(
                    task.status ?? '',
                    style: TextStyle(
                      fontSize: 11.sp,
                      fontWeight: FontWeight.w500,
                      color: AppColors.priorityHighText,
                    ),
                  ),
                ),
                Text(
                  AppLocalizations.of(context)!.unassigned,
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
