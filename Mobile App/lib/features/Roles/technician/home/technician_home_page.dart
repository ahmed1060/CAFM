import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/features/Roles/technician/home/components/home_buttons.dart';
import 'package:tameer_client/features/Roles/technician/home/components/home_header.dart';
import 'package:tameer_client/features/Roles/technician/home/components/offline_failures_banner.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/order_card.dart';
import 'package:tameer_client/features/general_components/new_request_card.dart';
import 'package:tameer_client/features/general_components/report_incident_card.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../orders/bloc/orders_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/routes/reload_on_return.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import 'package:tameer_client/core/utils/responsive.dart';

@RoutePage()
class TechnicianHomePage extends StatefulWidget {
  const TechnicianHomePage({super.key});

  @override
  State<TechnicianHomePage> createState() => _TechnicianHomePageState();
}

class _TechnicianHomePageState extends State<TechnicianHomePage>
    with ReloadOnReturn {
  final loading = LoadingOverlay();
  final ordersBloc = getIt<OrdersBloc>();

  @override
  void initState() {
    super.initState();
    ordersBloc.add(const GetTechnicianStatsEvent());
  }

  @override
  void reload() => ordersBloc.add(const GetTechnicianStatsEvent());

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      lazy: false,
      create: (context) => ordersBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        body: _buildPageBody(context),
      ),
    );
  }

  Widget _buildPageBody(BuildContext context) {
    return BlocConsumer<OrdersBloc, OrdersState>(
      listener: _listenToOrdersBloc,
      buildWhen: (previous, current) => current is TechnicianStatsLoaded,
      bloc: ordersBloc,
      builder: (context, state) {
        final stats = state is TechnicianStatsLoaded ? state.stats : null;
        return ResponsiveLayout.constrainTabletWidth(
          context: context,
          child: Column(
            children: [
              if (stats != null) HomeHeader(technicianStats: stats),
              const OfflineFailuresBanner(),
              Expanded(
                child: RefreshIndicator(
                  onRefresh: ordersBloc.refreshTechnicianStats,
                  child: ListView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: EdgeInsets.fromLTRB(
                      AppSpacing.pageHorizontal(context),
                      24.h,
                      AppSpacing.pageHorizontal(context),
                      24.h,
                    ),
                    children: [
                      if (stats != null) ...[
                        const HomeButtons(),
                        SizedBox(height: AppSpacing.sectionGap(context)),
                        // Closed for a technician unless the Roles screen opens it (CC-34).
                        NewRequestSection(
                          padding: EdgeInsets.only(
                            bottom: AppSpacing.listItemGap(context),
                          ),
                        ),
                        // Every role can report an incident (IC-21); the server says so here.
                        if (stats.canReportIncidents == true) ...[
                          const ReportIncidentCard(),
                          SizedBox(height: AppSpacing.listItemGap(context)),
                        ],
                        Text(
                          AppLocalizations.of(context)!.assigned_tasks,
                          style: AppTypography.h3(),
                        ),
                        SizedBox(height: AppSpacing.listItemGap(context)),
                        ...(stats.recentOrders ?? const <Order>[]).map(
                          (order) => OrderCard(order: order),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ],
          ),
        );
      },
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
