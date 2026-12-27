import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/features/Roles/technician/home/components/home_buttons.dart';
import 'package:tameer_client/features/Roles/technician/home/components/home_header.dart';
import 'package:tameer_client/features/Roles/technician/home/components/offline_failures_banner.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/order_card.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/card_view.dart';
import '../../../general_components/overlay_loading.dart';
import '../orders/bloc/orders_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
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

class _TechnicianHomePageState extends State<TechnicianHomePage> {
  final loading = LoadingOverlay();
  final ordersBloc = getIt<OrdersBloc>();
  RoutingController? _root;
  bool _covered = false;

  @override
  void initState() {
    super.initState();
    ordersBloc.add(const GetTechnicianStatsEvent());
  }

  /// Finishing or holding an order goes back to this same page, so it has to load again: it
  /// used to keep the old statuses until it was pulled down.
  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final root = AutoRouter.of(context).root;
    if (identical(root, _root)) return;
    _root?.removeListener(_onRouteChanged);
    _root = root..addListener(_onRouteChanged);
  }

  void _onRouteChanged() {
    final covered = (_root?.stackData.length ?? 1) > 1;
    if (_covered && !covered && mounted) {
      ordersBloc.add(const GetTechnicianStatsEvent());
    }
    _covered = covered;
  }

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
                        // By default technicians can't report incidents (DECISIONS, R1-R7).
                        if (stats.canReportIncidents == true) ...[
                          const _IncidentCard(),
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
    _root?.removeListener(_onRouteChanged);
    loading.hide();
    super.dispose();
  }
}

class _IncidentCard extends StatelessWidget {
  const _IncidentCard();

  @override
  Widget build(BuildContext context) {
    return CardView(
      elevation: 1,
      padding: EdgeInsets.zero,
      onTap: () {
        context.router.push(const CreateIncidentRoute());
      },
      child: Padding(
        padding: AppSpacing.cardPadding(context),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const CircleAvatar(
              backgroundColor: AppColors.secondarySurface,
              child: Icon(Icons.access_time, color: AppColors.secondary),
            ),
            SizedBox(width: AppSpacing.listItemGap(context)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    AppLocalizations.of(context)!.incident_report,
                    style: AppTypography.h4(),
                  ),
                  SizedBox(height: AppSpacing.inlineGap(context)),
                  Text(
                    AppLocalizations.of(context)!.create_incident_report,
                    style: AppTypography.meta(),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
