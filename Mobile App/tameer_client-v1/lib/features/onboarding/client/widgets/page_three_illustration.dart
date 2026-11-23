import 'package:flutter/material.dart';

import '../../../../l10n/app_localizations.dart';

class PageThreeIllustration extends StatelessWidget {
  final AppLocalizations l10n;

  const PageThreeIllustration({super.key, required this.l10n});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Container(
        width: 220,
        height: 300,
        decoration: BoxDecoration(
          color: Colors.white.withOpacity(0.15),
          borderRadius: BorderRadius.circular(36),
          border: Border.all(
            color: Colors.white.withOpacity(0.3),
            width: 2,
          ),
        ),
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(26),
            child: Container(
              color: Colors.white,
              padding: const EdgeInsets.all(16),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  // Notch bar
                  Container(
                    width: 40,
                    height: 5,
                    margin: const EdgeInsets.only(bottom: 20),
                    decoration: BoxDecoration(
                      color: Colors.grey.withOpacity(0.3),
                      borderRadius: BorderRadius.circular(3),
                    ),
                  ),
                  _StatusCard(
                    label: l10n.statusCompleted,
                    dotColor: const Color(0xFF4CAF50),
                    bgColor: const Color(0xFFE8F5E9),
                    textColor: const Color(0xFF2E7D32),
                  ),
                  const SizedBox(height: 10),
                  _StatusCard(
                    label: l10n.statusInProgress,
                    dotColor: const Color(0xFF2196F3),
                    bgColor: const Color(0xFFE3F2FD),
                    textColor: const Color(0xFF1565C0),
                  ),
                  const SizedBox(height: 10),
                  _StatusCard(
                    label: l10n.statusAssigned,
                    dotColor: const Color(0xFFFFC107),
                    bgColor: const Color(0xFFFFF8E1),
                    textColor: const Color(0xFFE65100),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _StatusCard extends StatelessWidget {
  final String label;
  final Color dotColor;
  final Color bgColor;
  final Color textColor;

  const _StatusCard({
    required this.label,
    required this.dotColor,
    required this.bgColor,
    required this.textColor,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: dotColor.withOpacity(0.3)),
      ),
      child: Row(
        children: [
          Container(
            width: 10,
            height: 10,
            decoration: BoxDecoration(
              color: dotColor,
              shape: BoxShape.circle,
            ),
          ),
          const SizedBox(width: 12),
          Text(
            label,
            style: TextStyle(
              color: textColor,
              fontSize: 13,
              overflow: TextOverflow.ellipsis,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}
