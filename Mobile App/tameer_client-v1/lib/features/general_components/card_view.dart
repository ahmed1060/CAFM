import 'package:flutter/material.dart';

import '../../core/theme/app_colors.dart';

class CardView extends StatelessWidget {
  final Color? backColor;
  final Color? splashColor;
  final double? radius;
  final double? elevation;
  final Function? onTap;
  final bool? withoutBorder;
  final Widget child;

  const CardView({
    super.key,
    this.backColor,
    required this.child,
    this.onTap,
    this.radius,
    this.elevation,
    this.splashColor, this.withoutBorder,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: backColor ?? AppColors.white,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 5,
            offset: const Offset(0, 2),
          ),
        ],
        borderRadius: BorderRadius.circular(radius ?? 12.0), // Rounded corners
        border: withoutBorder == true? null: Border.all(color: const Color(0xffE5E7EB)),
      ),
      child: onTap != null ? _buildOnTap() : child,
    );

    return Material(
      color: backColor ?? AppColors.white,
      borderRadius: BorderRadius.circular(radius ?? 12.0),
      // Rounded corners
      elevation: elevation ?? 4.0,
      shadowColor: AppColors.colorShadowButton,
      child: onTap != null ? _buildOnTap() : child,
    );
  }

  _buildOnTap() {
    return InkWell(
      onTap: () {
        onTap!();
      },
      splashColor: splashColor != null
          ? splashColor!.withAlpha(30)
          : Colors.black26.withAlpha(30),
      // Optional: customize the ripple color
      borderRadius: BorderRadius.circular(radius ?? 12.0),
      child: child,
    );
  }
}
