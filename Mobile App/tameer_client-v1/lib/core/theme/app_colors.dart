// lib/core/theme/app_colors.dart
import 'package:flutter/material.dart';

class AppColors {
  // =============================
  // Primary Brand Colors (Teal Theme)
  // =============================
  static const Color primary = Color(
    0xFF0E5A6A,
  ); // Color(0xFF0D9488); //  Main teal (header, buttons)
  static const Color primaryDark = Color(0xFF0B5662); // Dark teal
  static const Color primaryLight = Color(0xFF4FA3B0); // Soft teal tint

  // =============================
  // Background Colors
  // =============================
  static const Color backgroundHome = Color(0xFFF5F5F5); // App background
  static const Color background = Color(0xFFF6F7F9);
  static const Color backgroundDark = Color(0xFF0E1F24);
  static const Color surface = Color(0xFFFFFFFF); // Cards
  static const Color surfaceDark = Color(0xFF1E2E33);

  // =============================
  // Text Colors
  // =============================
  static const Color textPrimary = Color(0xFF1C1C1C); // Main text
  static const Color textSecondary = Color(0xFF8A8A8A); // Sub text
  static const Color textPrimaryDark = Color(0xFFFFFFFF);
  static const Color textSecondaryDark = Color(0xFFB0D6DD);

  // =============================
  // Accent & Status Colors
  // =============================
  static const Color accent = Color(0x33FFFFFF); // Same as primary
  static const Color success = Color(0xFF2ECC71); // Done
  static const Color warning = Color(0xFFF39C12); // Pending
  static const Color error = Color(0xFFE74C3C); // Error
  static const Color info = Color(0xFF3498DB); // Info

  // =============================
  // Border & Field Colors
  // =============================
  static const Color border = Color(0xFFE3E6EA);
  static const Color borderDark = Color(0xFF2F4A52);
  static const Color inputFill = Color(0xFFF1F3F5);

  // =============================
  // Utility Colors
  // =============================
  static const Color transparent = Colors.transparent;
  static const Color white = Color(0xFFFFFFFF);
  static const Color black = Color(0xFF000000);

  // Shadows
  static const Color colorShadowButton = Color(
    0xFFF1F3F5,
  ); //Color.fromRGBO(0, 0, 0, 0.08);

  static const scaffoldBackground = Color(0xFFF5F5F7);  // 0xFFF5F6F8
  static const primaryBlue = Color(0xFF2F80ED);
  static const green = Color(0xFF27AE60);
  static const lightGrey = Color(0xFFF4F6F8);
  static const borderGrey = Color(0xFFE5E7EB);
  static const textGrey = Color(0xFF6B7280);
  static const darkText = Color(0xFF1F2937);

  static const orange = Color(0xFFF2994A);
  static const red = Color(0xFFEB5757);
  static const teal = Color(0xFF2D9C9C);
  static const progressBackground = Color(0xFFE9EDF2);

  static const primaryColor = Color(0xFF1F6E75);
  static const highPriority = Color(0xFFFFE4D5);
  static const highPriorityText = Color(0xFFE67E22);



  static const textTertiary = Color(0xFF9CA3AF);
  static const emergency = Color(0xFFE24B4A);
  static const high = Color(0xFFEF9F27);
  static const medium = Color(0xFF378ADD);
  static const low = Color(0xFF888780);
  static const successLight = Color(0xFFEAF3DE);
  static const ppm = Color(0xFF378ADD);
  static const cm = Color(0xFFD85A30);
  static const completed = Color(0xFF639922);
}
