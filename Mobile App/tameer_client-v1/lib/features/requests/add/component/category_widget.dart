import 'package:flutter/material.dart';
import 'package:tameer_client/features/requests/category_page.dart';

import '../../../../l10n/app_localizations.dart';

class CategoryWidget extends StatelessWidget {
  final Category category;

  const CategoryWidget({super.key, required this.category});

  @override
  Widget build(BuildContext context) {
    final strings = Localizations.of<AppLocalizations>(
      context,
      AppLocalizations,
    )!;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: category.color, // Light blue background
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFBAE6FD)),
      ),
      child: Row(
        children: [
          Icon(category.icon, color: category.iconColor, size: 20),
          const SizedBox(width: 12),
          Text(
            '${strings.category}: ${category.serviceTypeEnum.getName(context)}',
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w500,
              color: Color(0xFF0C4A6E),
            ),
          ),
        ],
      ),
    );
  }
}
