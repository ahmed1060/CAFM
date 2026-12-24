import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/utils/enum_catalog.dart';
import 'package:tameer_client/core/utils/enums.dart';

class StatusWidget extends StatelessWidget {
  final int id;
  final bool? isBold;

  const StatusWidget({super.key, required this.id, this.isBold});

  @override
  Widget build(BuildContext context) {
    final colors = AppColors.statusColors(_paletteForStatus(id));

    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: 10.w,
        vertical: isBold == true ? 6.h : 4.h,
      ),
      decoration: BoxDecoration(
        color: colors.background,
        borderRadius: BorderRadius.circular(AppRadii.md),
        border: Border.all(color: colors.border),
      ),
      child: EnumLabel(
        EnumGroup.workOrderStatus,
        id,
        style: _getTextStyle(colors.text),
      ),
    );
  }

  WorkOrderStatusPalette _paletteForStatus(int statusId) {
    switch (WorkOrderStatusEnum.fromIdOrNull(statusId)) {
      case WorkOrderStatusEnum.submitted:
      case WorkOrderStatusEnum.responding:
        return WorkOrderStatusPalette.pending;
      case WorkOrderStatusEnum.pendingReview:
        return WorkOrderStatusPalette.waitingParts;
      case WorkOrderStatusEnum.assigned:
      case WorkOrderStatusEnum.reassigned:
        return WorkOrderStatusPalette.assigned;
      case WorkOrderStatusEnum.inProgress:
        return WorkOrderStatusPalette.inProgress;
      case WorkOrderStatusEnum.onHold:
        return WorkOrderStatusPalette.onHold;
      case WorkOrderStatusEnum.closed:
        return WorkOrderStatusPalette.completed;
      case null:
        // Added on the server after this build: its label, in gray.
        return WorkOrderStatusPalette.onHold;
    }
  }

  TextStyle _getTextStyle(Color color) {
    if (isBold == true) {
      return TextStyle(
        color: color,
        fontSize: 12.sp,
        height: 1.5,
        fontWeight: FontWeight.w500,
      );
    }
    return TextStyle(
      color: color,
      fontSize: 12.sp,
      height: 1.5,
      fontWeight: FontWeight.w400,
    );
  }
}
