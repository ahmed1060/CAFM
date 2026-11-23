import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

class HomeButtons extends StatelessWidget {
  const HomeButtons({super.key});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: _ActionCard(
            icon: Icons.qr_code,
            title: AppLocalizations.of(context)!.scan_qR,
            subtitle: AppLocalizations.of(context)!.start_work,
            onTap: () {
              context.router.push(const ScanSplashRoute());
            },
          ),
        ),
        const SizedBox(width: 16),
        Expanded(
          child: _ActionCard(
            icon: Icons.assignment,
            title: AppLocalizations.of(context)!.my_orders,
            subtitle: AppLocalizations.of(context)!.view_tasks,
            onTap: () {
              context.router.push(const OrdersRoute());
            },
          ),
        ),
      ],
    );
  }
}

class _ActionCard extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;
  final Function onTap;

  const _ActionCard({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () => onTap(),
      child: Container(
        constraints: const BoxConstraints(minHeight: 140),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.primary,
          borderRadius: BorderRadius.circular(18),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppColors.primaryBadge,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(icon, color: AppColors.white),
            ),
            // No [Spacer] here: this row sits in a [ListView], which gives
            // unbounded height along the scroll axis; flex children break
            // viewport / semantics (see RenderViewportBase.visitChildrenForSemantics).
            SizedBox(height: 16.h),
            Text(
              title,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: AppTypography.bodyButton(color: AppColors.white),
            ),
            Text(
              subtitle,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: AppTypography.caption(
                color: AppColors.white.withValues(alpha: 0.75),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
