import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

import 'app_colors.dart';

/// Typography from [Tameer_Mobile_App_Design_Reference.html] (Typography §).
/// System stack: SF on iOS, Roboto on Android. Weights **500** (headings /
/// labels / buttons) and **400** (body / inputs / meta).
class AppTypography {
  AppTypography._();

  static String get displayFont =>
      Platform.isIOS ? '.SF Pro Display' : 'Roboto';

  static String get textFont => Platform.isIOS ? '.SF Pro Text' : 'Roboto';

  static String get monoFont => Platform.isIOS ? 'SF Mono' : 'monospace';

  /// Line heights: 1.5 for prose; KPI uses 1.2 in the reference.
  static TextStyle _style({
    required String fontFamily,
    required double fontSize,
    required FontWeight fontWeight,
    required double height,
    Color? color,
    double? letterSpacing,
  }) {
    return TextStyle(
      fontFamily: fontFamily,
      fontSize: fontSize,
      fontWeight: fontWeight,
      height: height,
      color: color,
      letterSpacing: letterSpacing,
    );
  }

  // ----- Headings (all weight 500, height 1.5) -----
  /// H1 / Page titles (~20 logical px after scale).
  static TextStyle h1({Color? color}) => _style(
        fontFamily: displayFont,
        fontSize: 20.sp,
        fontWeight: FontWeight.w500,
        height: 1.5,
        color: color ?? AppColors.textPrimary,
      );

  /// H2 / Section headers.
  static TextStyle h2({Color? color}) => _style(
        fontFamily: displayFont,
        fontSize: 17.sp,
        fontWeight: FontWeight.w500,
        height: 1.5,
        color: color ?? AppColors.textPrimary,
      );

  /// H3 / Card titles.
  static TextStyle h3({Color? color}) => _style(
        fontFamily: textFont,
        fontSize: 16.sp,
        fontWeight: FontWeight.w500,
        height: 1.5,
        color: color ?? AppColors.textPrimary,
      );

  /// H4 / Subsection.
  static TextStyle h4({Color? color}) => _style(
        fontFamily: textFont,
        fontSize: 14.sp,
        fontWeight: FontWeight.w500,
        height: 1.5,
        color: color ?? AppColors.textPrimary,
      );

  /// Body / label emphasis / button labels · 500.
  static TextStyle bodyButton({Color? color}) => _style(
        fontFamily: textFont,
        fontSize: 14.sp,
        fontWeight: FontWeight.w500,
        height: 1.5,
        color: color ?? AppColors.textPrimary,
      );

  /// Default reading body · 400.
  static TextStyle body({Color? color}) => _style(
        fontFamily: textFont,
        fontSize: 14.sp,
        fontWeight: FontWeight.w400,
        height: 1.5,
        color: color ?? AppColors.textPrimary,
      );

  /// Input text — same size as body, weight 400.
  static TextStyle input({Color? color}) => body(color: color);

  /// Small / meta (timestamps, IDs, bottom nav labels).
  static TextStyle meta({Color? color}) => _style(
        fontFamily: textFont,
        fontSize: 12.sp,
        fontWeight: FontWeight.w400,
        height: 1.5,
        color: color ?? AppColors.textSecondary,
      );

  /// XSmall / captions and chip-sized labels.
  static TextStyle caption({Color? color}) => _style(
        fontFamily: textFont,
        fontSize: 11.sp,
        fontWeight: FontWeight.w400,
        height: 1.45,
        color: color ?? AppColors.textSecondary,
      );

  /// Large KPI numbers.
  static TextStyle numericKpi({Color? color}) => _style(
        fontFamily: displayFont,
        fontSize: 26.sp,
        fontWeight: FontWeight.w500,
        height: 1.2,
        color: color ?? AppColors.primary,
      );

  // Compatibility aliases used across the codebase
  static TextStyle bodyLarge({Color? color}) => body(color: color);

  /// Prefer [body]; kept for older widgets that assumed slightly smaller UI.
  static TextStyle bodyRegular({Color? color}) => body(color: color);

  static TextStyle bodySmall({Color? color}) => meta(color: color);

  static TextStyle code({Color? color}) => _style(
        fontFamily: monoFont,
        fontSize: 12.sp,
        fontWeight: FontWeight.w500,
        height: 1.5,
        color: color ?? AppColors.textPrimary,
      );

  static TextStyle assetSerial({Color? color}) => _style(
        fontFamily: monoFont,
        fontSize: 11.sp,
        fontWeight: FontWeight.w500,
        height: 1.45,
        color: color ?? AppColors.textPrimary,
      );

  static TextTheme textTheme({Color? primary, Color? secondary}) {
    final primaryColor = primary ?? AppColors.textPrimary;
    final secondaryColor = secondary ?? AppColors.textSecondary;

    return TextTheme(
      displayLarge: h1(color: primaryColor),
      displayMedium: h2(color: primaryColor),
      displaySmall: h3(color: primaryColor),
      headlineLarge: h1(color: primaryColor),
      headlineMedium: h2(color: primaryColor),
      headlineSmall: h3(color: primaryColor),
      titleLarge: h3(color: primaryColor),
      titleMedium: h4(color: primaryColor),
      titleSmall: bodyButton(color: primaryColor),
      bodyLarge: body(color: primaryColor),
      bodyMedium: body(color: secondaryColor),
      bodySmall: meta(color: secondaryColor),
      labelLarge: bodyButton(color: primaryColor),
      labelMedium: meta(color: secondaryColor),
      labelSmall: caption(color: secondaryColor),
    );
  }
}
