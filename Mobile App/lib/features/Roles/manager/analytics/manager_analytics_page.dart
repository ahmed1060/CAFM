import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/manager/manager_analytices_response.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../bloc/manager_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class ManagerAnalyticsPage extends StatefulWidget {
  const ManagerAnalyticsPage({super.key});

  @override
  State<ManagerAnalyticsPage> createState() => _ManagerAnalyticsPageState();
}

class _ManagerAnalyticsPageState extends State<ManagerAnalyticsPage> {
  final loading = LoadingOverlay();
  final managerBloc = getIt<ManagerBloc>();

  @override
  void initState() {
    super.initState();
    managerBloc.add(const GetAnalyticsEvent());
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      lazy: false,
      create: (context) => managerBloc,
      child: Scaffold(
        backgroundColor: AppColors.lightGrey,
        appBar: AppBar(
          elevation: 0,
          backgroundColor: AppColors.white,
          title: Text(
            AppLocalizations.of(context)!.nav_analytics,
            style: TextStyle(
              color: AppColors.textPrimary,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        body: RefreshIndicator(
          onRefresh: () => managerBloc.refresh(
            (completion) => GetAnalyticsEvent(refreshCompletion: completion),
          ),
          child: BlocConsumer<ManagerBloc, ManagerState>(
            listener: _listenToManagerBloc,
            bloc: managerBloc,
            buildWhen: (_, current) => current is AnalyticsLoadedState,
            builder: (context, state) {
              if (state is AnalyticsLoadedState) {
                return _buildPageContent(context, state.analyticesResponse);
              } else {
                return ListView(physics: const AlwaysScrollableScrollPhysics());
              }
            },
          ),
        ),
      ),
    );
  }

  _buildPageContent(
    BuildContext context,
    ManagerAnalyticesResponse analyticesResponse,
  ) {
    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          /// YEAR TO DATE CARD
          _card(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  AppLocalizations.of(context)!.year_to_date,
                  style: TextStyle(
                    fontSize: 16.sp,
                    fontWeight: FontWeight.w600,
                    color: AppColors.darkText,
                  ),
                ),
                const SizedBox(height: 20),
                Row(
                  children: [
                    _statItem(
                      AppLocalizations.of(context)!.total_tasks,
                      '${analyticesResponse.totalTasks}',
                      AppColors.textPrimary,
                    ),
                    _statItem(
                      AppLocalizations.of(context)!.completion_rate,
                      '${analyticesResponse.completionRate}%',
                      AppColors.success,
                    ),
                  ],
                ),
                const SizedBox(height: 20),
                Row(
                  children: [
                    _statItem(
                      AppLocalizations.of(context)!.avg_response,
                      "${analyticesResponse.avgResponse}h",
                      AppColors.secondary,
                    ),
                    _statItem(
                      AppLocalizations.of(context)!.uptime,
                      "0%",
                      AppColors.success,
                    ),
                  ],
                ),
              ],
            ),
          ),

          const SizedBox(height: 16),

          /// WORK DISTRIBUTION
          _card(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  AppLocalizations.of(context)!.work_distribution,
                  style: TextStyle(
                    fontSize: 16.sp,
                    fontWeight: FontWeight.w600,
                    color: AppColors.darkText,
                  ),
                ),

                const SizedBox(height: 16),

                _progressItem(
                  AppLocalizations.of(context)!.preventive_maintenance,
                  "${analyticesResponse.workDistribution?.ppm?.count ?? 0} (${analyticesResponse.workDistribution?.ppm?.percentage ?? 0}%)",
                  (analyticesResponse.workDistribution?.ppm?.percentage??0)/100,
                  AppColors.secondary,
                ),

                _progressItem(
                  AppLocalizations.of(context)!.corrective_maintenance,
                  "${analyticesResponse.workDistribution?.correctiveMaintenance?.count ?? 0} (${analyticesResponse.workDistribution?.correctiveMaintenance?.percentage ?? 0}%)",
                  (analyticesResponse.workDistribution?.correctiveMaintenance?.percentage??0)/100,
                  AppColors.warning,
                ),

                _progressItem(
                  AppLocalizations.of(context)!.emergency,
                  "0 (0.0%)",
                  0.0,
                  AppColors.error,
                ),
              ],
            ),
          ),

          const SizedBox(height: 16),

          /// COST TRENDS
          _card(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                 Text(
                  AppLocalizations.of(context)!.cost_trends,
                  style: TextStyle(
                    fontSize: 16.sp,
                    fontWeight: FontWeight.w600,
                    color: AppColors.darkText,
                  ),
                ),

                const SizedBox(height: 16),

                _progressItem(
                  AppLocalizations.of(context)!.labor,
                  AppLocalizations.of(context)!.eGP(0.0),
                  0.0,
                  AppColors.primary,
                ),

                _progressItem(
                  AppLocalizations.of(context)!.parts_materials,
                  AppLocalizations.of(context)!.eGP(0.0),
                  0.0,
                  AppColors.textSecondary,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// CARD
  Widget _card({required Widget child}) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.borderGrey),
      ),
      child: child,
    );
  }

  /// STAT ITEM
  Widget _statItem(String title, String value, Color valueColor) {
    return Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: TextStyle(fontSize: 13.sp, color: AppColors.textGrey),
          ),
          const SizedBox(height: 6),
          Text(
            value,
            style: TextStyle(
              fontSize: 22.sp,
              fontWeight: FontWeight.bold,
              color: valueColor,
            ),
          ),
        ],
      ),
    );
  }

  /// PROGRESS ITEM
  Widget _progressItem(
    String title,
    String value,
    double progress,
    Color color,
  ) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                title,
                style: TextStyle(fontSize: 15.sp, color: AppColors.darkText),
              ),
              Text(
                value,
                style: TextStyle(fontSize: 15.sp, color: AppColors.textGrey),
              ),
            ],
          ),

          const SizedBox(height: 6),

          ClipRRect(
            borderRadius: BorderRadius.circular(10),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 8,
              backgroundColor: AppColors.progressBackground,
              valueColor: AlwaysStoppedAnimation(color),
            ),
          ),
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
