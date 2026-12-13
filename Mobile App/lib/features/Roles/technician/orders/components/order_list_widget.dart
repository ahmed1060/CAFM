import 'package:flutter/material.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'order_card.dart';

class OrderListWidget extends StatelessWidget {
  const OrderListWidget({super.key, required this.orders});

  final List<Order>? orders;

  @override
  Widget build(BuildContext context) {
    final list = orders;
    return CustomScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      slivers: [
        if (list != null && list.isNotEmpty)
          SliverPadding(
            padding: const EdgeInsets.all(16),
            sliver: SliverList.builder(
              itemCount: list.length,
              itemBuilder: (context, index) => OrderCard(order: list[index]),
            ),
          )
        else
          SliverFillRemaining(
            hasScrollBody: false,
            child: list == null
                ? const SizedBox.shrink()
                : Center(
                    child: Text(AppLocalizations.of(context)!.no_orders_found),
                  ),
          ),
      ],
    );
  }
}
