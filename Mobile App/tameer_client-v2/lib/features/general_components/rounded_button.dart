import 'package:flutter/material.dart';

import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';

class RoundedButton extends StatelessWidget {
  final String text;
  final VoidCallback? press;
  final bool disabled;
  final bool showArrowIcon;
  final Color? color;
  final Color? borderColor;
  final double? borderRadius;
  final TextStyle? textStyle;
  final double? height;
  final double? width;
  final EdgeInsetsGeometry? padding;

  const RoundedButton({
    super.key,
    required this.text,
    this.press,
    this.color,
    this.borderColor,
    this.borderRadius,
    this.textStyle,
    this.width,
    this.height,
    this.showArrowIcon = true,
    this.disabled = false,
    this.padding,
  });

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: height ?? 48.h,
      width: width,
      child: ElevatedButton(
        style: ButtonStyle(
          padding: WidgetStatePropertyAll(padding),
          elevation: WidgetStateProperty.all<double>(2),
          shape: WidgetStateProperty.all<RoundedRectangleBorder>(
            RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(
                borderRadius ?? AppRadii.lg,
              ),
              side: borderColor != null
                  ? BorderSide(color: borderColor!)
                  : BorderSide.none,
            ),
          ),
          backgroundColor: WidgetStateProperty.all<Color>(
            color ?? AppColors.primary,
          ),
        ),
        onPressed: disabled ? null : press,
        child: Text(
          text,
          style: textStyle ??
              AppTypography.bodyButton(color: AppColors.white),
          textAlign: TextAlign.center,
        ),
      ),
    );
  }
}
