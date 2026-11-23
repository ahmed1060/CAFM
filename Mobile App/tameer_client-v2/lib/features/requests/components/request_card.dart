import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/add/component/priority_widget.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';

import '../../../core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';

class RequestCard extends StatelessWidget {
  final RequestOrder requestOrder;

  const RequestCard({super.key, required this.requestOrder});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: AppSpacing.listItemGap(context)),
      child: CardView(
        elevation: 1,
        onTap: () {
          context.router.push(RequestDetailsRoute(requestId: requestOrder.id??0));
        },
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    requestOrder.description ?? "",
                    overflow: TextOverflow.ellipsis,
                    maxLines: 2,
                    style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
                PriorityShip(priority: requestOrder.priority ?? 0),
              ],
            ),
            SizedBox(height: 6.h),
            _buildCategory(context),
            SizedBox(height: 10.h),
            Row(
              children: [
                StatusWidget(id: requestOrder.status ?? 0),
                const Spacer(),
                Flexible(
                  child: Text(
                    requestOrder.createdAt ?? "",
                    textAlign: TextAlign.end,
                    overflow: TextOverflow.ellipsis,
                    style: Theme.of(context).textTheme.bodySmall?.copyWith(
                          color: AppColors.textSecondary,
                        ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  _buildCategory(BuildContext context) {
    String text = "${requestOrder.woNumber} • ";
    if (requestOrder.maintenanceCategory != null) {
      text = "$text${requestOrder.serviceType?.getName(context)} • ${requestOrder.maintenanceCategory?.getName(context)}" ;
    } else {
      text = "$text${requestOrder.serviceType?.getName(context)}" ;
    }
    return Text(text, style: Theme.of(context).textTheme.bodyMedium?.copyWith(
      color: AppColors.textSecondary,
    ));
  }
}
