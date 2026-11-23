import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';

import '../../../../core/theme/app_colors.dart';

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
        leading: const BackButton(color: Color(0xFF1A1A2E)),
        title: const Text(
          'Site Management',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w600,
            color: Color(0xFF1A1A2E),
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
                child: const Icon(Icons.add, color: Colors.white, size: 24),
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
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF1A1A2E),
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      site.location,
                      style: const TextStyle(
                        fontSize: 13,
                        color: Color(0xFF6B7280),
                      ),
                    ),
                  ],
                ),
              ),
              _StatusBadge(status: site.status),
            ],
          ),

          const SizedBox(height: 14),
          const Divider(height: 1, color: Color(0xFFF0F0F0)),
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
        return const Color(0xFFE8F5E9);
      case SiteStatus.maintenance:
        return const Color(0xFFFFF3E0);
      case SiteStatus.offline:
        return const Color(0xFFFFEBEE);
    }
  }

  Color get _text {
    switch (status) {
      case SiteStatus.operational:
        return const Color(0xFF2E7D32);
      case SiteStatus.maintenance:
        return const Color(0xFFE65100);
      case SiteStatus.offline:
        return const Color(0xFFD32F2F);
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
          fontSize: 12,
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
          style: const TextStyle(
            fontSize: 12,
            color: Color(0xFF9CA3AF),
          ),
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: const TextStyle(
            fontSize: 22,
            fontWeight: FontWeight.w700,
            color: Color(0xFF1A1A2E),
          ),
        ),
      ],
    );
  }
}
