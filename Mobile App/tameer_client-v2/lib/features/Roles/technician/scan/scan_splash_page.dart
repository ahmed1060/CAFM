import 'dart:math';

import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/domain/entities/orders/scan_qrcode_response.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';

import '../../../../l10n/app_localizations.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

@RoutePage()
class ScanSplashPage extends StatefulWidget {

  const ScanSplashPage({super.key});

  @override
  State<ScanSplashPage> createState() => _ScanSplashPageState();
}

class _ScanSplashPageState extends State<ScanSplashPage>
    with TickerProviderStateMixin {
  bool _torchEnabled = false;
  bool _hasResult = false;
  String _resultText = '';
  final MobileScannerController _scannerController = MobileScannerController();
  final ordersBloc = getIt<OrdersBloc>();
  final loading = LoadingOverlay();

  // Scan-line animation
  late final AnimationController _lineCtrl;
  late final Animation<double> _lineAnim;

  // Success pulse animation
  late final AnimationController _pulseCtrl;
  late final Animation<double> _pulseAnim;

  @override
  void initState() {
    super.initState();

    _lineCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 2200),
    )..repeat(reverse: true);

    _lineAnim = CurvedAnimation(parent: _lineCtrl, curve: Curves.easeInOut);

    _pulseCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 600),
    );

    _pulseAnim = Tween<double>(
      begin: 1.0,
      end: 1.06,
    ).animate(CurvedAnimation(parent: _pulseCtrl, curve: Curves.easeOut));
  }

  @override
  void dispose() {
    _lineCtrl.dispose();
    _pulseCtrl.dispose();
    _scannerController.dispose();
    _scannerController.stop();
    loading.hide();
    super.dispose();
  }

  void _onQRDetected(String value) {
    if (_hasResult) return;
    HapticFeedback.mediumImpact();
    setState(() {
      _hasResult = true;
      _resultText = value;
    });
    _lineCtrl.stop();
    _pulseCtrl.forward().then((_) => _pulseCtrl.reverse());
  }

  void _resetScan() {
    setState(() {
      _hasResult = false;
      _resultText = '';
    });
    _lineCtrl.repeat(reverse: true);
  }

  @override
  Widget build(BuildContext context) {
    final size = MediaQuery.of(context).size;
    final viewfinderSize = size.width * 0.70;
    return BlocProvider(
      create: (context) => ordersBloc,
      child: BlocListener<OrdersBloc, OrdersState>(
        bloc: ordersBloc,
        listener: _listenToOrdersBloc,
        child: Scaffold(
          backgroundColor: AppColors.textPrimary,
          body: Stack(
            children: [
              // ── Camera feed (mock) ──────────────────────────────────────────
              Positioned.fill(
                child: MobileScanner(
                  controller: _scannerController, // MobileScannerController
                  onDetect: (capture) {
                    final barcode = capture.barcodes.first;
                    _onQRDetected(barcode.rawValue ?? '');
                  },
                ),
              ),

              // ── Dark overlay with cutout ────────────────────────────────────
              Positioned.fill(
                child: CustomPaint(
                  painter: _OverlayPainter(
                    viewfinderSize: viewfinderSize,
                    hasResult: _hasResult,
                  ),
                ),
              ),

              // ── Animated scan line (inside viewfinder) ─────────────────────
              if (!_hasResult)
                Center(
                  child: SizedBox(
                    width: viewfinderSize,
                    height: viewfinderSize,
                    child: AnimatedBuilder(
                      animation: _lineAnim,
                      builder: (_, __) {
                        return Align(
                          alignment: Alignment(0, (_lineAnim.value * 2) - 1),
                          child: Container(
                            height: 2,
                            margin: const EdgeInsets.symmetric(horizontal: 2),
                            decoration: BoxDecoration(
                              gradient: LinearGradient(
                                colors: [
                                  Colors.transparent,
                                  AppColors.white.withOpacity(0.85),
                                  Colors.transparent,
                                ],
                              ),
                              boxShadow: [
                                BoxShadow(
                                  color: AppColors.white.withOpacity(0.4),
                                  blurRadius: 8,
                                  spreadRadius: 2,
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                ),

              // ── Corner brackets ─────────────────────────────────────────────
              Center(
                child: ScaleTransition(
                  scale: _pulseAnim,
                  child: SizedBox(
                    width: viewfinderSize,
                    height: viewfinderSize,
                    child: CustomPaint(
                      painter: _CornerPainter(
                        color: _hasResult
                            ? AppColors.success
                            : AppColors.white,
                      ),
                    ),
                  ),
                ),
              ),

              // ── Top bar ─────────────────────────────────────────────────────
              SafeArea(
                child: Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 20,
                    vertical: 12,
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      _CircleButton(
                        icon: Icons.arrow_back_ios_new_rounded,
                        onTap: () => Navigator.maybePop(context),
                      ),
                      Text(
                        AppLocalizations.of(context)!.scan_qr_code,
                        style: TextStyle(
                          color: AppColors.white,
                          fontSize: 17.sp,
                          fontWeight: FontWeight.w600,
                          letterSpacing: 0.3,
                        ),
                      ),
                      _CircleButton(
                        icon: _torchEnabled
                            ? Icons.flashlight_on_rounded
                            : Icons.flashlight_off_rounded,
                        onTap: () =>
                            setState(() => _torchEnabled = !_torchEnabled),
                        active: _torchEnabled,
                      ),
                    ],
                  ),
                ),
              ),

              // ── Hint text ───────────────────────────────────────────────────
              Positioned(
                bottom: 220,
                left: 0,
                right: 0,
                child: AnimatedOpacity(
                  opacity: _hasResult ? 0 : 1,
                  duration: const Duration(milliseconds: 300),
                  child: Column(
                    children: [
                      Text(
                        AppLocalizations.of(context)!.scan_hint,
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: AppColors.white.withOpacity(0.7),
                          fontSize: 15.sp,
                          fontWeight: FontWeight.w400,
                          letterSpacing: 0.2,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        AppLocalizations.of(context)!.scan_hint_tap,
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: AppColors.white.withOpacity(0.38),
                          fontSize: 11.sp,
                        ),
                      ),
                    ],
                  ),
                ),
              ),

              // ── Result bottom sheet ─────────────────────────────────────────
              AnimatedPositioned(
                duration: const Duration(milliseconds: 420),
                curve: Curves.easeOutCubic,
                bottom: _hasResult ? 0 : -260,
                left: 0,
                right: 0,
                child: _ResultSheet(text: _resultText, onRescan: _resetScan),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _listenToOrdersBloc(BuildContext context, OrdersState state) {
    if (state is OrdersLoadingState) {
      loading.show(context);
    } else if (state is QrcodeScannedState) {
      loading.hide();
      if (state.result.hasOpenWorkOrder == true ) {
        context.router.replace(
          OrderDetailsRoute(
            orderId: state.result.order?.id ?? 0,
            workType: state.result.order?.workOrderType ?? 0,
          ),
        );
      } else {
        context.router.replace( ScanResultRoute(maintenanceSchedule: state.result.maintenanceSchedule,assetInfo: state.result.assetInfo!),);
      }
    } else if (state is OrdersFailedWithException) {
      loading.hide();
      AlertMessages(context).
      showError(state.exception);
    } else if (state is OrdersErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
    } else {
      loading.hide();
    }
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Result bottom sheet
// ─────────────────────────────────────────────────────────────────────────────

class _ResultSheet extends StatelessWidget {
  final String text;
  final VoidCallback onRescan;

  const _ResultSheet({required this.text, required this.onRescan});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.fromLTRB(24, 28, 24, 44),
      decoration: const BoxDecoration(
        color: AppColors.gray900,
        borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // drag handle
          Center(
            child: Container(
              width: 36,
              height: 4,
              margin: const EdgeInsets.only(bottom: 24),
              decoration: BoxDecoration(
                color: AppColors.white.withOpacity(0.12),
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),

          Row(
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: AppColors.success.withOpacity(0.15),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.check_rounded,
                  color: AppColors.success,
                  size: 20,
                ),
              ),
              const SizedBox(width: 12),
              Text(
                AppLocalizations.of(context)!.code_detected,
                style: TextStyle(
                  color: AppColors.white,
                  fontSize: 16.sp,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),

          const SizedBox(height: 16),

          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: AppColors.white.withOpacity(0.05),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppColors.white.withOpacity(0.1)),
            ),
            child: Text(
              text,
              style: TextStyle(
                color: AppColors.white.withOpacity(0.7),
                fontSize: 13.sp,
                height: 1.5,
                fontFamily: 'monospace',
              ),
            ),
          ),

          const SizedBox(height: 20),

          Row(
            children: [
              Expanded(
                child: _SheetButton(
                  label: AppLocalizations.of(context)!.proceed,
                  icon: Icons.task_alt_outlined,
                  onTap: () {
                    context.read<OrdersBloc>().add(ScanQrCodeEvent(text));
                  },
                  outlined: true,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _SheetButton(
                  label: AppLocalizations.of(context)!.scan_again,
                  icon: Icons.qr_code_scanner_rounded,
                  onTap: onRescan,
                  outlined: false,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _SheetButton extends StatelessWidget {
  final String label;
  final IconData icon;
  final VoidCallback onTap;
  final bool outlined;

  const _SheetButton({
    required this.label,
    required this.icon,
    required this.onTap,
    required this.outlined,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 14),
        decoration: BoxDecoration(
          color: outlined ? Colors.transparent : AppColors.white,
          borderRadius: BorderRadius.circular(12),
          border: outlined ? Border.all(color: AppColors.white.withOpacity(0.24)) : null,
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              icon,
              size: 18,
              color: outlined ? AppColors.white.withOpacity(0.7) : AppColors.textPrimary,
            ),
            const SizedBox(width: 8),
            Text(
              label,
              style: TextStyle(
                color: outlined ? AppColors.white.withOpacity(0.7) : AppColors.textPrimary,
                fontWeight: FontWeight.w600,
                fontSize: 15.sp,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// Small circle icon button in top bar
// ─────────────────────────────────────────────────────────────────────────────

class _CircleButton extends StatelessWidget {
  final IconData icon;
  final VoidCallback onTap;
  final bool active;

  const _CircleButton({
    required this.icon,
    required this.onTap,
    this.active = false,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: 42,
        height: 42,
        decoration: BoxDecoration(
          color: active
              ? AppColors.white.withOpacity(0.18)
              : AppColors.white.withOpacity(0.08),
          shape: BoxShape.circle,
          border: Border.all(color: AppColors.white.withOpacity(0.12)),
        ),
        child: Icon(icon, color: AppColors.white, size: 18),
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────────────
// CustomPainter: dark overlay with a transparent square cutout
// ─────────────────────────────────────────────────────────────────────────────

class _OverlayPainter extends CustomPainter {
  final double viewfinderSize;
  final bool hasResult;

  _OverlayPainter({required this.viewfinderSize, required this.hasResult});

  @override
  void paint(Canvas canvas, Size size) {
    final cx = size.width / 2;
    final cy = size.height / 2;
    final half = viewfinderSize / 2;
    final r = 16.0;

    final outer = Path()..addRect(Rect.fromLTWH(0, 0, size.width, size.height));
    final inner = Path()
      ..addRRect(
        RRect.fromRectAndRadius(
          Rect.fromLTRB(cx - half, cy - half, cx + half, cy + half),
          Radius.circular(r),
        ),
      );

    final overlay = Path.combine(PathOperation.difference, outer, inner);
    canvas.drawPath(overlay, Paint()..color = AppColors.textPrimary.withOpacity(0.65));
  }

  @override
  bool shouldRepaint(_OverlayPainter old) =>
      old.hasResult != hasResult || old.viewfinderSize != viewfinderSize;
}

// ─────────────────────────────────────────────────────────────────────────────
// CustomPainter: four corner brackets
// ─────────────────────────────────────────────────────────────────────────────

class _CornerPainter extends CustomPainter {
  final Color color;

  _CornerPainter({required this.color});

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..strokeWidth = 3.5
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;

    const radius = 14.0;
    const arm = 28.0;
    final w = size.width;
    final h = size.height;

    void corner(double x, double y, double dx, double dy) {
      final path = Path();
      // horizontal arm
      path.moveTo(x + dx * arm, y);
      path.lineTo(x + dx * radius, y);
      // arc
      path.arcToPoint(
        Offset(x, y + dy * radius),
        radius: const Radius.circular(radius),
        clockwise: dx * dy < 0,
      );
      // vertical arm
      path.lineTo(x, y + dy * arm);
      canvas.drawPath(path, paint);
    }

    // top-left
    corner(0, 0, 1, 1);
    // top-right
    corner(w, 0, -1, 1);
    // bottom-left
    corner(0, h, 1, -1);
    // bottom-right
    corner(w, h, -1, -1);
  }

  @override
  bool shouldRepaint(_CornerPainter old) => old.color != color;
}
