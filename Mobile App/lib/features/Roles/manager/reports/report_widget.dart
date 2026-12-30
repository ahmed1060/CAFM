import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/enums.dart';
import '../../../../domain/entities/manager/manager_report_response.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

/// P1-29: work with no SLA isn't counted as on time, so the SLA card says how much was left out.
String slaKpiSubtitle(AppLocalizations l10n, Kpis kpis) {
  final noSla = kpis.noSlaCount ?? 0;
  return noSla > 0 ? l10n.reportDoneWithNoSla('$noSla') : l10n.reportMaintenanceOnly;
}

/// "1-6h", "1-3d" and "3d+" from the server, written with the user's units.
String resolutionBucketLabel(AppLocalizations l10n, String? bucket) {
  final match = RegExp(r'^([\d-]+)([hd])(\+?)$').firstMatch(bucket ?? '');
  if (match == null) return bucket ?? '';
  final range = '${match.group(1)}${match.group(3)}';
  return match.group(2) == 'h' ? l10n.hoursShort(range) : l10n.daysShort(range);
}

/// P1-31: departments replaced service types, and service_type_performance only counts
/// requests made before them. An older server sends no department rows, so fall back.
List<ServiceTypePerformance> performanceRows(ManagerReportResponse report) {
  final departments = report.departmentPerformance ?? const <ServiceTypePerformance>[];
  return departments.isNotEmpty
      ? departments
      : (report.serviceTypePerformance ?? const <ServiceTypePerformance>[]);
}

class ReportWidget extends StatefulWidget {
  final ManagerReportResponse report;

  const ReportWidget({super.key, required this.report});

  @override
  State<ReportWidget> createState() => _ReportWidgetState();
}

