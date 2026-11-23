import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';

import '../../../../../domain/entities/orders/order.dart';
import '../../../../requests/components/priority_chip.dart';

class OrderCard extends StatelessWidget {
  final Order order;
  final bool? showStatus;

  const OrderCard({super.key, required this.order, this.showStatus = true});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: CardView(
        onTap: () {
          if (order.workOrderType == 1) {
            context.router.push(const ScanSplashRoute());
          } else {
            context.router.push(
              OrderDetailsRoute(
                orderId: order.id ?? 0,
                workType: order.workOrderType ?? 0,
              ),
            );
          }
        },
        elevation: 2,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    order.description ?? '',
                    overflow: TextOverflow.ellipsis,
                    maxLines: 2,
                    style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
                PriorityShip(priority: order.priority ?? 0),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              '${order.woNumber} • ${order.site?.name?.getName(context)}',
              style: const TextStyle(color: Colors.grey),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.blue[100],
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    order.orderType?.getName(context) ?? '',
                    style: const TextStyle(color: Colors.blue, fontSize: 12),
                  ),
                ),
                const SizedBox(width: 10),
                if (showStatus == false)
                  const Icon(Icons.access_time, size: 16, color: Colors.grey),
                const SizedBox(width: 4),
                if (showStatus == true)
                  StatusWidget(id: order.status ?? 0, isBold: false),
                if (showStatus == false)
                  Text(
                    order.createdAt ?? "",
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
