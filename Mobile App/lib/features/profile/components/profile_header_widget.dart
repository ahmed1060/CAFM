import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

import 'package:tameer_client/core/theme/app_colors.dart';

class ProfileHeaderWidget extends StatelessWidget {
  const ProfileHeaderWidget({super.key, this.profile});

  final User? profile;

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;
    return Column(
      children: [
        CircleAvatar(
          radius: 48.r,
          backgroundColor: AppColors.border,
          child: Icon(
            Icons.person_outline,
            size: 48.sp,
            color: AppColors.textSecondary,
          ),
        ),
        SizedBox(height: 12.h),
        Text(
          profile?.fullName ?? user?.fullName ?? "",
          style: Theme.of(
            context,
          ).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 4.h),
        Text(
          (profile?.role ?? user?.role)?.getName(context) ?? "",
          style: Theme.of(
            context,
          ).textTheme.bodyMedium?.copyWith(color: AppColors.textSecondary),
        ),
        SizedBox(height: 10.h),
        Container(
          padding: EdgeInsets.symmetric(horizontal: 12.w, vertical: 6.h),
          decoration: BoxDecoration(
            color: AppColors.primary.withOpacity(0.1),
            borderRadius: BorderRadius.circular(20.r),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.apartment, size: 16.sp, color: AppColors.primary),
              SizedBox(width: 6.w),
              Flexible(
                child: Text(
                  profile?.currentSite?.name ?? user?.currentSite?.name ?? "",
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(color: AppColors.primary, fontSize: 11.sp),
                ),
              ),
              SizedBox(width: 6.w),
              Icon(
                Icons.open_in_new_outlined,
                size: 14.sp,
                color: AppColors.primary,
              ),
            ],
          ),
        ),
      ],
    );
  }
}
