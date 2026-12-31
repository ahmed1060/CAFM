import 'package:flutter/material.dart';
import 'package:tameer_client/features/Roles/technician/orders/details/order_details_page.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../../domain/entities/orders/order.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

class WorkTypeInfoWidget extends StatelessWidget {
  final Order order;

  const WorkTypeInfoWidget({super.key, required this.order});


  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
           Text(
            AppLocalizations.of(context)!.work_type,
            style: TextStyle(fontSize: 16.sp, fontWeight: FontWeight.bold),
          ),

          const SizedBox(height: 16),

          _row(AppLocalizations.of(context)!.service_type, order.orderType?.getName(context)??''),
          // A request may be about no asset at all.
          if ((order.asset?.name?.getName(context) ?? '').isNotEmpty)
            _row(AppLocalizations.of(context)!.asset_equipment, order.asset!.name!.getName(context)),
          _row(AppLocalizations.of(context)!.site, order.site?.name?.getName(context)??''),
          for (final (label, value) in [
            (AppLocalizations.of(context)!.location, order.subLocation),
            (AppLocalizations.of(context)!.department, order.department?.name?.getName(context)),
            (AppLocalizations.of(context)!.description, order.description),
          ])
            if (value != null && value.isNotEmpty) _row(label, value),

          // A PPM's details carry no priority.
          if (order.priority != null) ...[
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  AppLocalizations.of(context)!.priority,
                  style:  TextStyle(color: AppColors.textGrey),
                ),
                PriorityShip(priority: order.priority!),
              ],
            ),
            const SizedBox(height: 10,),
          ],
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                AppLocalizations.of(context)!.status,
                style:  TextStyle(color: AppColors.textGrey),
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
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(left, style: const TextStyle(color: AppColors.textGrey)),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              right,
              textAlign: TextAlign.end,
              style: const TextStyle(fontWeight: FontWeight.w500),
            ),
          ),
        ],
      ),
    );
  }
}
