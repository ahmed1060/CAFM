import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

@RoutePage()
class AdminAnalyticsPage extends StatefulWidget {
  const AdminAnalyticsPage({super.key});

  @override
  State<AdminAnalyticsPage> createState() => _AdminAnalyticsPageState();
}

class SystemHealth {
  final double uptime;
  final int activeUsers;
  final double avgResponse;
  final String apiCalls;

  const SystemHealth({
    required this.uptime,
    required this.activeUsers,
    required this.avgResponse,
    required this.apiCalls,
  });
}

class UserActivityItem {
  final String role;
  final int count;
  final int percentage;

  const UserActivityItem({
    required this.role,
    required this.count,
    required this.percentage,
  });
}

class PlatformUsageItem {
  final String label;
  final String value;

  const PlatformUsageItem({required this.label, required this.value});
}

class _AdminAnalyticsPageState extends State<AdminAnalyticsPage> {

  static const SystemHealth health = SystemHealth(
    uptime: 99.8,
    activeUsers: 318,
    avgResponse: 1.2,
    apiCalls: '45.2K',
  );

  static const List<UserActivityItem> userActivity = [
    UserActivityItem(role: 'Clients', count: 185, percentage: 54),
    UserActivityItem(role: 'Technicians', count: 98, percentage: 29),
    UserActivityItem(role: 'Supervisors', count: 28, percentage: 8),
    UserActivityItem(role: 'Managers', count: 18, percentage: 5),
    UserActivityItem(role: 'Admins', count: 13, percentage: 4),
  ];

  static const List<PlatformUsageItem> platformUsage = [
    PlatformUsageItem(label: 'Tasks Created', value: '1,248'),
    PlatformUsageItem(label: 'Assets Managed', value: '1,248'),
    PlatformUsageItem(label: 'Reports Generated', value: '342'),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.scaffoldBackground,
      appBar: AppBar(
        backgroundColor: AppColors.scaffoldBackground,
        elevation: 0,
        leading: const BackButton(color: AppColors.textPrimary),
        title: Text(
          'Platform Analytics',
          style: TextStyle(
            fontSize: 18.sp,
            fontWeight: FontWeight.w600,
            color: AppColors.textPrimary,
          ),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        child: Column(
          children: [
            _SystemHealthCard(health: health),
            const SizedBox(height: 16),
            _UserActivityCard(items: userActivity),
            const SizedBox(height: 16),
            _PlatformUsageCard(items: platformUsage),
            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }
}

// --- System Health Card ---

class _SystemHealthCard extends StatelessWidget {
  final SystemHealth health;

  const _SystemHealthCard({required this.health});

  @override
  Widget build(BuildContext context) {
    return _Card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const _CardTitle('System Health'),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _HealthMetric(
                  label: 'System Uptime',
                  value: '${health.uptime}%',
                  valueColor: AppColors.primaryLight,
                ),
              ),
              Expanded(
                child: _HealthMetric(
                  label: 'Active Users',
                  value: '${health.activeUsers}',
                  valueColor: AppColors.textPrimary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _HealthMetric(
                  label: 'Avg Response',
                  value: '${health.avgResponse}s',
                  valueColor: AppColors.secondary,
                ),
              ),
              Expanded(
                child: _HealthMetric(
                  label: 'API Calls',
                  value: health.apiCalls,
                  valueColor: AppColors.textPrimary,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _HealthMetric extends StatelessWidget {
  final String label;
  final String value;
  final Color valueColor;

  const _HealthMetric({
    required this.label,
    required this.value,
    required this.valueColor,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 11.sp,
            color: AppColors.textTertiary,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: TextStyle(
            fontSize: 28.sp,
            fontWeight: FontWeight.w700,
            color: valueColor,
          ),
        ),
      ],
    );
  }
}

// --- User Activity Card ---

class _UserActivityCard extends StatelessWidget {
  final List<UserActivityItem> items;

  const _UserActivityCard({required this.items});

  @override
  Widget build(BuildContext context) {
    return _Card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const _CardTitle('User Activity'),
          const SizedBox(height: 16),
          ...items.map(
                (item) => Padding(
              padding: const EdgeInsets.only(bottom: 14),
              child: _ActivityBar(item: item),
            ),
          ),
        ],
      ),
    );
  }
}

class _ActivityBar extends StatelessWidget {
  final UserActivityItem item;

  const _ActivityBar({required this.item});

  Color get _barColor {
    // Gradient from teal to grey as percentage decreases
    if (item.percentage >= 40) return AppColors.primaryLight;
    if (item.percentage >= 20) return AppColors.primary;
    return AppColors.gray300;
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Label + count
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              item.role,
              style: TextStyle(
                fontSize: 13.sp,
                color: AppColors.textPrimary,
              ),
            ),
            Text(
              '${item.count} (${item.percentage}%)',
              style: TextStyle(
                fontSize: 13.sp,
                color: AppColors.textSecondary,
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        // Progress bar
        LayoutBuilder(
          builder: (context, constraints) {
            return Stack(
              children: [
                // Background track
                Container(
                  height: 6,
                  width: constraints.maxWidth,
                  decoration: BoxDecoration(
                    color: AppColors.gray100,
                    borderRadius: BorderRadius.circular(3),
                  ),
                ),
                // Filled portion
                Container(
                  height: 6,
                  width: constraints.maxWidth * (item.percentage / 100),
                  decoration: BoxDecoration(
                    color: _barColor,
                    borderRadius: BorderRadius.circular(3),
                  ),
                ),
              ],
            );
          },
        ),
      ],
    );
  }
}

// --- Platform Usage Card ---

class _PlatformUsageCard extends StatelessWidget {
  final List<PlatformUsageItem> items;

  const _PlatformUsageCard({required this.items});

  @override
  Widget build(BuildContext context) {
    return _Card(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const _CardTitle('Platform Usage'),
          const SizedBox(height: 8),
          ...List.generate(items.length, (index) {
            final isLast = index == items.length - 1;
            return Column(
              children: [
                _UsageRow(item: items[index]),
                if (!isLast)
                  const Divider(height: 1, color: AppColors.gray100),
              ],
            );
          }),
        ],
      ),
    );
  }
}

class _UsageRow extends StatelessWidget {
  final PlatformUsageItem item;

  const _UsageRow({required this.item});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 14),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            item.label,
            style: TextStyle(
              fontSize: 13.sp,
              color: AppColors.textSecondary,
            ),
          ),
          Text(
            item.value,
            style: TextStyle(
              fontSize: 15.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }
}

// --- Shared Widgets ---

class _Card extends StatelessWidget {
  final Widget child;

  const _Card({required this.child});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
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
      child: child,
    );
  }
}

class _CardTitle extends StatelessWidget {
  final String title;

  const _CardTitle(this.title);

  @override
  Widget build(BuildContext context) {
    return Text(
      title,
      style: TextStyle(
        fontSize: 15.sp,
        fontWeight: FontWeight.w600,
        color: AppColors.textPrimary,
      ),
    );
  }
}
