import 'dart:ffi';

import 'package:flutter/material.dart';

import '../../core/theme/app_colors.dart';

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
      height: height ?? 50,
      width: width,
      child: ElevatedButton(
        style: ButtonStyle(
          padding: WidgetStatePropertyAll(padding),
          shape: WidgetStateProperty.all<RoundedRectangleBorder>(
            RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(borderRadius??8),
              side: borderColor != null  ? BorderSide(
                color: borderColor!,
              ): BorderSide.none,
            ),
          ),

          backgroundColor:
              WidgetStateProperty.all<Color>(color ?? AppColors.primary),
          elevation: WidgetStateProperty.all<double>(5),
        ),
        onPressed: press,
        child: Text(
          text,
          style: textStyle ??
              Theme.of(context).textTheme.bodyLarge?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.bold,
                fontSize: 15,
              ),
          textAlign: TextAlign.center,
        ),
      ),
    );
  }
}
