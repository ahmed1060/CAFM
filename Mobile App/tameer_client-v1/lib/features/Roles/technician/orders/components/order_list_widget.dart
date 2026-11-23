import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';

import 'order_card.dart';

class OrderListWidget extends StatelessWidget {
  const OrderListWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<OrdersBloc, OrdersState>(
      builder: (context, state) {
        if (state is OrdersListLoaded) {
          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: state.list.length,
            itemBuilder: (BuildContext context, int index) {
              final order = state.list[index];
              return OrderCard(order: order);
            },
          );
        } else {
          return const SizedBox.shrink();
        }
      },
    );
  }
}
