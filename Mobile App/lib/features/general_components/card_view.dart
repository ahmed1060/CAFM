import 'package:flutter/material.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';

/// Card surface aligned with design reference (--radius-lg, border rgba(0,0,0,0.10)).
class CardView extends StatelessWidget {
  final Color? backColor;
  final Color? splashColor;
  final double? radius;
  final double? elevation;
  final void Function()? onTap;
  final bool? withoutBorder;
  /// Defaults to design token card padding (~16).
  /// Use [EdgeInsets.zero] when the child already applies inset padding.
  final EdgeInsetsGeometry? padding;
  final Widget child;

  const CardView({
    super.key,
    this.backColor,
    required this.child,
    this.onTap,
    this.radius,
    this.elevation,
    this.splashColor,
    this.withoutBorder,
    this.padding,
  });

  @override
  Widget build(BuildContext context) {
    final r = radius ?? AppRadii.lg;
    final effectivePadding = padding ?? AppSpacing.cardPadding(context);

    final shape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(r),
      side: withoutBorder == true
          ? BorderSide.none
          : const BorderSide(color: AppColors.border),
    );

    Widget inner = Padding(
      padding: effectivePadding,
      child: child,
    );

    if (onTap != null) {
      inner = InkWell(
        borderRadius: BorderRadius.circular(r),
        onTap: onTap,
        splashColor: splashColor != null
            ? splashColor!.withAlpha(30)
            : AppColors.primary.withAlpha(26),
        child: inner,
      );
    }

    return Material(
      color: backColor ?? AppColors.white,
      elevation: elevation ?? 1,
      shadowColor: Colors.black.withValues(alpha: 0.06),
      shape: shape,
      child: inner,
    );
  }
}
