import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

import '../utils/responsive.dart';

/// Spacing / radii from [Tameer_Mobile_App_Design_Reference.html] (spacing §).
abstract final class AppSpacing {
  AppSpacing._();

  /// Page horizontal gutter: 16 phone, slightly wider on tablet.
  static double pageHorizontal(BuildContext context) =>
      ResponsiveLayout.isTablet(context) ? 24.w : 16.w;

  /// Vertical gap between major sections (header → KPIs → list).
  static double sectionGap(BuildContext context) => 24.h;

  /// Between cards in vertical lists.
  static double listItemGap(BuildContext context) => 12.h;

  /// Icon ↔ label, chip ↔ number.
  static double inlineGap(BuildContext context) => 8.w;

  /// Card interior target 16–20px; default 16.
  static EdgeInsets cardPadding(BuildContext context) =>
      EdgeInsets.all(16.w);
}

/// Corner radii (--radius-sm … --radius-xl in design reference).
abstract final class AppRadii {
  AppRadii._();

  static double get sm => 6.r;

  /// Inputs, small controls.
  static double get md => 8.r;

  /// Default cards, buttons.
  static double get lg => 10.r;

  /// Hero teal headers, large feature cards.
  static double get xl => 14.r;
}
