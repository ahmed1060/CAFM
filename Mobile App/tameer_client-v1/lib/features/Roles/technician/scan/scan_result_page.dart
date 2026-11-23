import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';

import '../../../../domain/entities/orders/scan_qrcode_response.dart';
import '../../../../l10n/app_localizations.dart';

@RoutePage()
class ScanResultPage extends StatelessWidget {
  final AssetInfo assetInfo;
  final MaintenanceSchedule? maintenanceSchedule;
  const ScanResultPage({super.key, required this.assetInfo, required this.maintenanceSchedule});

  static const Color primaryGreen  = Color(0xFF22C55E);
  static const Color lightGreen    = Color(0xFFDCFCE7);
  static const Color primaryBlue   = Color(0xFF3B82F6);
  static const Color lightBlue     = Color(0xFFEFF6FF);
  static const Color textPrimary   = Color(0xFF111827);
  static const Color textSecondary = Color(0xFF6B7280);
  static const Color pageBg        = Color(0xFFF9FAFB);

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
          style: const TextStyle(
              color: textPrimary, fontWeight: FontWeight.w600, fontSize: 17),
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
                      style: const TextStyle(
                          fontSize: 16,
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
                        style: const TextStyle(
                            color: primaryGreen,
                            fontWeight: FontWeight.w600,
                            fontSize: 14),
                      ),
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 16),

            // ── Maintenance Schedule Card ──
            if(maintenanceSchedule?.nextMaintenance != null || maintenanceSchedule?.lastMaintenance != null)
              _SectionCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.build_outlined,
                          color: primaryBlue, size: 22),
                      const SizedBox(width: 10),
                      Text(l10n.maintenanceSchedule,
                          style: const TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w700,
                              color: textPrimary)),
                    ],
                  ),
                  const SizedBox(height: 16),

                  // Last Maintenance
                  if(maintenanceSchedule?.lastMaintenance != null)
                  _MaintenanceCard(
                    color: lightBlue,
                    iconColor: primaryBlue,
                    textColor: primaryBlue,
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
                        color: Color(0xFFF3F4F6), shape: BoxShape.circle),
                    child: const Icon(Icons.info_outline_rounded,
                        color: textSecondary, size: 24),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l10n.noWorkOrder,
                            style: const TextStyle(
                                fontSize: 15,
                                fontWeight: FontWeight.w700,
                                color: textPrimary)),
                        const SizedBox(height: 4),
                        Text(
                          l10n.noWorkOrderSubtitle,
                          style: const TextStyle(
                              fontSize: 13,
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
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      boxShadow: [
        BoxShadow(
          color: Colors.black.withOpacity(0.05),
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
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label,
              style: const TextStyle(fontSize: 14, color: Color(0xFF6B7280))),
          valueWidget ??
              Text(value ?? '',
                  style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF111827))),
        ],
      ),
    );
  }
}

class _Divider extends StatelessWidget {
  const _Divider();
  @override
  Widget build(BuildContext context) =>
      const Divider(height: 1, color: Color(0xFFF3F4F6));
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
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label,
                  style: TextStyle(
                      color: textColor,
                      fontSize: 13,
                      fontWeight: FontWeight.w500)),
              const SizedBox(height: 4),
              Text(date,
                  style: TextStyle(
                      color: textColor,
                      fontSize: 16,
                      fontWeight: FontWeight.w700)),
              const SizedBox(height: 4),
              Text(note,
                  style: TextStyle(
                      color: textColor,
                      fontSize: 13,
                      fontWeight: FontWeight.w500)),
            ],
          ),
        ],
      ),
    );
  }
}