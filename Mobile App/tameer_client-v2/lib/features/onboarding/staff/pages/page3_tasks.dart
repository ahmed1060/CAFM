import 'package:flutter/material.dart';

import '../../../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class Page3Tasks extends StatelessWidget {
  final AppLocalizations l10n;
  final bool dark;

  const Page3Tasks({super.key, required this.l10n, required this.dark});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24),
      child: Column(
        children: [
          Expanded(
            flex: 3,
            child: Center(
              child: _TaskPhoneMockup(l10n: l10n),
            ),
          ),
          Expanded(
            flex: 2,
            child: Column(
              children: [
                Text(
                  l10n.onboardingStaff3Title,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 28.sp,
                    fontWeight: FontWeight.w800,
                    color: AppColors.white,
                  ),
                ),
                const SizedBox(height: 10),
                Text(
                  l10n.onboardingStaff3Subtitle,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 16.sp,
                    fontWeight: FontWeight.w600,
                    color: AppColors.white,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  l10n.onboardingStaff3Body,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 15.sp,
                    height: 1.6,
                    color: AppColors.white.withOpacity(0.85),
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

class _TaskPhoneMockup extends StatelessWidget {
  final AppLocalizations l10n;

  const _TaskPhoneMockup({required this.l10n});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 230,
      height: 310,
      decoration: BoxDecoration(
        color: AppColors.white.withOpacity(0.15),
        borderRadius: BorderRadius.circular(38),
        border: Border.all(color: AppColors.white.withOpacity(0.35), width: 2.5),
      ),
      padding: const EdgeInsets.all(10),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(28),
        child: Container(
          color: AppColors.primary,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              // Notch
              Container(
                width: 40,
                height: 5,
                margin: const EdgeInsets.only(bottom: 16),
                decoration: BoxDecoration(
                  color: AppColors.white.withOpacity(0.25),
                  borderRadius: BorderRadius.circular(3),
                ),
              ),
              _TaskCard(
                title: l10n.task1Title,
                location: l10n.task1Location,
                dotColor: AppColors.priorityMediumText,
              ),
              const SizedBox(height: 8),
              _TaskCard(
                title: l10n.task2Title,
                location: l10n.task2Location,
                dotColor: AppColors.success,
              ),
              const SizedBox(height: 8),
              _TaskCard(
                title: l10n.task3Title,
                location: l10n.task3Location,
                dotColor: AppColors.secondary,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _TaskCard extends StatelessWidget {
  final String title;
  final String location;
  final Color dotColor;

  const _TaskCard({
    required this.title,
    required this.location,
    required this.dotColor,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.only(top: 3),
            child: Container(
              width: 10,
              height: 10,
              decoration: BoxDecoration(color: dotColor, shape: BoxShape.circle),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 11.sp,
                    fontWeight: FontWeight.w700,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  location,
                  style: TextStyle(
                    fontSize: 11.sp,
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
