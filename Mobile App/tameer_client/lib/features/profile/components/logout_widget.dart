import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../core/routes/app_router.dart';
import '../../general_components/alert_messages.dart';

class LogoutWidget extends StatelessWidget {
  const LogoutWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () {
        AlertMessages(context).showConfirmDialog(
          AppLocalizations.of(context)!.home_logout_confirm_msg,
          title: AppLocalizations.of(context)!.home_logout_title,
          onPressOk: () {
            context.read<AuthBloc>().add(const LogoutEvent());
          },
        );
      },
      child: Container(
        width: double.infinity,
        padding: EdgeInsets.symmetric(vertical: 14.h),
        decoration: BoxDecoration(
          border: Border.all(color: AppColors.textPrimary),
          borderRadius: BorderRadius.circular(14.r),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.logout, color: AppColors.textPrimary),
            SizedBox(width: 8.w),
            Text(
              AppLocalizations.of(context)!.home_logout_title,
              style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                color: AppColors.textPrimary,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
