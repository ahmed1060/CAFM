import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

class PriorityShip extends StatelessWidget {
  final int priority;
  final bool? isBold;

  const PriorityShip({super.key, required this.priority, this.isBold});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: EdgeInsets.symmetric(horizontal: 10.w, vertical: 4.h),
      decoration: BoxDecoration(
        color: _getBackgroundColor(),
        borderRadius: BorderRadius.circular(20.r),
      ),
      child: Text(
        _getText(context),
        style: _getTextStyle(),
      ),
    );
  }

  _getTextStyle() {
    if (isBold == true) {
      return TextStyle(color:  _getTextColor(), fontWeight: FontWeight.bold);
    } else {
      return TextStyle(color: _getTextColor(), fontSize: 11.sp);
    }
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
        return AppLocalizations.of(context)!.low;
    }
  }

  Color _getTextColor() {
    switch (priority) {
      case 1:
        return Colors.red;
      case 2:
        return Colors.redAccent;
      case 3:
        return Colors.blue;
      case 4:
        return Colors.black54;
      default:
        return Colors.black54;
    }
  }

  Color _getBackgroundColor() {
    switch (priority) {
      case 1:
        return Colors.green.shade100;
      case 2:
        return Colors.green.shade100;
      case 3:
        return Colors.blue.shade100;
      case 4:
        return Colors.black12;
      default:
        return Colors.black12;
    }
  }
}
