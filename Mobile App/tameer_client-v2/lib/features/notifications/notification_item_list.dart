import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart' hide Notification;
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:tameer_client/domain/entities/notification/notification.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../core/utils/enums.dart';

class NotificationCard extends StatelessWidget {
  final Notification notification;

  const NotificationCard({
    super.key,
    required this.notification
  });

  @override
  Widget build(BuildContext context) {
    bool isHighlighted = notification.readAt == null;
    return InkWell(
      onTap: (){
        if(isHighlighted){
          context.read<AuthBloc>().add(MarkNotificationReadEvent(notification));
        }else{
          goToScreen(notification,context);
        }
      },
      child: Container(
        margin: EdgeInsets.only(bottom: 14.h),
        padding: EdgeInsets.all(14.w),
        decoration: BoxDecoration(
          color: AppColors.surface,
          borderRadius: BorderRadius.circular(16.r),
          border: Border(
            left: BorderSide(
              color: isHighlighted ? AppColors.primary : Colors.transparent,
              width: 4,
            ),
          ),
          boxShadow: const [
            BoxShadow(color: AppColors.gray200, blurRadius: 6, offset: Offset(0, 2)),
          ],
        ),
        child: Row(
          children: [
            Container(
              height: 42.h,
              width: 42.h,
              decoration: BoxDecoration(
                color: isHighlighted
                    ? AppColors.primary.withOpacity(0.1)
                    : AppColors.border.withOpacity(0.3),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.notifications,
                color: isHighlighted
                    ? AppColors.primary
                    : AppColors.textSecondary,
              ),
            ),
            SizedBox(width: 12.w),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    notification.getTitle(context),
                    style: Theme.of(
                      context,
                    ).textTheme.bodyLarge?.copyWith(fontWeight: FontWeight.w600),
                  ),
                  SizedBox(height: 4.h),
                  Text(
                    notification.getContent(context),
                    style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                      color: AppColors.textSecondary,
                    ),
                  ),
                  SizedBox(height: 6.h),
                  Text(
                    TimeDateHelper.getReadableDateTime(notification.createdAt??'', AppLocalizations.of(context)!.localeName),
                    style: Theme.of(context).textTheme.bodySmall?.copyWith(
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  static void goToScreen(Notification notification,  BuildContext context) {
    final user = context.read<AuthBloc>().user;
    if(notification.referenceKind?.contains("corrective_work_order")== true){
      if(user?.role == UserRoleEnum.clientUser){
        context.router.push( RequestDetailsRoute(requestId: notification.referenceId??0));
      }else{
        context.router.push( OrderDetailsRoute(orderId:  notification.referenceId??0, workType: 2));
      }
    }else if(notification.referenceKind?.contains("work_order")== true){
      if(notification.referenceId != null) {
       // context.router.push( OrderDetailsRoute(orderId:  notification.referenceId??0, workType: 1));
        context.router.push( const ScanSplashRoute());
      }
    }
  }
}
