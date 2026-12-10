// lib/core/theme/app_colors.dart
import 'package:flutter/material.dart';

class AppColors {
  AppColors._();

  // =============================
  // Brand Colors (Tameer_Mobile_App_Design_Reference.html)
  // =============================
  /// Header, primary CTAs, active nav, and links (--teal).
  static const Color primary = Color(0xFF16697A);
  static const Color primaryDark = Color(0xFF0F5060);
  static const Color primaryLight = Color(0xFF2A8896);
  /// Icon/badge surface on primary cards (e.g. + button tile).
  static const Color primaryBadge = primaryLight;
  /// Stat tiles on primary header (semi-transparent surface on teal).
  static const Color primaryStatSurface = Color(0x26FFFFFF);
  static const Color primarySurface = Color(0xFFD7EEF3);
  static const Color primarySurfaceSelected = Color(0xFFEAF6F8);
  /// Links / emphasized interactive teal (subset of palette).
  static const Color actionTeal = primary;

  /// Info accent (--blue).
  static const Color secondary = Color(0xFF3B82F6);
  static const Color secondaryDark = Color(0xFF2563EB);
  static const Color secondaryLight = Color(0xFF60A5FA);
  static const Color secondarySurface = Color(0xFFEFF6FF);

  static const Color accent = Color(0x33FFFFFF);

  static const Color primaryColor = primary;
  static const Color primaryBlue = secondary;

  // =============================
  // Neutral Grays (design tokens)
  // =============================
  static const Color gray50 = Color(0xFFF9FAFB);
  static const Color gray100 = Color(0xFFF3F4F6);
  static const Color gray200 = Color(0xFFE5E7EB);
  static const Color gray300 = Color(0xFFD1D5DB);
  static const Color gray400 = Color(0xFF9CA3AF);
  static const Color gray500 = Color(0xFF6B7280);
  static const Color gray600 = Color(0xFF4B5563);
  static const Color gray700 = Color(0xFF374151);
  static const Color gray800 = Color(0xFF1F2937);
  static const Color gray900 = Color(0xFF111827);

  // =============================
  // Background Colors
  // =============================
  /// App chrome behind white cards (--bg when using grey page chrome).
  static const Color pageBackground = Color(0xFFF7F8FA);

  /// Light surface for skeletons etc. (--muted #ECECF0 in reference grids).
  static const Color mutedSurface = Color(0xFFECECF0);
  static const Color backgroundHome = pageBackground;
  static const Color background = pageBackground;
  static const Color backgroundDark = Color(0xFF0E1F24);
  static const Color surface = Color(0xFFFFFFFF);
  static const Color surfaceDark = Color(0xFF1E2E33);
  static const Color scaffoldBackground = pageBackground;
  static const Color lightGrey = mutedSurface;
  static const Color ghostSurface = Color(0xFFE9EBEF);

  // =============================
  // Text Colors
  // =============================
  /// Default body (--fg).
  static const Color textPrimary = Color(0xFF0A0A0A);
  /// Secondary / captions (--fg-muted in reference palette).
  static const Color textSecondary = Color(0xFF717182);
  static const Color textTertiary = gray400;
  static const Color textPrimaryDark = Color(0xFFFFFFFF);
  static const Color textSecondaryDark = Color(0xFFB0D6DD);
  static const Color textGrey = textSecondary;
  static const Color darkText = textPrimary;
  static const Color textLabel = gray700;
  static const Color textBody = textSecondary;
  static const Color textPlaceholder = gray400;

  // =============================
  // Semantic Status Colors
  // =============================
  static const Color success = Color(0xFF16A34A);
  static const Color warning = Color(0xFFF59E0B);
  static const Color error = Color(0xFFD4183D);
  static const Color info = secondary;
  static const Color successLight = Color(0xFFD1FAE5);
  static const Color green = success;
  static const Color orange = warning;
  static const Color red = error;
  static const Color teal = actionTeal;

  // Ticket / PPM status
  static const Color statusPendingBg = Color(0xFFFEF3C7);
  static const Color statusPendingText = Color(0xFF92400E);
  static const Color statusPendingBorder = Color(0xFFFDE68A);

  static const Color statusAssignedBg = Color(0xFFE0E7FF);
  static const Color statusAssignedText = Color(0xFF3730A3);
  static const Color statusAssignedBorder = Color(0xFFC7D2FE);

  static const Color statusInProgressBg = Color(0xFFDBEAFE);
  static const Color statusInProgressText = Color(0xFF1E40AF);
  static const Color statusInProgressBorder = Color(0xFFBFDBFE);

  static const Color statusCompletedBg = Color(0xFFD1FAE5);
  static const Color statusCompletedText = Color(0xFF065F46);
  static const Color statusCompletedBorder = Color(0xFFA7F3D0);

  static const Color statusOverdueBg = Color(0xFFFEE2E2);
  static const Color statusOverdueText = Color(0xFF991B1B);
  static const Color statusOverdueBorder = Color(0xFFFECACA);

