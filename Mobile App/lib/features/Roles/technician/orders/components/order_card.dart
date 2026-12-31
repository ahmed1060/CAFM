import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:tameer_client/l10n/app_localizations.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';

import '../../../../../domain/entities/orders/order.dart';
import '../../../../requests/components/priority_chip.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';

class OrderCard extends StatelessWidget {
  final Order order;
  final bool? showStatus;

  const OrderCard({super.key, required this.order, this.showStatus = true});

  /// A PPM opens by scanning its machine, which starts the work. On hold or closed there is
  /// nothing to start and the server refuses the scan, so it opens directly: asking for more
  /// time on a hold could not be reached from the list.
  @visibleForTesting
  static bool needsScan(Order order) =>
      order.workOrderType == 1 && order.status != 5 && order.status != 8;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: AppSpacing.listItemGap(context)),
      child: CardView(
        onTap: () {
          if (needsScan(order)) {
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
                      color: AppColors.textPrimary,
                    ),
                  ),
                ),
                PriorityShip(priority: order.priority ?? 0),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              '${order.woNumber} • ${order.site?.name?.getName(context)}',
              style: TextStyle(color: AppColors.textSecondary),
            ),
            const SizedBox(height: 8),
            Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Expanded(
                  child: Row(
                    children: [
                      Flexible(
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: AppColors.statusInProgressBg,
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(
                              color: AppColors.statusInProgressBorder,
                            ),
                          ),
                          child: Text(
                            order.orderType?.getName(context) ?? '',
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              color: AppColors.statusInProgressText,
                              fontSize: 11.sp,
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      if (showStatus == true)
                        StatusWidget(id: order.status ?? 0, isBold: false),
                      if (showStatus == false)
                        const Icon(
                          Icons.access_time,
                          size: 16,
                          color: AppColors.textSecondary,
                        ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  TimeDateHelper.cardTime(
                    order.createdAt,
                    AppLocalizations.of(context)!.localeName,
                  ),
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: AppColors.textSecondary,
                      ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
