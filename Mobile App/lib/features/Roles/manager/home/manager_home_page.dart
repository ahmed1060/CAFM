import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/reload_on_return.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/domain/entities/manager/manager_home_data.dart';
import 'package:tameer_client/features/Roles/manager/bloc/manager_bloc.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import 'package:tameer_client/core/utils/responsive.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/header_widget.dart';
import '../../../general_components/overlay_loading.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/action_card.dart';
import 'package:tameer_client/features/general_components/new_request_card.dart';
import 'package:tameer_client/features/general_components/report_incident_card.dart';

@RoutePage()
class ManagerHomePage extends StatefulWidget {
  const ManagerHomePage({super.key});

  @override
  State<ManagerHomePage> createState() => _ManagerHomePageState();
}

class _ManagerHomePageState extends State<ManagerHomePage> with ReloadOnReturn {
  final loading = LoadingOverlay();
  final managerBloc = getIt<ManagerBloc>();

  @override
  void initState() {
    super.initState();
    managerBloc.add(const GetHomeDataEvent());
  }

  @override
  void reload() => managerBloc.add(const GetHomeDataEvent());
  static const cardColor = AppColors.gray100;
  static const borderColor = AppColors.border;

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      lazy: false,
      create: (context) => managerBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        body: RefreshIndicator(
          onRefresh: () => managerBloc.refresh(
            (completion) => GetHomeDataEvent(refreshCompletion: completion),
          ),
          child: BlocConsumer<ManagerBloc, ManagerState>(
            listener: _listenToManagerBloc,
            bloc: managerBloc,
            buildWhen: (_, current) => current is HomeDataLoaded,
            builder: (context, state) {
              if (state is HomeDataLoaded) {
                return ResponsiveLayout.constrainTabletWidth(
                  context: context,
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    child: Column(
                      children: [
                        /// HEADER
                        HeaderWidget(height: 270),
                        Transform.translate(
                          offset: const Offset(0, -140),
                          child: _buildBody(context, state.data),
                        ),
                      ],
                    ),
                  ),
                );
              } else {
                return ListView(physics: const AlwaysScrollableScrollPhysics());
              }
            },
          ),
        ),
      ),
    );
  }

  _buildBody(BuildContext context, ManagerHomeData data) {
    return Padding(
      padding: const EdgeInsets.all(20.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          /// TOP STATS
          Row(
            children: [
              Expanded(
                child: StatCard(
                  title: AppLocalizations.of(context)!.total_assets,
                  value: '${data.totalAssets ?? 0}',
                ),
              ),
              SizedBox(width: 12),
              Expanded(
                child: StatCard(
                  title: AppLocalizations.of(context)!.active_ppms,
                  value: '${data.activePpms ?? 0}',
                ),
              ),
            ],
          ),

          const SizedBox(height: 12),

          /// MONTH CARD
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: cardColor,
              borderRadius: BorderRadius.circular(16),
              boxShadow: const [
                BoxShadow(
                  blurRadius: 10,
                  color: AppColors.gray200,
                  offset: Offset(0, 4),
                ),
              ],
            ),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        AppLocalizations.of(context)!.this_month,
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                      SizedBox(height: 4),
                      Text(
                        '${data.thisMonth ?? 0}',
                        style: TextStyle(
                          fontSize: 22.sp,
                          color: AppColors.success,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        AppLocalizations.of(context)!.pending,
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                      SizedBox(height: 4),
                      Text(
                        '${data.pending ?? 0}',
                        style: TextStyle(
                          fontSize: 22.sp,
                          color: AppColors.warning,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),

          /// GRID
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 14,
            mainAxisSpacing: 14,
            childAspectRatio: 1.2,
            children: [
              DashboardButton(
                title: AppLocalizations.of(context)!.dashboard,
                icon: Icons.show_chart,
                active: true,
                onTap: () {
                  context.router.push(const DashboardRoute());
                },
              ),
              DashboardButton(
                title: AppLocalizations.of(context)!.nav_assets,
                icon: Icons.inventory_2_outlined,
                onTap: () {
                  context.router.push(const AssetsRoute());
                },
              ),
              DashboardButton(
                title: AppLocalizations.of(context)!.ppm_plans,
                icon: Icons.description_outlined,
                onTap: () {
                  context.router.push(const PpmPlansRoute());
                },
              ),
              DashboardButton(
                title: AppLocalizations.of(context)!.nav_reports,
                icon: Icons.bar_chart_outlined,
                onTap: () {
                  context.router.push(const ReportsRoute());
                },
              ),
            ],
          ),

          const NewRequestSection(padding: EdgeInsets.only(top: 14)),
          const ReportIncidentSection(padding: EdgeInsets.only(top: 14)),

          // The site manager's app had no requests list (CC-35).
          if (context.read<AuthBloc>().user?.permissions?.contains(
                'corrective_requests.view_list',
              ) ??
              false)
            Padding(
              padding: const EdgeInsets.only(top: 14),
              child: ActionCard(
                icon: Icons.list_alt,
                color: AppColors.white,
                iconBackground: AppColors.primary,
                title: AppLocalizations.of(context)!.nav_requests,
                subtitle: AppLocalizations.of(context)!.requestsCardHint,
                onTap: () => context.router.push(const RequestsRoute()),
              ),
            ),

          const SizedBox(height: 20),

          /// RECENT ACTIVITY
          Text(
            AppLocalizations.of(context)!.recent_activity,
            style: TextStyle(fontSize: 16.sp, fontWeight: FontWeight.bold),
          ),
          SizedBox(height: 8),
          if (data.recentActivity?.isNotEmpty == true)
            ...data.recentActivity!.map<Widget>((RecentActivity item) {
              return Padding(
                padding: const EdgeInsets.only(bottom: 10.0),
                child: CardView(
                  child: Row(
                    children: [
                      CircleAvatar(
                        backgroundColor: AppColors.success.withOpacity(.15),
                        child: const Icon(Icons.check, color: AppColors.success),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${item.title}',
                              style: TextStyle(fontWeight: FontWeight.bold),
                            ),
                            SizedBox(height: 4),
                            Text(
                              item.detail ?? '',
                              style: TextStyle(color: AppColors.textSecondary),
                            ),
                            SizedBox(height: 4),
                            Text(
                              TimeDateHelper.cardTime(
                                item.createdAt,
                                AppLocalizations.of(context)!.localeName,
                              ),
                              style: TextStyle(color: AppColors.textSecondary),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              );
            }),

          const SizedBox(height: 20),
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

class StatCard extends StatelessWidget {
  final String title;
  final String value;

  const StatCard({super.key, required this.title, required this.value});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: _ManagerHomePageState.cardColor,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: TextStyle(color: AppColors.textSecondary)),
          const SizedBox(height: 6),
          Text(
            value,
            style: TextStyle(
              fontSize: 22.sp,
              fontWeight: FontWeight.bold,
              color: AppColors.primary,
            ),
          ),
        ],
      ),
    );
  }
}

class DashboardButton extends StatelessWidget {
  final String title;
  final IconData icon;
  final bool active;
  final Function onTap;

  const DashboardButton({
    super.key,
    required this.title,
    required this.icon,
    required this.onTap,
    this.active = false,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () => onTap(),
      child: Container(
        decoration: BoxDecoration(
          color: active
              ? AppColors.primary
              : _ManagerHomePageState.cardColor,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: _ManagerHomePageState.borderColor),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 34,
              color: active ? AppColors.white : AppColors.primary,
            ),
            const SizedBox(height: 10),
            Text(
              title,
              style: TextStyle(
                color: active
                    ? AppColors.white
                    : AppColors.primary,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
