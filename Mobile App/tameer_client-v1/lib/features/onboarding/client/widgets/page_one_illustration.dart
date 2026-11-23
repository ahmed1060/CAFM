import 'package:flutter/material.dart';

class PageOneIllustration extends StatelessWidget {
  const PageOneIllustration({super.key});

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 260,
      height: 220,
      child: CustomPaint(
        painter: _BuildingPainter(),
      ),
    );
  }
}

class _BuildingPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final tealDark = const Color(0xFF2A7F8F);
    final tealMid = const Color(0xFF3A9FAF);
    final tealLight = const Color(0xFF4DB8CA).withOpacity(0.6);

    final paintDark = Paint()..color = tealDark;
    final paintMid = Paint()..color = tealMid;
    final paintLight = Paint()..color = tealLight;

    final radius = const Radius.circular(8);

    // Left building
    canvas.drawRRect(
      RRect.fromLTRBR(30, 80, 140, size.height, radius),
      paintLight,
    );

    // Right building
    canvas.drawRRect(
      RRect.fromLTRBR(150, 95, 240, size.height, radius),
      paintLight,
    );

    // Center tall building
    canvas.drawRRect(
      RRect.fromLTRBR(80, 30, 185, size.height, radius),
      paintDark,
    );

    // Windows - center building
    final windowPaint = Paint()..color = Colors.white.withOpacity(0.6);
    final windowRadius = const Radius.circular(4);

    // Top row windows
    for (int i = 0; i < 2; i++) {
      canvas.drawRRect(
        RRect.fromLTRBR(
          100 + i * 38.0, 55, 128 + i * 38.0, 80, windowRadius,
        ),
        windowPaint,
      );
    }

    // Second row
    for (int i = 0; i < 3; i++) {
      canvas.drawRRect(
        RRect.fromLTRBR(
          90 + i * 32.0, 92, 116 + i * 32.0, 115, windowRadius,
        ),
        windowPaint,
      );
    }

    // Third row
    for (int i = 0; i < 3; i++) {
      canvas.drawRRect(
        RRect.fromLTRBR(
          90 + i * 32.0, 128, 116 + i * 32.0, 150, windowRadius,
        ),
        windowPaint,
      );
    }

    // Windows - left building
    for (int i = 0; i < 2; i++) {
      canvas.drawRRect(
        RRect.fromLTRBR(
          50 + i * 38.0, 105, 75 + i * 38.0, 128, windowRadius,
        ),
        windowPaint,
      );
    }
    for (int i = 0; i < 2; i++) {
      canvas.drawRRect(
        RRect.fromLTRBR(
          50 + i * 38.0, 142, 75 + i * 38.0, 162, windowRadius,
        ),
        windowPaint,
      );
    }

    // Windows - right building
    for (int i = 0; i < 2; i++) {
      canvas.drawRRect(
        RRect.fromLTRBR(
          162 + i * 32.0, 118, 185 + i * 32.0, 138, windowRadius,
        ),
        windowPaint,
      );
    }
    for (int i = 0; i < 2; i++) {
      canvas.drawRRect(
        RRect.fromLTRBR(
          162 + i * 32.0, 152, 185 + i * 32.0, 170, windowRadius,
        ),
        windowPaint,
      );
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
