import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/enum_catalog.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

class PriorityShip extends StatelessWidget {
  final int priority;
  final bool? isBold;

  const PriorityShip({super.key, required this.priority, this.isBold});

  @override
  Widget build(BuildContext context) {
    final colors = AppColors.priorityColors(priority);

    return Container(
      padding: EdgeInsets.symmetric(horizontal: 10.w, vertical: 4.h),
      decoration: BoxDecoration(
        color: colors.background,
        borderRadius: BorderRadius.circular(20.r),
        border: Border.all(color: colors.border),
      ),
      child: Text(
        _getText(context),
        style: _getTextStyle(colors.text),
      ),
    );
  }

  TextStyle _getTextStyle(Color color) {
    if (isBold == true) {
      return TextStyle(color: color, fontWeight: FontWeight.bold);
    }
    return TextStyle(color: color, fontSize: 11.sp);
  }

  String _getText(BuildContext context) {
    switch (priority) {
      case 1:
        return AppLocalizations.of(context)!.emergency;
      case 2:
        return AppLocalizations.of(context)!.high;
      case 3:
        return AppLocalizations.of(context)!.medium;
      case 4:
        return AppLocalizations.of(context)!.low;
      default:
        // Added on the server after this build: its own label, not "Low".
        return enumLabelById(context, EnumGroup.workOrderPriority, priority) ?? '—';
    }
  }
}
