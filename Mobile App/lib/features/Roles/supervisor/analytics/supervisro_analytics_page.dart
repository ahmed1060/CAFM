import 'package:tameer_client/domain/entities/orders/order.dart' show specialtyText;
import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_analytics_response.dart';
import 'package:tameer_client/l10n/app_localizations.dart';
import 'package:tameer_client/l10n/app_localizations_ar.dart';

import '../../../../core/di/injection_container.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../tasks/bloc/tasks_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

@RoutePage()
class SupervisroAnalyticsPage extends StatefulWidget {
  const SupervisroAnalyticsPage({super.key});

  @override
  State<SupervisroAnalyticsPage> createState() =>
      _SupervisroAnalyticsPageState();
}

class MonthSummary {
  final int totalTasks;
  final int completed;
  final int successRate;
  final double avgTime;

  const MonthSummary({
    required this.totalTasks,
    required this.completed,
    required this.successRate,
    required this.avgTime,
  });
}

class TechnicianPerformance {
  final String name;
  final String role;
  final int totalTasks;
  final int onTime;
  final int delayed;

  const TechnicianPerformance({
    required this.name,
    required this.role,
    required this.totalTasks,
    required this.onTime,
    required this.delayed,
  });

  double get onTimeRatio => totalTasks == 0 ? 0 : onTime / totalTasks;
}

class _SupervisroAnalyticsPageState extends State<SupervisroAnalyticsPage> {
  final loading = LoadingOverlay();
  final tasksBloc = getIt<TasksBloc>();

  @override
  void initState() {
    super.initState();
    tasksBloc.add(const GetAnalyticsEvent());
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
            AppLocalizations.of(context)!.team_performance,
            style: TextStyle(
              fontSize: 18.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
        ),
        body: RefreshIndicator(
          onRefresh: tasksBloc.refreshAnalytics,
          child: BlocConsumer<TasksBloc, TasksState>(
            buildWhen: (_, state) => state is AnalyticsLoadedState,
            listener: _listenToTasksBloc,
            bloc: tasksBloc,
            builder: (context, state) {
              if (state is AnalyticsLoadedState) {
                return _buildPageContent(context, state.analyticsResponse);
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

  _buildPageContent(
    BuildContext context,
    SupervisorAnalyticsResponse analyticsResponse,
  ) {
    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const SizedBox(height: 8),
          if (analyticsResponse.summary != null)
            _ThisMonthCard(summary: analyticsResponse.summary!),
          const SizedBox(height: 16),
          _TeamPerformanceCard(technicians: analyticsResponse.team ?? []),
          const SizedBox(height: 24),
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

// --- This Month Card ---

class _ThisMonthCard extends StatelessWidget {
  final Summary summary;

  const _ThisMonthCard({required this.summary});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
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
          Text(
            AppLocalizations.of(context)!.this_month,
            style: TextStyle(
              fontSize: 15.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _StatItem(
                  label: AppLocalizations.of(context)!.total_tasks,
                  value: '${summary.totalTasks}',
                  valueColor: AppColors.textPrimary,
                ),
              ),
              Expanded(
                child: _StatItem(
                  label: AppLocalizations.of(context)!.completed,
                  value: '${summary.completedTasks}',
                  valueColor: AppColors.primaryLight,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _StatItem(
                  label: AppLocalizations.of(context)!.success_rate,
                  value: '${summary.successRate}%',
                  valueColor: AppColors.primaryLight,
                ),
              ),
              Expanded(
                child: _StatItem(
                  label: AppLocalizations.of(context)!.avg_time,
                  value: AppLocalizations.of(context)!.hoursShort('${summary.averageCompletionHours ?? 0}'),
                  valueColor: AppColors.textPrimary,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _StatItem extends StatelessWidget {
  final String label;
  final String value;
  final Color valueColor;

  const _StatItem({
    required this.label,
    required this.value,
    required this.valueColor,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: 11.sp, color: AppColors.textSecondary),
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: TextStyle(
            fontSize: 28.sp,
            fontWeight: FontWeight.w700,
            color: valueColor,
          ),
        ),
      ],
    );
  }
}

// --- Team Performance Card ---

class _TeamPerformanceCard extends StatelessWidget {
  final List<Team> technicians;

  const _TeamPerformanceCard({required this.technicians});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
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
          Text(
            AppLocalizations.of(context)!.team_performance,
            style: TextStyle(
              fontSize: 15.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
          const SizedBox(height: 16),
          ...List.generate(technicians.length, (index) {
            final isLast = index == technicians.length - 1;
            return Column(
              children: [
                _TechnicianRow(tech: technicians[index]),
                if (!isLast) ...[
                  const SizedBox(height: 16),
                  const Divider(height: 1, color: AppColors.gray100),
                  const SizedBox(height: 16),
                ],
              ],
            );
          }),
        ],
      ),
    );
  }
}

// --- Technician Row ---

class _TechnicianRow extends StatelessWidget {
  final Team tech;

  const _TechnicianRow({required this.tech});

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Name + task count
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              tech.fullName ?? '',
              style: TextStyle(
                fontSize: 15.sp,
                fontWeight: FontWeight.w600,
                color: AppColors.textPrimary,
              ),
            ),
            Text(
              '${tech.totalTasks} ${AppLocalizations.of(context)!.nav_tasks}',
              style: TextStyle(fontSize: 11.sp, color: AppColors.textSecondary),
            ),
          ],
        ),
        const SizedBox(height: 3),

        // Role
        Text(
          specialtyText(context, departments: tech.departments, fallback: tech.specialty?.getName(context)),
          style: TextStyle(fontSize: 11.sp, color: AppColors.textSecondary),
        ),
        const SizedBox(height: 8),

        // On Time / Delayed dots
        Row(
          children: [
            _DotLabel(
              color: AppColors.success,
              label:
                  '${AppLocalizations.of(context)!.on_time} ${tech.onTimeCount}',
            ),
            const SizedBox(width: 16),
            _DotLabel(
              color: AppColors.warning,
              label:
                  '${AppLocalizations.of(context)!.delayed} ${tech.delayedCount}',
            ),
          ],
        ),
        const SizedBox(height: 8),

        // Progress bar
        _SegmentedProgressBar(
          onTimeRatio: tech.totalTasks == 0
              ? 0
              : ((tech.onTimeCount ?? 0) / (tech.totalTasks ?? 1)),
          delayedRatio: tech.totalTasks == 0
              ? 0
              : (tech.delayedCount ?? 0) / (tech.totalTasks ?? 1),
        ),
      ],
    );
  }
}

class _DotLabel extends StatelessWidget {
  final Color color;
  final String label;