class _ReportWidgetState extends State<ReportWidget>  with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _fadeIn;
  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 700),
    )..forward();
    _fadeIn = CurvedAnimation(parent: _controller, curve: Curves.easeOut);
  }


  @override
  Widget build(BuildContext context) {
    final report = widget.report;

    return Scaffold(
      backgroundColor: AppColors.background,
      body: FadeTransition(
        opacity: _fadeIn,
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            SliverPadding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
              sliver: SliverList(
                delegate: SliverChildListDelegate([
                  const SizedBox(height: 16),
                  _buildKpiGrid(report.kpis),
                  const SizedBox(height: 24),
                  _buildSectionTitle(AppLocalizations.of(context)!.monthlyTrends),
                  const SizedBox(height: 12),
                  _buildMonthlyTrends(report.monthlyPerformanceTrends ?? []),
                  const SizedBox(height: 24),
                  _buildSectionTitle(AppLocalizations.of(context)!.reportPriorityDistribution),
                  const SizedBox(height: 12),
                  _buildPriorityDistribution(report.priorityDistribution ?? []),
                  const SizedBox(height: 24),
                  _buildSectionTitle(AppLocalizations.of(context)!.reportResolutionTime),
                  const SizedBox(height: 12),
                  _buildResolutionTime(report.resolutionTimeDistribution ?? []),
                  const SizedBox(height: 24),
                  _buildSectionTitle(AppLocalizations.of(context)!.reportDepartmentPerformance),
                  const SizedBox(height: 12),
                  _buildServicePerformance(performanceRows(report)),
                  const SizedBox(height: 24),
                  _buildSectionTitle(AppLocalizations.of(context)!.reportTopTechnicians),
                  const SizedBox(height: 12),
                  _buildTechnicianList(report.topTechnicianPerformance ?? []),
                ]),
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  // ── Section Title ──────────────────────────────────────────────────────────

  Widget _buildSectionTitle(String title) {
    return Text(
      title.toUpperCase(),
      style: TextStyle(
        fontSize: 11.sp,
        fontWeight: FontWeight.w600,
        color: AppColors.textTertiary,
        letterSpacing: 0.9,
      ),
    );
  }

  // ── KPI Grid ───────────────────────────────────────────────────────────────

  Widget _buildKpiGrid(Kpis? kpis) {
    if (kpis == null) return const SizedBox.shrink();

    final l10n = AppLocalizations.of(context)!;
    final avgHours = ((kpis.avgResponseTimeMinutes ?? 0) / 60).toStringAsFixed(1);

    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      crossAxisSpacing: 10,
      mainAxisSpacing: 10,
      childAspectRatio: 1.3,
      children: [
        _KpiCard(
          label: l10n.reportTotalRequests,
          value: '${kpis.totalRequests ?? 0}',
          sub: l10n.reportAllDepartments,
          accent: AppColors.primary,
          icon: Icons.assignment_outlined,
        ),
        _KpiCard(
          label: l10n.completion_rate,
          value: '${kpis.completionRate ?? 0}%',
          sub: l10n.reportOfAllRequests,
          accent: AppColors.medium,
          icon: Icons.check_circle_outline,
        ),
        _KpiCard(
          label: l10n.avg_response,
          value: l10n.hoursShort(avgHours),
          sub: l10n.reportMinutes('${kpis.avgResponseTimeMinutes ?? 0}'),
          accent: AppColors.high,
          icon: Icons.timer_outlined,
        ),
        _KpiCard(
          label: l10n.reportSlaCompliance,
          value: '${kpis.slaCompliancePercent ?? 0}%',
          sub: slaKpiSubtitle(l10n, kpis),
          accent: AppColors.success,
          icon: Icons.verified_outlined,
        ),
      ],
    );
  }

  // ── Monthly Trends ─────────────────────────────────────────────────────────

  Widget _buildMonthlyTrends(List<MonthlyPerformanceTrends> trends) {
    return _Card(
      child: Column(
        children: [
          // Legend
          Row(
            children: [
              _LegendDot(color: AppColors.ppm, label: AppLocalizations.of(context)!.reportPlanned),
              const SizedBox(width: 16),
              _LegendDot(color: AppColors.cm, label: AppLocalizations.of(context)!.reportCorrective),
              const SizedBox(width: 16),
              _LegendDot(color: AppColors.completed, label: AppLocalizations.of(context)!.completed),
            ],
          ),
          const SizedBox(height: 20),
          SizedBox(
            height: 160,
            child: _MonthlyBarChart(trends: trends),
          ),
        ],
      ),
    );
  }

  // ── Priority Distribution ──────────────────────────────────────────────────

  Widget _buildPriorityDistribution(List<PriorityDistribution> items) {
    final colors = {
      'Emergency': AppColors.emergency,
      'High': AppColors.high,
      'Medium': AppColors.medium,
      'Low': AppColors.low,
    };

    return _Card(
      child: Column(
        children: items.map((item) {
          final color = colors[item.label] ?? AppColors.medium;
          return Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: Column(
              children: [
                Row(
                  children: [
                    Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(color: color, shape: BoxShape.circle),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        WorkOrderPriorityEnum.fromIdOrNull(item.priority)?.getName(context) ?? item.label ?? '',
                        style: TextStyle(
                          fontSize: 13.sp,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ),
                    Text(
                      '${item.count}',
                      style: TextStyle(
                        fontSize: 13.sp,
                        fontWeight: FontWeight.w600,
                        color: AppColors.textPrimary,
                      ),
                    ),
                    const SizedBox(width: 6),
                    SizedBox(
                      width: 36,
                      child: Text(
                        '${item.percent}%',
                        textAlign: TextAlign.right,
                        style: TextStyle(
                          fontSize: 11.sp,
                          color: AppColors.textTertiary,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                _AnimatedBar(
                  percent: (item.percent ?? 0) / 100,
                  color: color,
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }

  // ── Resolution Time ────────────────────────────────────────────────────────

  Widget _buildResolutionTime(List<ResolutionTimeDistribution> items) {
    final max = items.fold<int>(0, (m, i) => math.max(m, i.count ?? 0));

    return _Card(
      child: SizedBox(
        height: 130,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: items.map((item) {
            final frac = max == 0 ? 0.0 : (item.count ?? 0) / max;
            return Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 3),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    if ((item.count ?? 0) > 0)
                      Text(
                        '${item.count}',
                        style: TextStyle(
                          fontSize: 11.sp,
                          fontWeight: FontWeight.w600,
                          color: AppColors.primary,
                        ),
                      ),
                    const SizedBox(height: 4),
                    _AnimatedHeightBar(
                      fraction: frac,
                      color: AppColors.primary,
                      maxHeight: 70,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      resolutionBucketLabel(AppLocalizations.of(context)!, item.bucket),
                      style: TextStyle(
                        fontSize: 9.sp,
                        color: AppColors.textTertiary,
                      ),
                      textAlign: TextAlign.center,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
            );
          }).toList(),
        ),
      ),
    );
  }

  // ── Service Performance ────────────────────────────────────────────────────

  Widget _buildServicePerformance(List<ServiceTypePerformance> items) {
    return _Card(
      child: Column(
        children: [
          // Header
          Row(
            children: [
              Expanded(
                flex: 3,
                child: Text(AppLocalizations.of(context)!.department, style: TextStyle(fontSize: 11.sp, fontWeight: FontWeight.w600, color: AppColors.textTertiary, letterSpacing: 0.4)),
              ),
              Expanded(
                child: Text(AppLocalizations.of(context)!.reportRequestsShort, textAlign: TextAlign.center, style: TextStyle(fontSize: 11.sp, fontWeight: FontWeight.w600, color: AppColors.textTertiary, letterSpacing: 0.4)),
              ),
              Expanded(
                child: Text(AppLocalizations.of(context)!.reportDoneShort, textAlign: TextAlign.center, style: TextStyle(fontSize: 11.sp, fontWeight: FontWeight.w600, color: AppColors.textTertiary, letterSpacing: 0.4)),
              ),
              Expanded(
                child: Text('SLA', textAlign: TextAlign.center, style: TextStyle(fontSize: 11.sp, fontWeight: FontWeight.w600, color: AppColors.textTertiary, letterSpacing: 0.4)),
              ),
            ],
          ),
          const SizedBox(height: 8),
          const Divider(height: 1, color: AppColors.border),
          ...items.map((item) => _ServiceRow(item: item)),
        ],
      ),
    );
  }

  // ── Technicians ────────────────────────────────────────────────────────────

  Widget _buildTechnicianList(List<TopTechnicianPerformance> techs) {
    return _Card(
      child: Column(
        children: techs.asMap().entries.map((entry) {
          final i = entry.key;
          final tech = entry.value;
          return Column(
            children: [
              _TechnicianRow(tech: tech, rank: i + 1),
              if (i < techs.length - 1)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 0),
                  child: Divider(height: 1, color: AppColors.border),
                ),
            ],
          );
        }).toList(),
      ),
    );
  }
}

// ─── Reusable Components ──────────────────────────────────────────────────────

class _Card extends StatelessWidget {
  final Widget child;

  const _Card({required this.child});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border, width: 0.5),
        boxShadow: [
          BoxShadow(
            color: AppColors.textPrimary.withOpacity(0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: child,
    );
  }
}

class _KpiCard extends StatelessWidget {
  final String label;
  final String value;
  final String sub;
  final Color accent;
  final IconData icon;

  const _KpiCard({
    required this.label,
    required this.value,
    required this.sub,
    required this.accent,
    required this.icon,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border, width: 0.5),
        boxShadow: [
          BoxShadow(
            color: AppColors.textPrimary.withOpacity(0.03),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 28,
                height: 28,
                decoration: BoxDecoration(
                  color: accent.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(7),
                ),
                child: Icon(icon, color: accent, size: 15),
              ),
            ],
          ),
          const Spacer(),
          Text(
            value,
            style: TextStyle(
              fontSize: 22.sp,
              fontWeight: FontWeight.w700,
              color: AppColors.textPrimary,
              letterSpacing: -0.5,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            style: TextStyle(
              fontSize: 11.sp,
              fontWeight: FontWeight.w500,
              color: AppColors.textSecondary,
            ),
          ),
          Text(
            sub,
            style: TextStyle(
              fontSize: 11.sp,
              color: AppColors.textTertiary,
            ),
          ),
        ],
      ),
    );
  }
}

class _LegendDot extends StatelessWidget {
  final Color color;
  final String label;

  const _LegendDot({required this.color, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 8,
          height: 8,
          decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(2)),
        ),
        const SizedBox(width: 5),
        Text(label, style: TextStyle(fontSize: 11.sp, color: AppColors.textSecondary)),
      ],
    );
  }
}

// ─── Animated Bar (horizontal) ────────────────────────────────────────────────

class _AnimatedBar extends StatefulWidget {
  final double percent;
  final Color color;

  const _AnimatedBar({required this.percent, required this.color});

  @override
  State<_AnimatedBar> createState() => _AnimatedBarState();
}

class _AnimatedBarState extends State<_AnimatedBar>
    with SingleTickerProviderStateMixin {
  late AnimationController _ctrl;
  late Animation<double> _anim;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(vsync: this, duration: const Duration(milliseconds: 900));
    _anim = CurvedAnimation(parent: _ctrl, curve: Curves.easeOutCubic);
    Future.delayed(const Duration(milliseconds: 200), () => _ctrl.forward());
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _anim,
      builder: (_, __) => LayoutBuilder(
        builder: (ctx, constraints) => Stack(
          children: [
            Container(
              height: 5,
              width: constraints.maxWidth,
              decoration: BoxDecoration(
                color: AppColors.border,
                borderRadius: BorderRadius.circular(3),
              ),
            ),
            Container(
              height: 5,
              width: constraints.maxWidth * widget.percent * _anim.value,
              decoration: BoxDecoration(
                color: widget.color,
                borderRadius: BorderRadius.circular(3),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ─── Animated Height Bar (vertical) ───────────────────────────────────────────

class _AnimatedHeightBar extends StatefulWidget {
  final double fraction;
  final Color color;
  final double maxHeight;

  const _AnimatedHeightBar({
    required this.fraction,
    required this.color,
    required this.maxHeight,
  });

  @override
  State<_AnimatedHeightBar> createState() => _AnimatedHeightBarState();
}

class _AnimatedHeightBarState extends State<_AnimatedHeightBar>
    with SingleTickerProviderStateMixin {
  late AnimationController _ctrl;
  late Animation<double> _anim;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(vsync: this, duration: const Duration(milliseconds: 800));
    _anim = CurvedAnimation(parent: _ctrl, curve: Curves.easeOutCubic);
    Future.delayed(const Duration(milliseconds: 300), () => _ctrl.forward());
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final minH = widget.fraction == 0 ? 3.0 : 6.0;
    return AnimatedBuilder(
      animation: _anim,
      builder: (_, __) => Container(
        height: math.max(minH, widget.maxHeight * widget.fraction * _anim.value),
        decoration: BoxDecoration(
          color: widget.fraction == 0
              ? AppColors.border
              : widget.color.withOpacity(0.85),
          borderRadius: BorderRadius.circular(4),
        ),
      ),
    );
  }
}



// ─── Monthly Bar Chart ────────────────────────────────────────────────────────

class _MonthlyBarChart extends StatefulWidget {
  final List<MonthlyPerformanceTrends> trends;

  const _MonthlyBarChart({required this.trends});

  @override
  State<_MonthlyBarChart> createState() => _MonthlyBarChartState();
}

class _MonthlyBarChartState extends State<_MonthlyBarChart>
    with SingleTickerProviderStateMixin {
  late AnimationController _ctrl;
  late Animation<double> _anim;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(vsync: this, duration: const Duration(milliseconds: 900));
    _anim = CurvedAnimation(parent: _ctrl, curve: Curves.easeOutCubic);
    Future.delayed(const Duration(milliseconds: 150), () => _ctrl.forward());
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final all = widget.trends;
    int maxVal = 1;
    for (final t in all) {
      maxVal = math.max(maxVal, t.cmCount ?? 0);
      maxVal = math.max(maxVal, t.ppmCount ?? 0);
      maxVal = math.max(maxVal, t.completedCount ?? 0);
    }

    return AnimatedBuilder(
      animation: _anim,
      builder: (_, __) => Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: all.map((t) {
          return Expanded(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 6),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      _Bar(value: t.ppmCount ?? 0, max: maxVal, color: AppColors.ppm, anim: _anim.value),
                      const SizedBox(width: 3),
                      _Bar(value: t.cmCount ?? 0, max: maxVal, color: AppColors.cm, anim: _anim.value),
                      const SizedBox(width: 3),
                      _Bar(value: t.completedCount ?? 0, max: maxVal, color: AppColors.completed, anim: _anim.value),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    t.month ?? '',
                    style: TextStyle(
                      fontSize: 11.sp,
                      color: AppColors.textSecondary,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _Bar extends StatelessWidget {
  final int value;
  final int max;
  final Color color;
  final double anim;

  const _Bar({
    required this.value,
    required this.max,
    required this.color,
    required this.anim,
  });

  @override
  Widget build(BuildContext context) {
    const maxH = 110.0;
    final h = math.max(3.0, (value / max) * maxH * anim);
    return Column(
      mainAxisAlignment: MainAxisAlignment.end,
      children: [
        if (value > 0)
          Text(
            '$value',
            style: TextStyle(fontSize: 9.sp, color: color, fontWeight: FontWeight.w600),
          ),
        const SizedBox(height: 2),
        Container(
          width: 18,
          height: h,
          decoration: BoxDecoration(
            color: color,
            borderRadius: BorderRadius.circular(4),
          ),
        ),
      ],
    );
  }
}

// ─── Service Row ──────────────────────────────────────────────────────────────

class _ServiceRow extends StatelessWidget {
  final ServiceTypePerformance item;

  const _ServiceRow({required this.item});

  @override
  Widget build(BuildContext context) {
    final sla = item.slaCompliancePercent ?? 0;
    final hasSla = (item.completedCount ?? 0) > 0;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 9),
      child: Row(
        children: [
          Expanded(
            flex: 3,
            child: Text(
              item.label ?? '',
              style: TextStyle(fontSize: 13.sp, color: AppColors.textPrimary),
            ),
          ),
          Expanded(
            child: Text(
              '${item.totalRequests ?? 0}',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 13.sp, color: AppColors.textSecondary),
            ),
          ),
          Expanded(
            child: Text(
              '${item.completedCount ?? 0}',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 13.sp, color: AppColors.textSecondary),
            ),
          ),
          Expanded(
            child: Center(
              child: hasSla
                  ? Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                decoration: BoxDecoration(
                  color: sla >= 70
                      ? AppColors.successLight
                      : sla >= 40
                      ? AppColors.priorityHighBg
                      : AppColors.priorityEmergencyBg,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  '$sla%',
                  style: TextStyle(
                    fontSize: 11.sp,
                    fontWeight: FontWeight.w600,
                    color: sla >= 70
                        ? AppColors.success
                        : sla >= 40
                        ? AppColors.high
                        : AppColors.emergency,
                  ),
                ),
              )
                  : Text('—', style: TextStyle(fontSize: 13.sp, color: AppColors.textTertiary)),
            ),
          ),
        ],
      ),
    );
  }
}

// ─── Technician Row ───────────────────────────────────────────────────────────

class _TechnicianRow extends StatelessWidget {
  final TopTechnicianPerformance tech;
  final int rank;

  const _TechnicianRow({required this.tech, required this.rank});

  String _initials(String? name) {
    if (name == null || name.isEmpty) return '?';
    final parts = name.trim().split(' ');
    if (parts.length >= 2) return '${parts[0][0]}${parts[1][0]}'.toUpperCase();
    return parts[0][0].toUpperCase();
  }

  Color _avatarColor(int rank) {
    switch (rank) {
      case 1: return AppColors.primaryLight;
      case 2: return AppColors.successLight;
      default: return AppColors.maintenanceInspectionBg;
    }
  }

  Color _avatarTextColor(int rank) {
    switch (rank) {
      case 1: return AppColors.primary;
      case 2: return AppColors.success;
      default: return AppColors.maintenanceInspectionText;
    }
  }

  @override
  Widget build(BuildContext context) {
    final sla = tech.slaCompliancePercent ?? 0;
    final avgMin = tech.avgResolutionMinutes ?? 0;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Row(
        children: [
          // Rank
          SizedBox(
            width: 20,
            child: Text(
              '$rank',
              style: TextStyle(
                fontSize: 11.sp,
                fontWeight: FontWeight.w600,
                color: AppColors.textTertiary,
              ),
            ),
          ),
          const SizedBox(width: 10),
          // Avatar
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: _avatarColor(rank),
              shape: BoxShape.circle,
            ),
            child: Center(
              child: Text(
                _initials(tech.fullName),
                style: TextStyle(
                  fontSize: 13.sp,
                  fontWeight: FontWeight.w600,
                  color: _avatarTextColor(rank),
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          // Name + meta
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  tech.fullName ?? '—',
                  style: TextStyle(
                    fontSize: 13.sp,
                    fontWeight: FontWeight.w500,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  avgMin > 0
                      ? AppLocalizations.of(context)!.reportAverageMinutes('$avgMin')
                      : AppLocalizations.of(context)!.reportNoResolutionTime,
                  style: TextStyle(fontSize: 11.sp, color: AppColors.textTertiary),
                ),
              ],
            ),
          ),
          // Stats
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                AppLocalizations.of(context)!.reportDoneCount('${tech.completedCount ?? 0}'),
                style: TextStyle(
                  fontSize: 13.sp,
                  fontWeight: FontWeight.w600,
                  color: AppColors.textPrimary,
                ),
              ),
              const SizedBox(height: 2),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                decoration: BoxDecoration(
                  color: sla == 100
                      ? AppColors.successLight
                      : sla >= 60
                      ? AppColors.priorityHighBg
                      : AppColors.priorityEmergencyBg,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  '$sla% SLA',
                  style: TextStyle(
                    fontSize: 11.sp,
                    fontWeight: FontWeight.w600,
                    color: sla == 100
                        ? AppColors.success
                        : sla >= 60
                        ? AppColors.high
                        : AppColors.emergency,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
