import 'package:flutter/material.dart';
import '../../../../l10n/app_localizations.dart';
import '../onboarding_screen.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class Page1Welcome extends StatelessWidget {
  final AppLocalizations l10n;
  final bool dark;

  const Page1Welcome({super.key, required this.l10n, required this.dark});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24),
      child: Column(
        children: [
          Expanded(
            flex: 3,
            child: Center(child: _PersonIllustration()),
          ),
          Expanded(
            flex: 2,
            child: Column(
              children: [
                Text(
                  l10n.onboardingStaff1Title,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 28.sp,
                    fontWeight: FontWeight.w800,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 10),
                Text(
                  l10n.onboardingStaff1Subtitle,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 16.sp,
                    fontWeight: FontWeight.w600,
                    color: AppColors.primary,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  l10n.onboardingStaff1Body,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 15.sp,
                    height: 1.6,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _PersonIllustration extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 220,
      height: 220,
      child: Stack(
        alignment: Alignment.center,
        children: [
          // Top-left circle (head left person)
          Positioned(
            top: 20,
            left: 30,
            child: _Circle(size: 80, color: AppColors.primaryLight),
          ),
          // Top-right circle (head right person)
          Positioned(
            top: 20,
            right: 30,
            child: _Circle(size: 72, color: AppColors.primaryLight),
          ),
          // Left body circle
          Positioned(
            top: 80,
            left: 10,
            child: _Circle(size: 90, color: AppColors.primaryLight.withOpacity(0.75)),
          ),
          // Right body circle
          Positioned(
            top: 80,
            right: 10,
            child: _Circle(size: 90, color: AppColors.primaryLight.withOpacity(0.65)),
          ),
          // Center (main person)
          Positioned(
            top: 55,
            child: _Circle(size: 96, color: AppColors.primary),
          ),
          // Bottom circle (body main)
          Positioned(
            bottom: 10,
            child: _Circle(size: 72, color: AppColors.primary),
          ),
        ],
      ),
    );
  }
}

class _Circle extends StatelessWidget {
  final double size;
  final Color color;

  const _Circle({required this.size, required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(color: color, shape: BoxShape.circle),
    );
  }
}
