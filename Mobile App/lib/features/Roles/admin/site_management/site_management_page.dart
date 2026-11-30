import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class SiteManagementPage extends StatefulWidget {
  const SiteManagementPage({super.key});

  @override
  State<SiteManagementPage> createState() => _SiteManagementPageState();
}

enum SiteStatus { operational, maintenance, offline }

class Site {
  final String name;
  final String location;
  final int assets;
  final int technicians;
  final SiteStatus status;

  const Site({
    required this.name,
    required this.location,
    required this.assets,
    required this.technicians,
    required this.status,
  });
}

class _SiteManagementPageState extends State<SiteManagementPage> {

  static const List<Site> sites = [
    Site(
      name: 'Cairo Industrial Park',
      location: 'Cairo',
      assets: 468,
      technicians: 12,
      status: SiteStatus.operational,
    ),
    Site(
      name: 'Alexandria Factory',
      location: 'Alexandria',
      assets: 342,
      technicians: 8,
      status: SiteStatus.operational,
    ),
    Site(
      name: 'Giza Manufacturing Plant',
      location: 'Giza',
      assets: 298,
      technicians: 6,
      status: SiteStatus.maintenance,
    ),
    Site(
      name: '6th of October Complex',
      location: '6th October',
      assets: 156,
      technicians: 4,
      status: SiteStatus.operational,
    ),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.scaffoldBackground,
      appBar: AppBar(
        backgroundColor: AppColors.scaffoldBackground,
        elevation: 0,
        centerTitle: false,
        leading: const BackButton(color: AppColors.textPrimary),
        title: Text(
          'Site Management',
          style: TextStyle(
            fontSize: 18.sp,
            fontWeight: FontWeight.w600,
            color: AppColors.textPrimary,
          ),
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 16),
            child: GestureDetector(
              onTap: () {},
              child: Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: AppColors.primary,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.add, color: AppColors.white, size: 24),
              ),
            ),
          ),
        ],
      ),
      body: ListView.separated(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        itemCount: sites.length,
        separatorBuilder: (_, __) => const SizedBox(height: 12),
        itemBuilder: (context, index) => _SiteCard(site: sites[index]),
      ),
    );
  }
}

// --- Site Card ---

class _SiteCard extends StatelessWidget {
  final Site site;

  const _SiteCard({required this.site});

  @override
  Widget build(BuildContext context) {
    return Container(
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
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Name + status badge
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      site.name,
                      style: TextStyle(
                        fontSize: 15.sp,
                        fontWeight: FontWeight.w600,
                        color: AppColors.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      site.location,
                      style: TextStyle(
                        fontSize: 13.sp,
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              _StatusBadge(status: site.status),
            ],
          ),

          const SizedBox(height: 14),
          const Divider(height: 1, color: AppColors.gray100),
          const SizedBox(height: 14),

          // Assets + Technicians
          Row(
            children: [
              Expanded(
                child: _MetricItem(
                  label: 'Assets',
                  value: '${site.assets}',
                ),
              ),
              Expanded(
                child: _MetricItem(
                  label: 'Technicians',
                  value: '${site.technicians}',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

// --- Status Badge ---

class _StatusBadge extends StatelessWidget {
  final SiteStatus status;

  const _StatusBadge({required this.status});

  String get _label {
    switch (status) {
      case SiteStatus.operational:
        return 'Operational';
      case SiteStatus.maintenance:
        return 'Maintenance';
      case SiteStatus.offline:
        return 'Offline';
    }
  }

  Color get _bg {
    switch (status) {
      case SiteStatus.operational:
        return AppColors.successLight;
      case SiteStatus.maintenance:
        return AppColors.priorityHighBg;
      case SiteStatus.offline:
        return AppColors.priorityEmergencyBg;
    }
  }

  Color get _text {
    switch (status) {
      case SiteStatus.operational:
        return AppColors.statusCompletedText;
      case SiteStatus.maintenance:
        return AppColors.priorityHighText;
      case SiteStatus.offline:
        return AppColors.error;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
      decoration: BoxDecoration(
        color: _bg,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: _text.withOpacity(0.25)),
      ),
      child: Text(
        _label,
        style: TextStyle(
          fontSize: 11.sp,
          fontWeight: FontWeight.w500,
          color: _text,
        ),
      ),
    );
  }
}

// --- Metric Item ---

class _MetricItem extends StatelessWidget {
  final String label;
  final String value;

  const _MetricItem({required this.label, required this.value});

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
            fontSize: 22.sp,
            fontWeight: FontWeight.w700,
            color: AppColors.textPrimary,
          ),
        ),
      ],
    );
  }
}
