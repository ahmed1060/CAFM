import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import 'package:tameer_client/core/utils/responsive.dart';
import '../../../../auth/bloc/auth_bloc.dart';
import '../../../../notifications/notification_count_widget.dart';

class HomeHeader extends StatelessWidget {
  final TechnicianStats technicianStats;

  const HomeHeader({super.key, required this.technicianStats});

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;

    final topInset = MediaQuery.paddingOf(context).top + 16;

    return Container(
      padding: EdgeInsets.fromLTRB(
        AppSpacing.pageHorizontal(context),
        topInset,
        AppSpacing.pageHorizontal(context),
        20,
      ),
      decoration: BoxDecoration(
        color: AppColors.primary,
        borderRadius: BorderRadius.vertical(
          bottom: Radius.circular(AppRadii.xl),
        ),
      ),
      child: Column(
        children: [
          Row(
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: AppColors.primaryStatSurface,
                child: Icon(Icons.build, color: AppColors.white),
              ),
              SizedBox(width: AppSpacing.inlineGap(context) + 4),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      user?.fullName ?? '',
                      style: AppTypography.h3(color: AppColors.white),
                    ),
                    Text(
                      user?.role?.getName(context) ?? '',
                      style: AppTypography.meta(
                        color:
                            AppColors.white.withValues(alpha: 0.85),
                      ),
                    ),
                    Text(
                      user?.currentSite?.name ?? '',
                      style: AppTypography.caption(
                        color:
                            AppColors.white.withValues(alpha: 0.78),
                      ),
                    ),
                  ],
                ),
              ),
              const NotificationCountWidget()
            ],
          ),
          SizedBox(height: AppSpacing.sectionGap(context)),
          Row(
            children: [
              Expanded(
                child: _StatCard(
                  title: AppLocalizations.of(context)!.today,
                  value: '${technicianStats.todayCount}',
                ),
              ),
              SizedBox(width: AppSpacing.inlineGap(context)),
              Expanded(
                child: _StatCard(
                  title: AppLocalizations.of(context)!.pending,
                  value: '${technicianStats.pendingCount}',
                ),
              ),
              SizedBox(width: AppSpacing.inlineGap(context)),
              Expanded(
                child: _StatCard(
                  title: AppLocalizations.of(context)!.done,
                  value: '${technicianStats.doneCount}',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  final String title;
  final String value;

  const _StatCard({required this.title, required this.value});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 14.h),
      decoration: BoxDecoration(
        color: AppColors.primaryStatSurface,
        borderRadius: BorderRadius.circular(AppRadii.lg),
      ),
      child: Column(
        children: [
          Text(
            title,
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: AppTypography.caption(
              color: AppColors.white.withValues(alpha: 0.82),
            ),
          ),
          SizedBox(height: AppSpacing.inlineGap(context)),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: AppTypography.numericKpi(color: AppColors.white).copyWith(
                  fontSize:
                      ResponsiveLayout.isTablet(context) ? 24.sp : 21.sp,
                ),
          ),
        ],
      ),
    );
  }
}
