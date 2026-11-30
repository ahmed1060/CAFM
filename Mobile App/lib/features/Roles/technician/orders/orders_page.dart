import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/order_list_widget.dart';
import 'package:tameer_client/features/general_components/overlay_loading.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../l10n/app_localizations.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/app_filter_chip.dart';
import 'components/order_card.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class OrdersPage extends StatefulWidget {
  const OrdersPage({super.key});

  @override
  State<OrdersPage> createState() => _OrdersPageState();
}

class _OrdersPageState extends State<OrdersPage> {
  final loading = LoadingOverlay();
  final ordersBloc = getIt<OrdersBloc>();
  int selectedTab = 0;

  final tabs = [];

  @override
  Widget build(BuildContext context) {
    tabs.clear();
    tabs.add(AppLocalizations.of(context)!.all);
    tabs.add(AppLocalizations.of(context)!.ppm);
    tabs.add(AppLocalizations.of(context)!.corrective);
    if (selectedTab != 0) {
      ordersBloc.add(GetOrdersEvent(id: selectedTab));
    } else {
      ordersBloc.add(const GetOrdersEvent());
    }
    return BlocProvider(
      create: (context) => ordersBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        appBar: AppBar(
          centerTitle: false,
          backgroundColor: AppColors.scaffoldBackground,
          title: Text(
            AppLocalizations.of(context)!.nav_orders,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.textSecondary,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
            ),
          ),
        ),
        body: _buildBody(context),
      ),
    );
  }

  Widget _buildBody(BuildContext context) {
    return BlocListener<OrdersBloc, OrdersState>(
      bloc: ordersBloc,
      listener: _listenToOrdersBloc,
      child: Column(
        children: [
          const Divider(color: AppColors.gray200),

          /// Tabs
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            child: SizedBox(
              height: 40,
              child: ListView.builder(
                itemCount: tabs.length,
                scrollDirection: Axis.horizontal,
                itemBuilder: (context, index) {
                  return Padding(
                    padding: const EdgeInsets.only(right: 10),
                    child: AppFilterChip(
                      label: tabs[index],
                      isSelected: selectedTab == index,
                      onTap: () {
                        setState(() {
                          selectedTab = index;
                        });
                      },
                    ),
                  );
                },
              ),
            ),
          ),

          /// Orders List
          const Expanded(child: OrderListWidget()),
        ],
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
