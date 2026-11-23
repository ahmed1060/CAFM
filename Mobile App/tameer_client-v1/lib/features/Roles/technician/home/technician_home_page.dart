import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/features/Roles/technician/home/components/home_buttons.dart';
import 'package:tameer_client/features/Roles/technician/home/components/home_header.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/order_card.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/card_view.dart';
import '../../../general_components/overlay_loading.dart';
import '../orders/bloc/orders_bloc.dart';

@RoutePage()
class TechnicianHomePage extends StatefulWidget {
  const TechnicianHomePage({super.key});

  @override
  State<TechnicianHomePage> createState() => _TechnicianHomePageState();
}

class _TechnicianHomePageState extends State<TechnicianHomePage> {
  final loading = LoadingOverlay();
  final ordersBloc = getIt<OrdersBloc>();

  @override
  void initState() {
    super.initState();
    ordersBloc.add(const GetTechnicianStatsEvent());
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => ordersBloc,
      child: Scaffold(
        backgroundColor: Colors.white,
        body: _buildPageBody(context),
      ),
    );
  }

  Widget _buildPageBody(BuildContext context) {
    return BlocConsumer<OrdersBloc, OrdersState>(
      listener: _listenToOrdersBloc,
      bloc: ordersBloc,
      builder: (context, state) {
        if (state is TechnicianStatsLoaded) {
          return Column(
            children: [
              HomeHeader(technicianStats: state.stats),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    const HomeButtons(),
                    const SizedBox(height: 16),
                    const _IncidentCard(),
                    const SizedBox(height: 20),
                    Text(
                      AppLocalizations.of(context)!.assigned_tasks,
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 10),
                    ...state.stats.recentOrders!.map<OrderCard>(
                      (order) => OrderCard(order: order),
                    ),
                  ],
                ),
              ),
            ],
          );
        } else {
          return const SizedBox.shrink();
        }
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

class _IncidentCard extends StatelessWidget {
  const _IncidentCard();

  @override
  Widget build(BuildContext context) {
    return CardView(
      elevation: 1,
      onTap: () {
        context.router.push(const CreateIncidentRoute());
      },
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            const CircleAvatar(
              backgroundColor: Color(0xffe6eef7),
              child: Icon(Icons.access_time, color: Colors.blue),
            ),
            const SizedBox(width: 12),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  AppLocalizations.of(context)!.incident_report,
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
                Text(
                  AppLocalizations.of(context)!.create_incident_report,
                  style: const TextStyle(color: Colors.grey),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
