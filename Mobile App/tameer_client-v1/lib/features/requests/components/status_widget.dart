import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/utils/enums.dart';

import '../../../l10n/app_localizations.dart';

class StatusWidget extends StatelessWidget {
  final int id;
  final bool? isBold;

  const StatusWidget({super.key, required this.id, this.isBold});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: 10.w,
        vertical: isBold == true ? 6.h : 4.h,
      ),
      decoration: BoxDecoration(
        color: _getBackgroundColor(),
        borderRadius: BorderRadius.circular(20.r),
      ),
      child: Text(_getText(context), style: _getTextStyle()),
    );
  }

  _getTextStyle() {
    if (isBold == true) {
      return TextStyle(
        color: _getTextColor(),
        fontSize: 12.sp,
        fontWeight: FontWeight.bold,
      );
    } else {
      return TextStyle(color: _getTextColor(), fontSize: 11.sp);
    }
  }

  String _getText(BuildContext context) {
    return WorkOrderStatusEnum.fromId(id).getName(context);
  }

  Color _getTextColor() {
    return Colors.red;
  }

  Color _getBackgroundColor() {
    return Colors.green.shade100;
  }
}
