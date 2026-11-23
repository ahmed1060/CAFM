import 'package:flutter/material.dart';
import 'package:tameer_client/features/Roles/technician/orders/details/order_details_page.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../../core/theme/app_colors.dart';
import '../../../../../domain/entities/orders/order.dart';

class WorkTypeInfoWidget extends StatelessWidget {
  final Order order;

  const WorkTypeInfoWidget({super.key, required this.order});


  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE5E7EB)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
           Text(
            AppLocalizations.of(context)!.work_type,
            style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),

          const SizedBox(height: 16),

          _row(AppLocalizations.of(context)!.service_type, order.orderType?.getName(context)??''),
          _row(AppLocalizations.of(context)!.asset_equipment, order.asset?.name?.getName(context)??''),
          _row(AppLocalizations.of(context)!.site, order.site?.name?.getName(context)??''),

          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                AppLocalizations.of(context)!.priority,
                style:  const TextStyle(color: AppColors.textGrey),
              ),
              PriorityShip(priority: order.priority ?? 0),
            ],
          ),
          const SizedBox(height: 10,),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                AppLocalizations.of(context)!.status,
                style:  const TextStyle(color: AppColors.textGrey),
              ),
              StatusWidget(id: order.status ?? 0),
            ],
          ),
        ],
      ),
    );
  }

  Widget _row(String left, String right) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(left, style: const TextStyle(color: AppColors.textGrey)),
          Text(right, style: const TextStyle(fontWeight: FontWeight.w500)),
        ],
      ),
    );
  }
}
