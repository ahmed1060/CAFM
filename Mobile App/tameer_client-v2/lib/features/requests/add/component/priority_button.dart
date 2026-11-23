
import 'package:flutter/material.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class PriorityButton extends StatelessWidget {
  final WorkOrderPriorityEnum priorityEnum;
  final String label;
  final bool isSelected;
  final VoidCallback onTap;

  const PriorityButton({
    super.key,
    required this.priorityEnum,
    required this.label,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.primarySurfaceSelected : AppColors.white,
          border: Border.all(
            color: isSelected ? AppColors.primary : AppColors.border,
            width: isSelected ? 2 : 1,
          ),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Text(
          label,
          textAlign: TextAlign.center,
          style: TextStyle(
            fontSize: 15.sp,
            fontWeight: FontWeight.w500,
            color: isSelected ? AppColors.primary : AppColors.textLabel,
          ),
        ),
      ),
    );
  }
}