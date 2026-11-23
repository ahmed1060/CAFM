import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/routes/app_router.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class ScanQRPage extends StatefulWidget {
  const ScanQRPage({super.key});

  @override
  State<ScanQRPage> createState() => _ScanQRPageState();
}

class _ScanQRPageState extends State<ScanQRPage>
    with SingleTickerProviderStateMixin {
  late final AnimationController _pulseCtrl;
  late final Animation<double> _pulseAnim;
  late final Animation<double> _fadeAnim;

  @override
  void initState() {
    super.initState();
    _pulseCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2400),
    )..repeat(reverse: true);

    _pulseAnim = Tween<double>(
      begin: 0.94,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _pulseCtrl, curve: Curves.easeInOut));
    _fadeAnim = Tween<double>(
      begin: 0.5,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _pulseCtrl, curve: Curves.easeInOut));
  }

  @override
  void dispose() {
    _pulseCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      body: SafeArea(
        child: Column(
          children: [
            const Spacer(),
            // ── Hero QR Illustration ─────────────────────────────
            AnimatedBuilder(
              animation: _pulseCtrl,
              builder: (_, child) =>
                  Transform.scale(scale: _pulseAnim.value, child: child),
              child: _QRHeroWidget(fadeAnim: _fadeAnim),
            ),

            Text(
              AppLocalizations.of(context)!.camera_will_open_auto,
              style: TextStyle(fontSize: 11.sp, color: AppColors.textTertiary),
            ),
            const SizedBox(height: 32),

            // ── CTA Button ───────────────────────────────────────
            _ScanButton(
              onTap: () => context.router.push(const ScanSplashRoute()),
            ),

            // ── Subtle hint below button ──────────────────────────
            const Spacer(),
          ],
        ),
      ),
    );
  }
}

// ─── QR Hero Illustration ─────────────────────────────────────────────────────
class _QRHeroWidget extends StatelessWidget {
  final Animation<double> fadeAnim;

  const _QRHeroWidget({required this.fadeAnim});

  @override
  Widget build(BuildContext context) {
    return Stack(
      alignment: Alignment.center,
      children: [
        // Outer glow ring
        AnimatedBuilder(
          animation: fadeAnim,
          builder: (_, __) => Container(
            width: 220,
            height: 220,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              gradient: RadialGradient(
                colors: [
                  AppColors.primaryDark.withOpacity(0.10 * fadeAnim.value),
                  Colors.transparent,
                ],
              ),
            ),
          ),
        ),

        // Middle ring
        Container(
          width: 176,
          height: 176,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: AppColors.white,
            boxShadow: [
              BoxShadow(
                color: AppColors.primaryDark.withOpacity(0.12),
                blurRadius: 30,
                spreadRadius: 4,
              ),
              BoxShadow(
                color: AppColors.textPrimary.withOpacity(0.06),
                blurRadius: 16,
                offset: const Offset(0, 6),
              ),
            ],
          ),
        ),

        // QR Code custom painter
        SizedBox(
          width: 110,
          height: 110,
          child: CustomPaint(painter: _QRCodePainter()),
        ),

        // Corner scan brackets overlaid on the QR
        const SizedBox(
          width: 140,
          height: 140,
          child: CustomPaint(
            painter: _CornerBracketPainter(color: AppColors.primaryDark),
          ),
        ),
      ],
    );
  }
}

// ─── CTA Scan Button ──────────────────────────────────────────────────────────
class _ScanButton extends StatefulWidget {
  final VoidCallback onTap;

  const _ScanButton({required this.onTap});

  @override
  State<_ScanButton> createState() => _ScanButtonState();
}

class _ScanButtonState extends State<_ScanButton>
    with SingleTickerProviderStateMixin {
  late final AnimationController _ctrl;
  late final Animation<double> _scale;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 120),
      lowerBound: 0,
      upperBound: 1,
    );
    _scale = Tween<double>(
      begin: 1,
      end: 0.96,
    ).animate(CurvedAnimation(parent: _ctrl, curve: Curves.easeOut));
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ScaleTransition(
      scale: _scale,
      child: GestureDetector(
        onTapDown: (_) => _ctrl.forward(),
        onTapUp: (_) {
          _ctrl.reverse();
          widget.onTap();
        },
        onTapCancel: () => _ctrl.reverse(),
        child: Container(
          width: double.infinity,
          height: 58,
          margin: const EdgeInsets.symmetric(horizontal: 20),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [AppColors.primaryDark, AppColors.primary],
              begin: Alignment.centerLeft,
              end: Alignment.centerRight,
            ),
            borderRadius: BorderRadius.circular(16),
            boxShadow: [
              BoxShadow(
                color: AppColors.primaryDark.withOpacity(0.35),
                blurRadius: 18,
                offset: const Offset(0, 8),
              ),
            ],
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Icon(
                Icons.qr_code_scanner_rounded,
                color: AppColors.white,
                size: 22,
              ),
              const SizedBox(width: 12),
              Text(
                AppLocalizations.of(context)!.start_scan,
                style: TextStyle(
                  color: AppColors.white,
                  fontSize: 17.sp,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 0.3,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ─── QR Code Painter (decorative) ────────────────────────────────────────────
class _QRCodePainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final teal = AppColors.primaryDark;
    final p = Paint()
      ..color = teal
      ..style = PaintingStyle.fill;

    final cell = size.width / 9;

    // simple QR-like grid pattern
    final pattern = [
      [1, 1, 1, 1, 1, 1, 1, 0, 0],
      [1, 0, 0, 0, 0, 0, 1, 0, 1],
      [1, 0, 1, 1, 1, 0, 1, 0, 0],
      [1, 0, 1, 1, 1, 0, 1, 0, 1],
      [1, 0, 1, 1, 1, 0, 1, 0, 1],
      [1, 0, 0, 0, 0, 0, 1, 0, 0],
      [1, 1, 1, 1, 1, 1, 1, 0, 1],
      [0, 0, 0, 0, 0, 0, 0, 0, 1],
      [0, 1, 1, 0, 1, 0, 1, 1, 1],
    ];

    for (int r = 0; r < 9; r++) {
      for (int c = 0; c < 9; c++) {
        if (pattern[r][c] == 1) {
          final rect = RRect.fromRectAndRadius(
            Rect.fromLTWH(c * cell + 1, r * cell + 1, cell - 2, cell - 2),
            const Radius.circular(2),
          );
          canvas.drawRRect(rect, p);
        }
      }
    }
  }

  @override
  bool shouldRepaint(_) => false;
}

// ─── Corner Bracket Painter ───────────────────────────────────────────────────
class _CornerBracketPainter extends CustomPainter {
  final Color color;

  const _CornerBracketPainter({required this.color});

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..strokeWidth = 3
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;

    const r = 10.0;
    const arm = 22.0;
    final w = size.width;
    final h = size.height;

    void corner(double x, double y, double dx, double dy) {
      final path = Path();
      path.moveTo(x + dx * arm, y);
      path.lineTo(x + dx * r, y);
      path.arcToPoint(
        Offset(x, y + dy * r),
        radius: const Radius.circular(r),
        clockwise: dx * dy < 0,
      );
      path.lineTo(x, y + dy * arm);
      canvas.drawPath(path, paint);
    }

    corner(0, 0, 1, 1);
    corner(w, 0, -1, 1);
    corner(0, h, 1, -1);
    corner(w, h, -1, -1);
  }

  @override
  bool shouldRepaint(_) => false;
}
