import 'package:flutter/material.dart';
import 'package:tameer_client/features/requests/category_page.dart';

import '../../../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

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
        border: Border.all(color: AppColors.statusInProgressBorder),
      ),
      child: Row(
        children: [
          Icon(category.icon, color: category.iconColor, size: 20),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              '${strings.category}: ${category.serviceTypeEnum.getName(context)}',
              style: TextStyle(
                fontSize: 15.sp,
                fontWeight: FontWeight.w500,
                color: AppColors.statusInProgressText,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
