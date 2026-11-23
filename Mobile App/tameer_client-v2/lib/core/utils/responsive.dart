import 'dart:ui';

import 'package:flutter/material.dart';

/// Helpers for phone/tablet layout compatibility (App Store iPad review).
class ResponsiveLayout {
  ResponsiveLayout._();

  static const Size phoneDesignSize = Size(375, 812);
  static const double tabletBreakpoint = 600;

  static bool isTablet(BuildContext context) {
    return MediaQuery.sizeOf(context).shortestSide >= tabletBreakpoint;
  }

  static bool isTabletFromView() {
    final view = PlatformDispatcher.instance.views.first;
    final logicalWidth = view.physicalSize.width / view.devicePixelRatio;
    final logicalHeight = view.physicalSize.height / view.devicePixelRatio;
    return logicalWidth >= tabletBreakpoint ||
        logicalHeight >= tabletBreakpoint;
  }

  /// Match [ScreenUtilInit.designSize] to the device width on tablets so `.sp`
  /// does not scale text ~2x and cause overlapping layouts on iPad.
  static Size designSizeForDevice() {
    final view = PlatformDispatcher.instance.views.first;
    final logicalWidth = view.physicalSize.width / view.devicePixelRatio;
    final logicalHeight = view.physicalSize.height / view.devicePixelRatio;
    final shortestSide =
        logicalWidth < logicalHeight ? logicalWidth : logicalHeight;
    if (shortestSide >= tabletBreakpoint) {
      return Size(logicalWidth, logicalHeight);
    }
    return phoneDesignSize;
  }

  /// Keep primary content from stretching edge-to-edge on large tablets.
  static Widget constrainTabletWidth({
    required BuildContext context,
    required Widget child,
    double maxWidth = 720,
  }) {
    if (!isTablet(context)) return child;
    return constrainMaxWidthCentered(child: child, maxWidth: maxWidth);
  }

  /// Centered column cap for auth forms etc. (all form factors).
  static Widget constrainMaxWidthCentered({
    required Widget child,
    double maxWidth = 720,
  }) {
    return Align(
      alignment: Alignment.topCenter,
      child: ConstrainedBox(
        constraints: BoxConstraints(maxWidth: maxWidth),
        child: child,
      ),
    );
  }

  static Widget appBuilder(BuildContext context, Widget? child) {
    if (child == null) return const SizedBox.shrink();

    if (!isTablet(context)) return child;

    final systemScale = MediaQuery.textScalerOf(context).scale(1);
    final clampedScale = systemScale.clamp(0.85, 1.0);

    return MediaQuery(
      data: MediaQuery.of(context).copyWith(
        textScaler: TextScaler.linear(clampedScale),
      ),
      child: child,
    );
  }
}