  const _DotLabel({required this.color, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(
          width: 8,
          height: 8,
          decoration: BoxDecoration(color: color, shape: BoxShape.circle),
        ),
        const SizedBox(width: 5),
        Text(
          label,
          style: TextStyle(fontSize: 11.sp, color: AppColors.textSecondary),
        ),
      ],
    );
  }
}

// --- Segmented Progress Bar ---

class _SegmentedProgressBar extends StatelessWidget {
  final double onTimeRatio;
  final double delayedRatio;

  const _SegmentedProgressBar({
    required this.onTimeRatio,
    required this.delayedRatio,
  });

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final totalWidth = constraints.maxWidth;
        final onTimeWidth = totalWidth * onTimeRatio;
        final delayedWidth = totalWidth * delayedRatio;
        const gap = 3.0;
        const barHeight = 7.0;

        return SizedBox(
          height: barHeight,
          child: Row(
            children: [
              // Green segment
              if (onTimeWidth > 0)
                Container(
                  width: onTimeWidth - (delayedRatio > 0 ? gap / 2 : 0),
                  height: barHeight,
                  decoration: BoxDecoration(
                    color: AppColors.success,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              if (onTimeWidth > 0 && delayedWidth > 0)
                const SizedBox(width: gap),
              // Orange segment
              if (delayedWidth > 0)
                Container(
                  width: delayedWidth - (onTimeRatio > 0 ? gap / 2 : 0),
                  height: barHeight,
                  decoration: BoxDecoration(
                    color: AppColors.warning,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
            ],
          ),
        );
      },
    );
  }
}
