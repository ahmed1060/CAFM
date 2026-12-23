import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';

import '../../../../domain/entities/orders/scan_qrcode_response.dart';
import '../../../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/features/spare_parts/machine_parts_page.dart';

@RoutePage()
class ScanResultPage extends StatelessWidget {
  final AssetInfo assetInfo;
  final MaintenanceSchedule? maintenanceSchedule;
  const ScanResultPage({super.key, required this.assetInfo, required this.maintenanceSchedule});

  static const Color primaryGreen  = AppColors.success;
  static const Color lightGreen    = AppColors.successLight;
  static const Color lightBlue     = AppColors.secondarySurface;
  static const Color textPrimary   = AppColors.gray900;
  static const Color textSecondary = AppColors.textSecondary;
  static const Color pageBg        = AppColors.gray50;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;

    return Scaffold(
      backgroundColor: pageBg,
      appBar: AppBar(
        backgroundColor: pageBg,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios_new_rounded,
              color: textPrimary, size: 20),
          onPressed: () => Navigator.of(context).pop(),
        ),
        title: Text(
          l10n.assetDetails,
          style: TextStyle(
              color: textPrimary, fontWeight: FontWeight.w600, fontSize: 17.sp),
        ),
        centerTitle: true,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
        child: Column(
          children: [
            const SizedBox(height: 12),

            // ── Check Icon ──
            Container(
              width: 80,
              height: 80,
              decoration: const BoxDecoration(
                  color: lightGreen, shape: BoxShape.circle),
              child: const Icon(Icons.check_circle_outline_rounded,
                  color: primaryGreen, size: 44),
            ),
            const SizedBox(height: 24),

            // ── Asset Information Card ──
            _SectionCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(l10n.assetInformation,
                      style: TextStyle(
                          fontSize: 16.sp,
                          fontWeight: FontWeight.w700,
                          color: textPrimary)),
                  const SizedBox(height: 16),
                  _InfoRow(label: l10n.assetId,  value: assetInfo.assetId??''),
                  const _Divider(),
                  _InfoRow(label: l10n.type,     value: assetInfo.type??''),
                  const _Divider(),
                  _InfoRow(label: l10n.location, value: assetInfo.location??''),
                  const _Divider(),
                  _InfoRow(
                    label: l10n.status,
                    valueWidget: Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 14, vertical: 6),
                      decoration: BoxDecoration(
                        color: lightGreen,
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        assetInfo.statusLabel??'',
                        style: TextStyle(
                            color: primaryGreen,
                            fontWeight: FontWeight.w600,
                            fontSize: 15.sp),
                      ),
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 16),

            // V7 parts catalog: the machine's spare parts (shown for an Industrial asset only)
            if (assetInfo.id != null) ...[
              MachinePartsButton(assetId: assetInfo.id!),
              const SizedBox(height: 12),
            ],

            // ── Maintenance Schedule Card ──
            if(maintenanceSchedule?.nextMaintenance != null || maintenanceSchedule?.lastMaintenance != null)
              _SectionCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.build_outlined,
                          color: AppColors.secondary, size: 22),
                      const SizedBox(width: 10),
                      Text(l10n.maintenanceSchedule,
                          style: TextStyle(
                              fontSize: 16.sp,
                              fontWeight: FontWeight.w700,
                              color: textPrimary)),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Last Maintenance
                  if(maintenanceSchedule?.lastMaintenance != null)
                  _MaintenanceCard(
                    color: lightBlue,
                    iconColor: AppColors.secondary,
                    textColor: AppColors.secondary,
                    label: l10n.lastMaintenance,
                    date: maintenanceSchedule?.lastMaintenance?.date??'',
                    note: maintenanceSchedule?.lastMaintenance?.description??'',
                  ),

                  const SizedBox(height: 12),

                  // Next Maintenance
                  if(maintenanceSchedule?.nextMaintenance != null)
                    _MaintenanceCard(
                    color: lightGreen,
                    iconColor: primaryGreen,
                    textColor: primaryGreen,
                    label: l10n.nextMaintenance,
                      date: maintenanceSchedule?.nextMaintenance?.date??'',
                      note: maintenanceSchedule?.nextMaintenance?.description??'',
                  ),
                ],
              ),
            ),

            const SizedBox(height: 16),

            // ── No Work Order Card ──
            _SectionCard(
              child: Row(
                children: [
                  Container(
                    width: 48,
                    height: 48,
                    decoration: const BoxDecoration(
                        color: AppColors.gray100, shape: BoxShape.circle),
                    child: const Icon(Icons.info_outline_rounded,
                        color: textSecondary, size: 24),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l10n.noWorkOrder,
                            style: TextStyle(
                                fontSize: 15.sp,
                                fontWeight: FontWeight.w700,
                                color: textPrimary)),
                        const SizedBox(height: 4),
                        Text(
                          l10n.noWorkOrderSubtitle,
                          style: TextStyle(
                              fontSize: 13.sp,
                              color: textSecondary,
                              height: 1.4),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 24),
          ],
        ),
      ),
    );
  }
}

// ── Reusable Widgets ──────────────────────────

class _SectionCard extends StatelessWidget {
  final Widget child;
  const _SectionCard({required this.child});

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(18),
    decoration: BoxDecoration(
      color: AppColors.white,
      borderRadius: BorderRadius.circular(16),
      boxShadow: [
        BoxShadow(
          color: AppColors.textPrimary.withOpacity(0.05),
          blurRadius: 10,
          offset: const Offset(0, 2),
        ),
      ],
    ),
    child: child,
  );
}

class _InfoRow extends StatelessWidget {
  final String label;
  final String? value;
  final Widget? valueWidget;

  const _InfoRow({required this.label, this.value, this.valueWidget});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            flex: 2,
            child: Text(
              label,
              style: TextStyle(fontSize: 15.sp, color: AppColors.textSecondary),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            flex: 3,
            child: valueWidget ??
                Text(
                  value ?? '',
                  textAlign: TextAlign.end,
                  style: TextStyle(
                    fontSize: 15.sp,
                    fontWeight: FontWeight.w600,
                    color: AppColors.gray900,
                  ),
                ),
          ),
        ],
      ),
    );
  }
}

class _Divider extends StatelessWidget {
  const _Divider();
  @override
  Widget build(BuildContext context) =>
      const Divider(height: 1, color: AppColors.gray100);
}

class _MaintenanceCard extends StatelessWidget {
  final Color color;
  final Color iconColor;
  final Color textColor;
  final String label;
  final String date;
  final String note;

  const _MaintenanceCard({
    required this.color,
    required this.iconColor,
    required this.textColor,
    required this.label,
    required this.date,
    required this.note,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration:
      BoxDecoration(color: color, borderRadius: BorderRadius.circular(12)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.calendar_month_outlined, color: iconColor, size: 22),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label,
                    style: TextStyle(
                        color: textColor,
                        fontSize: 13.sp,
                        fontWeight: FontWeight.w500)),
                const SizedBox(height: 4),
                Text(date,
                    style: TextStyle(
                        color: textColor,
                        fontSize: 16.sp,
                        fontWeight: FontWeight.w700)),
                const SizedBox(height: 4),
                Text(note,
                    style: TextStyle(
                        color: textColor,
                        fontSize: 13.sp,
                        fontWeight: FontWeight.w500)),
              ],
            ),
          ),
        ],
      ),
    );
  }
}