  static const Color statusOnHoldBg = gray100;
  static const Color statusOnHoldText = gray700;
  static const Color statusOnHoldBorder = gray300;

  // Priority levels
  static const Color priorityEmergencyBg = Color(0xFFFEE2E2);
  static const Color priorityEmergencyText = Color(0xFF991B1B);
  static const Color priorityEmergencyBorder = Color(0xFFFECACA);

  static const Color priorityHighBg = Color(0xFFFFEDD5);
  static const Color priorityHighText = Color(0xFFC2410C);
  static const Color priorityHighBorder = Color(0xFFFED7AA);

  static const Color priorityMediumBg = Color(0xFFFEF3C7);
  static const Color priorityMediumText = Color(0xFF92400E);
  static const Color priorityMediumBorder = Color(0xFFFDE68A);

  static const Color priorityLowBg = Color(0xFFE0E7FF);
  static const Color priorityLowText = Color(0xFF3730A3);
  static const Color priorityLowBorder = Color(0xFFC7D2FE);

  // Maintenance types
  static const Color maintenancePpmBg = Color(0xFFCCFBF1);
  static const Color maintenancePpmText = Color(0xFF115E59);
  static const Color maintenanceCorrectiveBg = priorityHighBg;
  static const Color maintenanceCorrectiveText = priorityHighText;
  static const Color maintenanceEmergencyBg = priorityEmergencyBg;
  static const Color maintenanceEmergencyText = priorityEmergencyText;
  static const Color maintenanceInspectionBg = Color(0xFFE9D5FF);
  static const Color maintenanceInspectionText = Color(0xFF6B21A8);

  // Legacy aliases used in analytics/reports
  static const Color emergency = priorityEmergencyText;
  static const Color high = priorityHighText;
  static const Color medium = statusInProgressText;
  static const Color low = priorityLowText;
  static const Color ppm = statusInProgressText;
  static const Color cm = maintenanceCorrectiveText;
  static const Color completed = Color(0xFF065F46);
  static const Color highPriority = priorityHighBg;
  static const Color highPriorityText = priorityHighText;

  // =============================
  // Border & Field Colors
  // =============================
  /// Matches reference border rgba(0,0,0,0.10).
  static const Color border = Color(0x1A000000);
  static const Color borderDark = Color(0xFF2F4A52);
  static const Color borderGrey = border;
  static const Color inputFill = Color(0xFFF3F3F5);
  static const Color inputBorder = gray200;
  static const Color progressBackground = Color(0xFFE9EDF2);
  static const Color divider = gray200;

  // =============================
  // Utility Colors
  // =============================
  static const Color transparent = Colors.transparent;
  static const Color white = Color(0xFFFFFFFF);
  static const Color black = Color(0xFF000000);
  static const Color colorShadowButton = gray100;
  static const Color shadow = Color(0x0D000000);

  static ({Color background, Color text, Color border}) statusColors(
    WorkOrderStatusPalette palette,
  ) {
    switch (palette) {
      case WorkOrderStatusPalette.pending:
        return (
          background: priorityHighBg,
          text: priorityHighText,
          border: priorityHighBorder,
        );
      case WorkOrderStatusPalette.waitingParts:
        return (
          background: statusPendingBg,
          text: statusPendingText,
          border: statusPendingBorder,
        );
      case WorkOrderStatusPalette.assigned:
        return (
          background: statusAssignedBg,
          text: statusAssignedText,
          border: statusAssignedBorder,
        );
      case WorkOrderStatusPalette.inProgress:
        return (
          background: statusInProgressBg,
          text: statusInProgressText,
          border: statusInProgressBorder,
        );
      case WorkOrderStatusPalette.completed:
        return (
          background: statusCompletedBg,
          text: statusCompletedText,
          border: statusCompletedBorder,
        );
      case WorkOrderStatusPalette.overdue:
        return (
          background: statusOverdueBg,
          text: statusOverdueText,
          border: statusOverdueBorder,
        );
      case WorkOrderStatusPalette.onHold:
        return (
          background: statusOnHoldBg,
          text: statusOnHoldText,
          border: statusOnHoldBorder,
        );
    }
  }

  static ({Color background, Color text, Color border}) priorityColors(int id) {
    switch (id) {
      case 1:
        return (
          background: priorityEmergencyBg,
          text: priorityEmergencyText,
          border: priorityEmergencyBorder,
        );
      case 2:
        return (
          background: priorityHighBg,
          text: priorityHighText,
          border: priorityHighBorder,
        );
      case 3:
        return (
          background: priorityMediumBg,
          text: priorityMediumText,
          border: priorityMediumBorder,
        );
      default:
        return (
          background: priorityLowBg,
          text: priorityLowText,
          border: priorityLowBorder,
        );
    }
  }
}

enum WorkOrderStatusPalette {
  pending,
  waitingParts,
  assigned,
  inProgress,
  completed,
  overdue,
  onHold,
}
