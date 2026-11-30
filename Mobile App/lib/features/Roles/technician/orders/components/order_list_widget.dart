import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'order_card.dart';

class OrderListWidget extends StatelessWidget {
  const OrderListWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<OrdersBloc, OrdersState>(
      builder: (context, state) {
        if (state is OrdersListLoaded) {
          if (state.list.isEmpty) {
            return Center(
              child: Text(AppLocalizations.of(context)!.no_orders_found),
            );
          }
          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: state.list.length,
            itemBuilder: (BuildContext context, int index) {
              final order = state.list[index];
              return OrderCard(order: order);
            },
          );
        } else if (state is OrdersLoadingState) {
          return const Center(child: CircularProgressIndicator());
        } else {
          return const SizedBox.shrink();
        }
      },
    );
  }
}
