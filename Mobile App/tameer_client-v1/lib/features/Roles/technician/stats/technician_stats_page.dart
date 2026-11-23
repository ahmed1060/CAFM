import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../orders/bloc/orders_bloc.dart';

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
          leading: const Icon(Icons.arrow_back, color: Colors.black),
          title: Text(
            AppLocalizations.of(context)!.performance_statistics,
            style: const TextStyle(color: Colors.black),
          ),
        ),
        body: BlocConsumer<OrdersBloc, OrdersState>(
          listener: _listenToOrdersBloc,

          builder: (context, state) {
            if (state is GetPerformanceLoaded) {
              final thisMonth = state.technicianPerformance.thisMonth;
              final tasksByType = state.technicianPerformance.tasksByType;
              final recentCompletions =
                  state.technicianPerformance.recentCompletions;
              return ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  if (thisMonth != null) MonthlyStatsCard(thisMonth: thisMonth),
                  const SizedBox(height: 16),
                  if (tasksByType != null)
                    TaskTypeCard(tasksByType: tasksByType),
                  const SizedBox(height: 16),
                  if (recentCompletions?.isNotEmpty == true)
                    RecentCompletionCard(
                      recentCompletions: recentCompletions ?? [],
                    ),
                ],
              );
            } else {
              return const SizedBox.shrink();
            }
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
      color: Colors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context)!.this_month,
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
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
                  color: Colors.green,
                ),
                StatItem(
                  title: AppLocalizations.of(context)!.avg_time,
                  value: '${thisMonth.avgTimeHours}h',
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
        Text(title, style: const TextStyle(color: Colors.grey)),
        const SizedBox(height: 6),
        Text(
          value,
          style: TextStyle(
            fontSize: 24,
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

  @override
  Widget build(BuildContext context) {
    return Card(
      color: Colors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context)!.tasks_by_type,
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
            const SizedBox(height: 20),
            TaskProgress(
              title: AppLocalizations.of(context)!.ppm,
              value: '${tasksByType.ppm}',
              percent: 0.8,
              color: Colors.blue,
            ),
            const SizedBox(height: 12),
            TaskProgress(
              title: AppLocalizations.of(context)!.corrective,
              value: '${tasksByType.corrective}',
              percent: 0.5,
              color: Colors.orange,
            ),
            const SizedBox(height: 12),
            TaskProgress(
              title: AppLocalizations.of(context)!.emergency,
              value: '0',
              percent: 0.15,
              color: Colors.red,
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
            backgroundColor: Colors.grey.shade300,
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
      color: Colors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context)!.recent_completions,
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
            const SizedBox(height: 16),
            ...recentCompletions.map(
              (order) => CompletionItem(
                title: order.assetName ?? '',
                code: order.woNumber ?? '',
                date: order.completedDate ?? '',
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
                Text(
                  title,
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
                Text(code, style: const TextStyle(color: Colors.grey)),
              ],
            ),
          ),
          Text(date, style: const TextStyle(color: Colors.grey)),
        ],
      ),
    );
  }
}
