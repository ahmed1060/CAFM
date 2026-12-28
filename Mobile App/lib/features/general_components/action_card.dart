import 'package:flutter/material.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import 'package:tameer_client/features/general_components/card_view.dart';

/// A card that opens a form: an icon, what it makes and one line under it.
class ActionCard extends StatelessWidget {
  final IconData icon;
  final Color color;
  final Color iconBackground;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  const ActionCard({
    super.key,
    required this.icon,
    required this.color,
    required this.iconBackground,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return CardView(
      elevation: 1,
      padding: EdgeInsets.zero,
      onTap: onTap,
      child: Padding(
        padding: AppSpacing.cardPadding(context),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            CircleAvatar(
              backgroundColor: iconBackground,
              child: Icon(icon, color: color),
            ),
            SizedBox(width: AppSpacing.listItemGap(context)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: AppTypography.h4()),
                  SizedBox(height: AppSpacing.inlineGap(context)),
                  Text(subtitle, style: AppTypography.meta()),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
