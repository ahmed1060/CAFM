import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/manager/manager_dashboard_response.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../core/di/injection_container.dart';
import '../Roles/manager/bloc/manager_bloc.dart';
import '../general_components/alert_messages.dart';
import '../general_components/overlay_loading.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

@RoutePage()
class DashboardPage extends StatefulWidget {
  const DashboardPage({super.key});

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  final loading = LoadingOverlay();
  final managerBloc = getIt<ManagerBloc>();

  @override
  void initState() {
    super.initState();
    managerBloc.add(const GetDashboardEvent());
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => managerBloc,
      child: Scaffold(
        backgroundColor: AppColors.lightGrey,
        appBar: AppBar(
          elevation: 0,
          backgroundColor: AppColors.white,
          title: Text(
            AppLocalizations.of(context)!.dashboard,
            style: TextStyle(
              color: AppColors.textPrimary,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        body: BlocConsumer<ManagerBloc, ManagerState>(
          listener: _listenToManagerBloc,
          bloc: managerBloc,
          builder: (context, state) {
            if (state is ManagerDashboardState) {
              return _buildPageContent(context,state.dashboard);
            } else {
              return const SizedBox.shrink();
            }
          },
        ),
      ),
    );
  }

  _buildPageContent(BuildContext context, ManagerDashboardResponse dashboard) {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          if (dashboard.kpis != null)
            OperationsOverviewCard(kpis: dashboard.kpis!),
          const SizedBox(height: 16),
          if (dashboard.charts?.trends?.isNotEmpty == true)
            MonthlyTrendsCard(list: dashboard.charts?.trends ?? []),
          const SizedBox(height: 16),
          if (dashboard.charts != null && dashboard.charts?.source != null)
            SitePerformanceCard(source: dashboard.charts!.source!),
        ],
      ),
    );
  }

  void _listenToManagerBloc(BuildContext context, ManagerState state) {
    if (state is ManagerLoadingState) {
      loading.show(context);
    } else if (state is ManagerFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is ManagerErrorState) {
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

class OperationsOverviewCard extends StatelessWidget {
  final Kpis kpis;

  const OperationsOverviewCard({super.key, required this.kpis});

  @override
  Widget build(BuildContext context) {
    return _card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            AppLocalizations.of(context)!.operationsOverview,
            style: TextStyle(fontSize: 16.sp, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 20),
          Row(
            children: [
              Expanded(
                child: _stat(
                  AppLocalizations.of(context)!.pending,
                  '${(kpis.activeUsers ?? 0) + (kpis.openCorrectivePending ?? 0)}',
                  AppColors.textPrimary,
                ),
              ),
              Expanded(
                child: _stat(
                  AppLocalizations.of(context)!.completed_this_month,
                  '${kpis.completedThisMonth}',
                  AppColors.success,
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          Row(
            children: [
              Expanded(
                child: _stat(
                  AppLocalizations.of(context)!.activeAssets,
                  '${kpis.activeAssets}',
                  AppColors.secondary,
                ),
              ),
              Expanded(
                child: _stat(
                  AppLocalizations.of(context)!.activeUsers,
                  '${kpis.activeUsers}',
                  AppColors.warning,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class MonthlyTrendsCard extends StatelessWidget {
  final List<SlaComplianceTrend> list;

  const MonthlyTrendsCard({super.key, required this.list});

  @override
  Widget build(BuildContext context) {
    return _card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            AppLocalizations.of(context)!.monthlyTrends,
            style: TextStyle(fontSize: 16.sp, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 16),
          ...list.map<Widget>(
            (item) => _monthProgress(
              item.month ?? '',
              '${item.compliant}/${item.total}',
              (item.percent ?? 0) / 100,
            ),
          ),
        ],
      ),
    );
  }
}

class SitePerformanceCard extends StatelessWidget {
  final Source source;

  const SitePerformanceCard({super.key, required this.source});

  @override
  Widget build(BuildContext context) {
    return _card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            AppLocalizations.of(context)!.site_performance,
            style: TextStyle(fontSize: 16.sp, fontWeight: FontWeight.w600),
          ),
          const SizedBox(height: 16),
          _siteItem(
            AppLocalizations.of(context)!.ppm,
            "${source.ppm?.count} ${AppLocalizations.of(context)!.nav_tasks}",
            (source.ppm?.percentage ?? 0) / 100,
          ),
          const SizedBox(height: 12),
          _siteItem(
            AppLocalizations.of(context)!.corrective,
            "${source.cm?.count} ${AppLocalizations.of(context)!.nav_tasks}",
            (source.cm?.percentage ?? 0) / 100,
          ),
        ],
      ),
    );
  }
}

class _siteItem extends StatelessWidget {
  final String title;
  final String tasks;
  final double progress;

  const _siteItem(this.title, this.tasks, this.progress);

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.border),
        color: AppColors.white,
      ),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 15.sp,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      tasks,
                      style: TextStyle(
                        color: AppColors.textSecondary,
                        fontSize: 11.sp,
                      ),
                    ),
                  ],
                ),
              ),
              Text(
                "${(progress * 100).toInt()}%",
                style: TextStyle(
                  color: AppColors.success,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 8,
              backgroundColor: AppColors.border,
              valueColor: const AlwaysStoppedAnimation<Color>(
                AppColors.success,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _monthProgress extends StatelessWidget {
  final String month;
  final String value;
  final double progress;

  const _monthProgress(this.month, this.value, this.progress);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(child: Text(month)),
              Text(
                value,
                style: TextStyle(color: AppColors.textSecondary, fontSize: 11.sp),
              ),
            ],
          ),
          const SizedBox(height: 6),
          ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 8,
              backgroundColor: AppColors.border,
              valueColor: const AlwaysStoppedAnimation<Color>(
                AppColors.primaryDark,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _stat extends StatelessWidget {
  final String title;
  final String value;
  final Color color;

  const _stat(this.title, this.value, this.color);

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: TextStyle(color: AppColors.textSecondary, fontSize: 13.sp),
        ),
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

Widget _card({required Widget child}) {
  return Container(
    width: double.infinity,
    padding: const EdgeInsets.all(16),
    decoration: BoxDecoration(
      color: AppColors.white,
      borderRadius: BorderRadius.circular(14),
      border: Border.all(color: AppColors.border),
      boxShadow: [
        BoxShadow(
          color: AppColors.textPrimary.withOpacity(.04),
          blurRadius: 6,
          offset: const Offset(0, 2),
        ),
      ],
    ),
    child: child,
  );
}
