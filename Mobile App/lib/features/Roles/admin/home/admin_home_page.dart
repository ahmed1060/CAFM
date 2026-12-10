import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/header_widget.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class AdminHomePage extends StatefulWidget {
  const AdminHomePage({super.key});

  @override
  State<AdminHomePage> createState() => _AdminHomePageState();
}

class _AdminHomePageState extends State<AdminHomePage> {
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.scaffoldBackground,
      body: RefreshIndicator(
        onRefresh: context.read<AuthBloc>().refreshNotificationCount,
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _Header(),
              const SizedBox(height: 20),
              Transform.translate(
                offset: const Offset(0, -40),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Column(
                    children: [
                      _SecondaryStatsCard(),
                      const SizedBox(height: 20),
                      _ActionGrid(),
                      const SizedBox(height: 24),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// --- Header ---

class _Header extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      color: AppColors.primary,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top bar
          HeaderWidget(),
          // Primary stat cards inside header
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 20),
            child: Row(
              children: [
                Expanded(
                  child: _HeaderStatCard(
                    icon: Icons.people_outline,
                    label: 'Total Users',
                    value: '342',
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _HeaderStatCard(
                    icon: Icons.domain_outlined,
                    label: 'Sites',
                    value: '12',
                  ),
                ),
              ],
            ),
          ),
          SizedBox(height: 50),
        ],
      ),
    );
  }
}

class _HeaderStatCard extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _HeaderStatCard({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: AppColors.primaryLight, size: 18),
              const SizedBox(width: 8),
              Text(
                label,
                style: TextStyle(fontSize: 13.sp, color: AppColors.textSecondary),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            value,
            style: TextStyle(
              fontSize: 28.sp,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }
}

// --- Secondary Stats Card (Assets / Active Tasks) ---

class _SecondaryStatsCard extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: AppColors.textPrimary.withOpacity(0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: _SecondaryStatItem(
              icon: Icons.inventory_2_outlined,
              label: 'Assets',
              value: '1,248',
            ),
          ),
          Container(width: 1, height: 50, color: AppColors.gray100),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(left: 16),
              child: _SecondaryStatItem(
                icon: Icons.assignment_outlined,
                label: 'Active Tasks',
                value: '89',
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SecondaryStatItem extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _SecondaryStatItem({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(icon, color: AppColors.textTertiary, size: 17),
            const SizedBox(width: 7),
            Text(
              label,
              style: TextStyle(fontSize: 13.sp, color: AppColors.textSecondary),
            ),
          ],
        ),
        const SizedBox(height: 6),
        Text(
          value,
          style: TextStyle(
            fontSize: 28.sp,
            fontWeight: FontWeight.w700,
            color: AppColors.textPrimary,
          ),
        ),
      ],
    );
  }
}

// --- Action Grid ---

class _ActionGrid extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    const actions = [
      _ActionItem(
        icon: Icons.manage_accounts_outlined,
        label: 'User\nManagement',
      ),
      _ActionItem(icon: Icons.business_outlined, label: 'Site\nManagement'),
      _ActionItem(icon: Icons.settings_outlined, label: 'System\nSettings'),
      _ActionItem(icon: Icons.bar_chart_outlined, label: 'Analytics'),
    ];

    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      crossAxisSpacing: 12,
      mainAxisSpacing: 12,
      childAspectRatio: 1.15,
      children: [
        _ActionTile(
          onTap: () {
            context.router.push(const UserManagementRoute());
          },
          item: actions[0],
        ),
        _ActionTile(
          onTap: () {
            context.router.push(const SiteManagementRoute());
          },
          item: actions[1],
        ),
        _ActionTile(
          onTap: () {
            context.router.push(const SettingsRoute());
          },
          item: actions[2],
        ),
        _ActionTile(
          onTap: () {
            context.router.push(const AdminAnalyticsRoute());
          },
          item: actions[3],
        ),
      ],
    );
  }
}

class _ActionItem {
  final IconData icon;
  final String label;

  const _ActionItem({required this.icon, required this.label});
}

class _ActionTile extends StatelessWidget {
  final _ActionItem item;
  final Function onTap;

  const _ActionTile({required this.item, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () => onTap(),
      borderRadius: BorderRadius.circular(16),
      child: Container(
        decoration: BoxDecoration(
          color: AppColors.white,
          borderRadius: BorderRadius.circular(16),
          boxShadow: [
            BoxShadow(
              color: AppColors.textPrimary.withOpacity(0.05),
              blurRadius: 8,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              width: 56,
              height: 56,
              decoration: BoxDecoration(
                color: AppColors.primarySurface,
                borderRadius: BorderRadius.circular(14),
              ),
              child: Icon(item.icon, color: AppColors.primaryLight, size: 28),
            ),
            const SizedBox(height: 12),
            Text(
              item.label,
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13.sp,
                fontWeight: FontWeight.w500,
                color: AppColors.textPrimary,
                height: 1.4,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
