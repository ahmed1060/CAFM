import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../orders/bloc/orders_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class TechnicianStatsPage extends StatefulWidget {
  const TechnicianStatsPage({super.key});

  @override
  State<TechnicianStatsPage> createState() => _TechnicianStatsPageState();
}

class _TechnicianStatsPageState extends State<TechnicianStatsPage> {
  final loading = LoadingOverlay();
  final ordersBloc = getIt<OrdersBloc>();

  @override
  void initState() {
    super.initState();
    ordersBloc.add(const GetPerformanceEvent());
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => ordersBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        appBar: AppBar(
          elevation: 0,
          centerTitle: false,
          backgroundColor: AppColors.scaffoldBackground,
          title: Text(
            AppLocalizations.of(context)!.performance_statistics,
            style: TextStyle(color: AppColors.textPrimary),
          ),
        ),
        body: BlocConsumer<OrdersBloc, OrdersState>(
          listener: _listenToOrdersBloc,
          buildWhen: (previous, current) => current is GetPerformanceLoaded,
          builder: (context, state) {
            final performance = state is GetPerformanceLoaded
                ? state.technicianPerformance
                : null;
            final thisMonth = performance?.thisMonth;
            final tasksByType = performance?.tasksByType;
            final recentCompletions = performance?.recentCompletions;

            return RefreshIndicator(
              onRefresh: ordersBloc.refreshPerformance,
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(16),
                children: [
                  if (thisMonth != null) MonthlyStatsCard(thisMonth: thisMonth),
                  const SizedBox(height: 16),
                  if (tasksByType != null)
                    TaskTypeCard(tasksByType: tasksByType),
                  const SizedBox(height: 16),
                  if (recentCompletions != null && recentCompletions.isNotEmpty)
                    RecentCompletionCard(recentCompletions: recentCompletions),
                ],
              ),
            );
          },
        ),
      ),
    );
  }

  void _listenToOrdersBloc(BuildContext context, OrdersState state) {
    if (state is OrdersLoadingState) {
      loading.show(context);
    } else if (state is OrdersFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is OrdersErrorState) {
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

class MonthlyStatsCard extends StatelessWidget {
  final ThisMonth thisMonth;

  const MonthlyStatsCard({super.key, required this.thisMonth});

  @override
  Widget build(BuildContext context) {
    return Card(
      color: AppColors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context)!.this_month,
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16.sp),
            ),
            const SizedBox(height: 16),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                StatItem(
                  title: AppLocalizations.of(context)!.total_tasks,
                  value: '${thisMonth.totalTasks}',
                ),
                StatItem(
                  title: AppLocalizations.of(context)!.completed,
                  value: '${thisMonth.completed}',
                  color: AppColors.success,
                ),
                StatItem(
                  title: AppLocalizations.of(context)!.avg_time,
                  value: AppLocalizations.of(context)!.hoursShort('${thisMonth.avgTimeHours ?? 0}'),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class StatItem extends StatelessWidget {
  final String title;
  final String value;
  final Color? color;

  const StatItem({
    super.key,
    required this.title,
    required this.value,
    this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(title, style: TextStyle(color: AppColors.textSecondary)),
        const SizedBox(height: 6),
        Text(
          value,
          style: TextStyle(
            fontSize: 22.sp,
            fontWeight: FontWeight.bold,
            color: color,
          ),
        ),
      ],
    );
  }
}

class TaskTypeCard extends StatelessWidget {
  final TasksByType tasksByType;

  const TaskTypeCard({super.key, required this.tasksByType});

  /// The part of all the tasks that [count] is.
  double _share(int? count) {
    final all = (tasksByType.ppm ?? 0) + (tasksByType.corrective ?? 0);
    return all == 0 ? 0 : (count ?? 0) / all;
  }

  @override
  Widget build(BuildContext context) {
    return Card(
      color: AppColors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context)!.tasks_by_type,
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16.sp),
            ),
            const SizedBox(height: 20),
            TaskProgress(
              title: AppLocalizations.of(context)!.ppm,
              value: '${tasksByType.ppm ?? 0}',
              percent: _share(tasksByType.ppm),
              color: AppColors.secondary,
            ),
            const SizedBox(height: 12),
            TaskProgress(
              title: AppLocalizations.of(context)!.corrective,
              value: '${tasksByType.corrective ?? 0}',
              percent: _share(tasksByType.corrective),
              color: AppColors.warning,
            ),
          ],
        ),
      ),
    );
  }
}

class TaskProgress extends StatelessWidget {
  final String title;
  final String value;
  final double percent;
  final Color color;

  const TaskProgress({
    super.key,
    required this.title,
    required this.value,
    required this.percent,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Row(
          children: [
            Expanded(child: Text(title)),
            Text(value.toString()),
          ],
        ),
        const SizedBox(height: 6),
        ClipRRect(
          borderRadius: BorderRadius.circular(8),
          child: LinearProgressIndicator(
            value: percent,
            color: color,
            backgroundColor: AppColors.progressBackground,
            minHeight: 6,
          ),
        ),
      ],
    );
  }
}

class RecentCompletionCard extends StatelessWidget {
  final List<CompletedOrder> recentCompletions;

  const RecentCompletionCard({super.key, required this.recentCompletions});

  @override
  Widget build(BuildContext context) {
    return Card(
      color: AppColors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context)!.recent_completions,
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16.sp),
            ),
            const SizedBox(height: 16),
            ...recentCompletions.map(
              (order) => CompletionItem(
                title: order.assetName ?? '',
                code: order.woNumber ?? '',
                date: TimeDateHelper.cardDate(order.completedDate, AppLocalizations.of(context)!.localeName),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class CompletionItem extends StatelessWidget {
  final String title;
  final String code;
  final String date;

  const CompletionItem({
    super.key,
    required this.title,
    required this.code,
    required this.date,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: TextStyle(fontWeight: FontWeight.w600)),
                Text(code, style: TextStyle(color: AppColors.textSecondary)),
              ],
            ),
          ),
          Text(date, style: TextStyle(color: AppColors.textSecondary)),
        ],
      ),
    );
  }
}
