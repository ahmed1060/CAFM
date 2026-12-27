import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import 'package:tameer_client/core/utils/enums.dart';

import '../auth/bloc/auth_bloc.dart';
import '../notifications/notification_count_widget.dart';

class HeaderWidget extends StatelessWidget {
  final double? height;

  const HeaderWidget({super.key, this.height});

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;
    final topPad = MediaQuery.paddingOf(context).top + 16;
    return Container(
      height: height,
      // A header with a fixed height has cards over its lower half: its content stays at the top.
      alignment: height == null ? null : AlignmentDirectional.topStart,
      padding: EdgeInsets.fromLTRB(
        AppSpacing.pageHorizontal(context),
        topPad,
        AppSpacing.pageHorizontal(context),
        20,
      ),
      decoration: BoxDecoration(
        color: AppColors.primary,
        borderRadius: BorderRadius.vertical(
          bottom: Radius.circular(AppRadii.xl),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          CircleAvatar(
            radius: 22,
            backgroundColor: AppColors.primaryStatSurface,
            child: _buildIcon(context, user?.role),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  user?.role?.getName(context) ?? '',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTypography.h3(color: AppColors.white),
                ),
                SizedBox(height: AppSpacing.inlineGap(context)),
                Text(
                  user?.fullName ?? '',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTypography.meta(
                    color: AppColors.white.withValues(alpha: 0.85),
                  ),
                ),
              ],
            ),
          ),
          const NotificationCountWidget(),
        ],
      ),
    );
  }

  Widget? _buildIcon(BuildContext context, UserRoleEnum? role) {
    IconData icon = Icons.shield_outlined;
    if (role == UserRoleEnum.siteManager) {
      icon = Icons.business;
    } else if (role == UserRoleEnum.supervisor) {
      icon = Icons.people_outline;
    } else if (role == UserRoleEnum.technician) {
      icon = Icons.build;
    }
    return Icon(icon, color: AppColors.white);
  }
}
