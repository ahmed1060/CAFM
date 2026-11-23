import 'package:flutter/material.dart';
import '../../../../l10n/app_localizations.dart';
import '../onboarding_screen.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class Page2Scan extends StatelessWidget {
  final AppLocalizations l10n;
  final bool dark;

  const Page2Scan({super.key, required this.l10n, required this.dark});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24),
      child: Column(
        children: [
          Expanded(
            flex: 3,
            child: Center(child: _PhoneQRIllustration(hint: l10n.onboarding2ScanHint)),
          ),
          Expanded(
            flex: 2,
            child: Column(
              children: [
                Text(
                  l10n.onboardingStaff2Title,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 28.sp,
                    fontWeight: FontWeight.w800,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 10),
                Text(
                  l10n.onboardingStaff2Subtitle,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 16.sp,
                    fontWeight: FontWeight.w600,
                    color: AppColors.primary,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  l10n.onboardingStaff2Body,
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

class _PhoneQRIllustration extends StatelessWidget {
  final String hint;

  const _PhoneQRIllustration({required this.hint});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 210,
      height: 340,
      decoration: BoxDecoration(
        color: AppColors.gray900,
        borderRadius: BorderRadius.circular(38),
        boxShadow: [
          BoxShadow(
            color: AppColors.textPrimary.withOpacity(0.3),
            blurRadius: 32,
            offset: const Offset(0, 14),
          ),
        ],
      ),
      child: Padding(
        padding: const EdgeInsets.all(10),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(29),
          child: Container(
            color: AppColors.textPrimary,
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                // QR scanner frame
                Stack(
                  alignment: Alignment.center,
                  children: [
                    // QR code placeholder
                    Container(
                      width: 120,
                      height: 120,
                      decoration: BoxDecoration(
                        color: AppColors.white,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: CustomPaint(painter: _QRDotsPainter()),
                    ),
                    // Corner brackets
                    SizedBox(
                      width: 155,
                      height: 155,
                      child: CustomPaint(painter: _CornerBracketsPainter()),
                    ),
                  ],
                ),
                const SizedBox(height: 20),
                Text(
                  hint,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: AppColors.white,
                    fontSize: 11.sp,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _QRDotsPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()..color = AppColors.textPrimary;
    final r = const Radius.circular(4);
    final s = 14.0; // dot size
    final g = 10.0; // gap

    // Corner squares (finder patterns)
    final positions = [
      Offset(10, 10),
      Offset(size.width - 10 - s, 10),
      Offset(10, size.height - 10 - s),
    ];
    for (final p in positions) {
      canvas.drawRRect(RRect.fromLTRBR(p.dx, p.dy, p.dx + s, p.dy + s, r), paint);
    }

    // Center dot
    canvas.drawRRect(
      RRect.fromLTRBR(
        size.width / 2 - 7,
        size.height / 2 - 7,
        size.width / 2 + 7,
        size.height / 2 + 7,
        r,
      ),
      paint,
    );

    // Some random data dots
    final dots = [
      Offset(size.width - 24, size.height - 24),
      Offset(size.width - 24, size.height - 44),
      Offset(size.width - 44, size.height - 24),
      Offset(38, size.height - 38),
      Offset(38, size.height - 58),
    ];
    for (final d in dots) {
      canvas.drawRRect(
        RRect.fromLTRBR(d.dx, d.dy, d.dx + 10, d.dy + 10, const Radius.circular(3)),
        paint,
      );
    }
  }

  @override
  bool shouldRepaint(_) => false;
}

class _CornerBracketsPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = AppColors.warning
      ..strokeWidth = 4
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round;

    const len = 24.0;
    const r = 10.0;

    // Top-left
    canvas.drawLine(Offset(r, 0), Offset(r + len, 0), paint);
    canvas.drawLine(Offset(0, r), Offset(0, r + len), paint);
    canvas.drawArc(const Rect.fromLTWH(0, 0, r * 2, r * 2), 3.14159, 3.14159 / 2, false, paint);

    // Top-right
    canvas.drawLine(Offset(size.width - r - len, 0), Offset(size.width - r, 0), paint);
    canvas.drawLine(Offset(size.width, r), Offset(size.width, r + len), paint);
    canvas.drawArc(Rect.fromLTWH(size.width - r * 2, 0, r * 2, r * 2), -3.14159 / 2, 3.14159 / 2, false, paint);

    // Bottom-left
    canvas.drawLine(Offset(r, size.height), Offset(r + len, size.height), paint);
    canvas.drawLine(Offset(0, size.height - r - len), Offset(0, size.height - r), paint);
    canvas.drawArc(Rect.fromLTWH(0, size.height - r * 2, r * 2, r * 2), 3.14159 / 2, 3.14159 / 2, false, paint);

    // Bottom-right
    canvas.drawLine(Offset(size.width - r - len, size.height), Offset(size.width - r, size.height), paint);
    canvas.drawLine(Offset(size.width, size.height - r - len), Offset(size.width, size.height - r), paint);
    canvas.drawArc(Rect.fromLTWH(size.width - r * 2, size.height - r * 2, r * 2, r * 2), 0, 3.14159 / 2, false, paint);
  }

  @override
  bool shouldRepaint(_) => false;
}
