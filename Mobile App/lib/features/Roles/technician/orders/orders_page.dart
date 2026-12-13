import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/order_list_widget.dart';
import 'package:tameer_client/features/general_components/overlay_loading.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../l10n/app_localizations.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/app_filter_chip.dart';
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
  final _ordersByType = <int?, List<Order>>{};
  int selectedTab = 0;

  int? get _selectedWorkOrderType => selectedTab == 0 ? null : selectedTab;

  @override
  void initState() {
    super.initState();
    ordersBloc.add(const GetOrdersEvent());
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      lazy: false,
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
    final labels = AppLocalizations.of(context)!;
    final tabs = [labels.all, labels.ppm, labels.corrective];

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
                        if (selectedTab == index) return;
                        setState(() => selectedTab = index);
                        ordersBloc.add(
                          GetOrdersEvent(id: _selectedWorkOrderType),
                        );
                      },
                    ),
                  );
                },
              ),
            ),
          ),

          /// Orders List
          Expanded(
            child: RefreshIndicator(
              onRefresh: () => ordersBloc.refreshOrders(_selectedWorkOrderType),
              child: OrderListWidget(
                key: ValueKey(_selectedWorkOrderType),
                orders: _ordersByType[_selectedWorkOrderType],
              ),
            ),
          ),
        ],
      ),
    );
  }

  void _listenToOrdersBloc(BuildContext context, OrdersState state) {
    if (state is OrdersListLoaded) {
      loading.hide();
      setState(() => _ordersByType[state.workOrderType] = state.list);
    } else if (state is OrdersLoadingState) {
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
