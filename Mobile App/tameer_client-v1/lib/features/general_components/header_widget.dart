import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/enums.dart';

import '../auth/bloc/auth_bloc.dart';
import '../notifications/notification_count_widget.dart';

class HeaderWidget extends StatelessWidget {
  final double? height;

  const HeaderWidget({super.key, this.height});

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;
    return Container(
      height: height,
      padding: const EdgeInsets.fromLTRB(20, 50, 20, 20),
      color: AppColors.primary,
      child: ListTile(
        leading: CircleAvatar(
          radius: 22,
          backgroundColor: Colors.white24,
          child: _buildIcon(context, user?.role),
        ),
        title: Text(
          user?.role?.getName(context) ?? '',
          style: const TextStyle(
            color: Colors.white,
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        subtitle: Text(
          user?.fullName ?? '',
          style: const TextStyle(color: Colors.white70),
        ),
        trailing: const NotificationCountWidget(),
      ),
    );
    return Row(
      children: [
        // Avatar
        Container(
          width: 44,
          height: 44,
          decoration: BoxDecoration(
            color: Colors.white.withOpacity(0.2),
            borderRadius: BorderRadius.circular(12),
          ),
          child: const Icon(
            Icons.people_outline,
            color: Colors.white,
            size: 24,
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                user?.role?.getName(context) ?? '',
                style: const TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.w700,
                  color: Colors.white,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                user?.fullName ?? '',
                style: const TextStyle(fontSize: 13, color: Colors.white70),
              ),
            ],
          ),
        ),
        // Bell icon
        Container(
          width: 40,
          height: 40,
          decoration: BoxDecoration(
            color: Colors.white.withOpacity(0.15),
            borderRadius: BorderRadius.circular(10),
          ),
          child: const Icon(
            Icons.notifications_outlined,
            color: Colors.white,
            size: 22,
          ),
        ),
      ],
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
    return Icon(icon, color: Colors.white);
  }
}
