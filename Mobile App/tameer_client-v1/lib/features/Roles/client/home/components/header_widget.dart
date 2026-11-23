import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/notifications/notification_count_widget.dart';

import '../../../../../core/theme/app_colors.dart';
import '../../../../../core/utils/time_date_helpers.dart';

class HeaderWidget extends StatelessWidget {
  const HeaderWidget({super.key});

  @override
  Widget build(BuildContext context) {
    User? user = context.read<AuthBloc>().user;
    return Container(
      padding: const EdgeInsets.all(16),
      color: AppColors.primary,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const CircleAvatar(
                radius: 22,
                backgroundColor: AppColors.accent,
                child: Icon(Icons.person_outline, color: AppColors.white),
              ),
              const SizedBox(width: 12),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    user?.firstName ?? "",
                    style: Theme.of(context).textTheme.titleLarge?.copyWith(
                      color: AppColors.white,
                      fontWeight: FontWeight.bold,
                      fontSize: 16,
                    ),
                  ),
                  SizedBox(height: 4),
                  Text(
                    user?.currentSite?.name ?? "",
                    style: Theme.of(context).textTheme.titleSmall?.copyWith(
                      color: Colors.white70,
                      fontWeight: FontWeight.w700,
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
              const Spacer(),
              const NotificationCountWidget()
            ],
          ),
          const SizedBox(height: 12),
          Text(
            TimeDateHelper.getCurrentDateFormated(context),
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: Colors.white70,
              fontWeight: FontWeight.bold,
              fontSize: 12,
            ),
          ),
        ],
      ),
    );
  }
}
