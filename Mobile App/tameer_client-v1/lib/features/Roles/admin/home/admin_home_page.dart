import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/features/general_components/header_widget.dart';

import '../../../../core/theme/app_colors.dart';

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
      body: SingleChildScrollView(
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
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: const Color(0xFF1A9E96), size: 18),
              const SizedBox(width: 8),
              Text(
                label,
                style: const TextStyle(fontSize: 13, color: Color(0xFF6B7280)),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            value,
            style: const TextStyle(
              fontSize: 26,
              fontWeight: FontWeight.w700,
              color: Color(0xFF1A1A2E),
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
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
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
          Container(width: 1, height: 50, color: const Color(0xFFF0F0F0)),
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
            Icon(icon, color: const Color(0xFF9CA3AF), size: 17),
            const SizedBox(width: 7),
            Text(
              label,
              style: const TextStyle(fontSize: 13, color: Color(0xFF6B7280)),
            ),
          ],
        ),
        const SizedBox(height: 6),
        Text(
          value,
          style: const TextStyle(
            fontSize: 26,
            fontWeight: FontWeight.w700,
            color: Color(0xFF1A1A2E),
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
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.05),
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
                color: const Color(0xFFE0F5F4),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Icon(item.icon, color: const Color(0xFF1A9E96), size: 28),
            ),
            const SizedBox(height: 12),
            Text(
              item.label,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: Color(0xFF1A1A2E),
                height: 1.4,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
