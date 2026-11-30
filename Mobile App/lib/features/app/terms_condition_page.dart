import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import '../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

@RoutePage()
class TermsAndConditionsPage extends StatelessWidget {
  const TermsAndConditionsPage({super.key});

  static const Color primaryTeal  = AppColors.primary;
  static const Color textSecondary = AppColors.textSecondary;
  static const Color pageBg        = AppColors.gray100;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;

    return Scaffold(
      backgroundColor: pageBg,
      appBar: AppBar(
        backgroundColor: primaryTeal,
        foregroundColor: AppColors.white,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: AppColors.white, size: 22),
          onPressed: () => Navigator.of(context).pop(),
        ),
        title: Text(
          l10n.termsAndConditions,
          style: TextStyle(
            color: AppColors.white,
            fontWeight: FontWeight.w600,
            fontSize: 18.sp,
          ),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Container(
          decoration: BoxDecoration(
            color: AppColors.white,
            borderRadius: BorderRadius.circular(12),
            boxShadow: [
              BoxShadow(
                color: AppColors.textPrimary.withOpacity(0.05),
                blurRadius: 8,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // ── Last Updated ──
              Text(
                l10n.lastUpdated,
                style: TextStyle(fontSize: 13.sp, color: textSecondary),
              ),
              const SizedBox(height: 16),

              _BodyText(l10n.termsIntro),
              const SizedBox(height: 20),

              // Section 1
              _SectionTitle(l10n.section1Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section1Body),
              const SizedBox(height: 20),

              // Section 2
              _SectionTitle(l10n.section2Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section2Body),
              const SizedBox(height: 8),
              _BulletItem(l10n.section2Bullet1),
              _BulletItem(l10n.section2Bullet2),
              _BulletItem(l10n.section2Bullet3),
              _BulletItem(l10n.section2Bullet4),
              const SizedBox(height: 20),

              // Section 3
              _SectionTitle(l10n.section3Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section3Body),
              const SizedBox(height: 20),

              // Section 4
              _SectionTitle(l10n.section4Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section4Body),
              const SizedBox(height: 20),

              // Section 5
              _SectionTitle(l10n.section5Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section5Body),
              const SizedBox(height: 20),

              // Section 6
              _SectionTitle(l10n.section6Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section6Body),
              const SizedBox(height: 20),

              // Section 7
              _SectionTitle(l10n.section7Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section7Body),
              const SizedBox(height: 20),

              // Section 8
              _SectionTitle(l10n.section8Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section8Body),
              const SizedBox(height: 20),

              // Section 9
              _SectionTitle(l10n.section9Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section9Body),
              const SizedBox(height: 20),

              // Section 10
              _SectionTitle(l10n.section10Title),
              const SizedBox(height: 8),
              _BodyText(l10n.section10Body),
              const SizedBox(height: 10),
              _ContactLine(label: l10n.contactEmail,   value: l10n.contactEmailValue),
              _ContactLine(label: l10n.contactPhone,   value: l10n.contactPhoneValue),
              _ContactLine(label: l10n.contactAddress, value: l10n.contactAddressValue),

              const SizedBox(height: 24),
              const Divider(color: AppColors.border),
              const SizedBox(height: 16),

              // ── Footer ──
              Center(
                child: Text(
                  l10n.footerCopyright,
                  style: TextStyle(fontSize: 13.sp, color: textSecondary),
                ),
              ),
              const SizedBox(height: 4),
            ],
          ),
        ),
      ),
    );
  }
}

// ── Reusable Widgets ──────────────────────────

class _SectionTitle extends StatelessWidget {
  final String text;
  const _SectionTitle(this.text);

  @override
  Widget build(BuildContext context) => Text(
    text,
    style: TextStyle(
      fontSize: 16.sp,
      fontWeight: FontWeight.w700,
      color: AppColors.textPrimary,
    ),
  );
}

class _BodyText extends StatelessWidget {
  final String text;
  const _BodyText(this.text);

  @override
  Widget build(BuildContext context) => Text(
    text,
    style: TextStyle(
      fontSize: 15.sp,
      color: AppColors.textBody,
      height: 1.6,
    ),
  );
}

class _BulletItem extends StatelessWidget {
  final String text;
  const _BulletItem(this.text);

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Padding(
            padding: EdgeInsets.only(top: 6),
            child: CircleAvatar(radius: 3, backgroundColor: AppColors.textBody),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              text,
              style: TextStyle(
                  fontSize: 15.sp, color: AppColors.textBody, height: 1.5),
            ),
          ),
        ],
      ),
    );
  }
}

class _ContactLine extends StatelessWidget {
  final String label;
  final String value;
  const _ContactLine({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: RichText(
        text: TextSpan(
          style: TextStyle(
              fontSize: 15.sp, color: AppColors.textBody, height: 1.6),
          children: [
            TextSpan(
              text: '$label: ',
              style: TextStyle(fontWeight: FontWeight.w600),
            ),
            TextSpan(text: value),
          ],
        ),
      ),
    );
  }
}