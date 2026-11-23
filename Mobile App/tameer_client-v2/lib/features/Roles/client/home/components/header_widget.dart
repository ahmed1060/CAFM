import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/notifications/notification_count_widget.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import '../../../../../core/utils/time_date_helpers.dart';

class HeaderWidget extends StatelessWidget {
  const HeaderWidget({super.key});

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;
    final topInset = MediaQuery.paddingOf(context).top + 16;

    return Container(
      width: double.infinity,
      padding: EdgeInsets.fromLTRB(
        AppSpacing.pageHorizontal(context),
        topInset,
        AppSpacing.pageHorizontal(context),
        16,
      ),
      decoration: BoxDecoration(
        color: AppColors.primary,
        borderRadius: BorderRadius.vertical(
          bottom: Radius.circular(AppRadii.xl),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: AppColors.primaryStatSurface,
                child:
                    Icon(Icons.person_outline, color: AppColors.white),
              ),
              SizedBox(width: AppSpacing.inlineGap(context) + 4),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      user?.firstName ?? "",
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style:
                          AppTypography.h4(color: AppColors.white),
                    ),
                    SizedBox(height: AppSpacing.inlineGap(context) / 2),
                    Text(
                      user?.currentSite?.name ?? "",
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTypography.caption(
                        color:
                            AppColors.white.withValues(alpha: 0.85),
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(width: AppSpacing.inlineGap(context)),
              const NotificationCountWidget(),
            ],
          ),
          SizedBox(height: AppSpacing.listItemGap(context)),
          Text(
            TimeDateHelper.getCurrentDateFormated(context),
            style: AppTypography.caption(
              color: AppColors.white.withValues(alpha: 0.82),
            ),
          ),
        ],
      ),
    );
  }
}
