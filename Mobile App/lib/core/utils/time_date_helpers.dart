import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:logger/logger.dart';
import 'package:intl/intl.dart';

import '../../l10n/app_localizations.dart';
import 'app_constants.dart';

class TimeDateHelper {
  static String timeZone = AppConstants.AFRICA_CAIRO_ZONE;

  static String getCurrentDateTime() {
    var format = DateFormat("yyyy-MM-dd HH:mm:ss");
    return format.format(DateTime.now());
  }

  static String getCurrentDateFormated(BuildContext context) {
    final now = DateTime.now();
     final formattedDate = DateFormat('EEEE, MMMM d, yyyy',AppLocalizations.of(context)!.localeName).format(now);
    //final formattedDate = DateFormat('EEE, MMM d, yyyy').format(now);
    return formattedDate; // Example: Wednesday, November 5, 2025
  }

  static String getCurrentTimeFormated() {
    final now = DateTime.now();
    final formattedTime = DateFormat('a hh:mm').format(now);
    return formattedTime; // Example: Wednesday, November 5, 2025
  }

  static DateTime getDateTime() {
    var format = DateFormat("yyyy-MM-dd HH:mm:ss");
    return format.parse(format.format(DateTime.now()));
  }

  static String getTime() {
    var format = DateFormat("hh:mm a");
    return format.format(DateTime.now());
  }

  static String getReadableDateWithDay(context) {
    DateTime now = DateTime.now();
    return DateFormat.yMMMEd(AppLocalizations.of(context)!.localeName)
        .format(now);
  }

  /// The server sends local times without a zone ("2026-12-24 16:23:18"); those stay as they
  /// are. A time that carries a zone (Z or +02:00) is moved to the phone's.
  static DateTime? safeParseDate(String? time, bool isUtc) {
    if (time == null || time.isEmpty) return null;

    final List<String> formats = [
      "yyyy-MM-dd'T'HH:mm:ss.SSS",
      "yyyy-MM-dd'T'HH:mm:ss.SSS",
      "yyyy-MM-dd'T'HH:mm:ss",
      "yyyy-MM-dd HH:mm:ss",
      "yyyy-MM-dd",
      "HH:mm:ss",
    ];
    for (final f in formats) {
      try {
        String datetime = time;
        if (isUtc) {
          // toLocal() changes only a time that carried a zone.
          return DateTime.parse(datetime).toLocal();
        } else {
          final date = DateFormat(f).parse(datetime);
          return isUtc ? date.toLocal() : date;
        }
      } catch (_) {}
    }
    return null; // nothing matched
  }

  static DateTime formatCheckDate(String time) {
    try {
      final parsed = safeParseDate(time, true);
      var formatTo = DateFormat("yyyy-MM-dd HH:mm:ss");
      final formated = formatTo.format(parsed!);
      return formatTo.parse(formated);
    } catch (e) {
      return DateTime.now();
    }
  }

  static String formatDateTime24(String? time, bool isUtc, String localeName) {
    if (time == null || time.isEmpty) return "--:--";
    try {
      final parsed = safeParseDate(time, isUtc);
      return DateFormat("HH:mm", localeName).format(parsed!);
    } catch (e) {
      return "--:--"; // fallback
    }
  }

  static String formatDateTime12(String? time, bool isUtc, String localeName) {
    if (time == null || time.isEmpty) return "--:--";
    try {
      final parsed = safeParseDate(time, isUtc);
      return DateFormat("hh:mm a", localeName).format(parsed!);
    } catch (e) {
      return "--:--"; // fallback
    }
  }

  static String formatMinutes(int minutes) {
    if (minutes >= 60) {
      final hours = minutes / 60;
      final min = minutes - (hours.toInt() * 60);
      if (min < 10) {
        if (hours < 10) {
          return "0${hours.floor()}:0$min";
        } else {
          return "${hours.floor()}:0$min";
        }
      } else {
        if (min < 10) {
          return "${hours.floor()}:0$min";
        } else {
          return "${hours.floor()}:$min";
        }
      }
    } else {
      if (minutes < 10) {
        return "00:0$minutes";
      } else {
        return "00:$minutes";
      }
    }
  }

  static String getReadableDateTime(String dateTime, String localeCode) {
    try {
      final parsed = safeParseDate(dateTime, true);
      var formatTo = DateFormat("MMMM dd, yyyy · h:mm a", localeCode);
      return formatTo.format(parsed!);
    } catch (e) {
      return "";
    }
  }

  /// The time on a card, in the reader's language and short enough for one line. Words the
  /// server wrote itself ("2 days ago") stay as they are.
  static String cardTime(String? dateTime, String localeCode) {
    final parsed = safeParseDate(dateTime, true);
    if (parsed == null) return dateTime ?? "";
    return DateFormat("d MMM yyyy, h:mm a", localeCode).format(parsed);
  }

  /// A day ("2026-12-30") the way people read it: "30 Dec 2026".
  static String cardDate(String? date, String localeCode) {
    final parsed = safeParseDate(date, true);
    if (parsed == null) return date ?? "";
    return DateFormat("d MMM yyyy", localeCode).format(parsed);
  }

  static String getReadableTimeFromDateTime(
      String dateTime, String localeCode) {
    try {
      final parsed = safeParseDate(dateTime, true);
      final formattedTime = DateFormat('h:mm a', localeCode).format(parsed!);
      return formattedTime;
    } catch (e) {
      return "";
    }
  }

  static String getReadableDate(String dateTime, String localeCode) {
    try {
      final parsed = safeParseDate(dateTime, true);
      return DateFormat.yMMMEd(localeCode).format(parsed!);
    } catch (e) {
      return "";
    }
  }

  static String formatTimeOfDay(TimeOfDay tod) {
    final hour = tod.hour.toString().padLeft(2, '0');
    final minute = tod.minute.toString().padLeft(2, '0');
    return "$hour:$minute";
  }

  static String? getDateFromDateTime(DateTime? datetime) {
    try {
      var format = DateFormat("yyyy-MM-dd");
      if (datetime != null) {
        return format.format(datetime);
      } else {
        return null;
      }
    } catch (e) {
      return null;
    }
  }

  static String getDate(String date, String localeCode) {
    try {
      var format = DateFormat("yyyy-MM-dd");
      final dateFormatted = format.parse(date);
      return DateFormat("dd MMM yyyy", localeCode).format(dateFormatted);
    } catch (e) {
      return "";
    }
  }

  static String getFormattedDate(String date, String localeCode) {
    try {
      var format = DateFormat("yyyy-MM-dd");
      final dateFormatted = format.parse(date);
      return DateFormat.yMMMEd(localeCode).format(dateFormatted);
    } catch (e) {
      return "";
    }
  }

  static String getFormattedShortDate(String date, String localeCode) {
    try {
      var format = DateFormat("yyyy-MM-dd");
      final dateFormatted = format.parse(date);
      return DateFormat.yMd(localeCode).format(dateFormatted);
    } catch (e) {
      return "";
    }
  }

  static String getDayNameOfDate(String date, String localeCode) {
    try {
      var format = DateFormat("yyyy-MM-dd");
      final dateFormatted = format.parse(date);
      //return "${dateFormatted.day} ${DateFormat.EEEE(localeCode).format(dateFormatted)}";
      return DateFormat.EEEE(localeCode).format(dateFormatted);
    } catch (e) {
      return "";
    }
  }

  static String getDayAndMonthOfDate(String date, String localeCode) {
    try {
      var format = DateFormat("yyyy-MM-dd");
      final dateFormatted = format.parse(date);
      String datetime =
          DateFormat("dd MMM yyyy", localeCode).format(dateFormatted);
      return datetime;
    } catch (e) {
      return "";
    }
  }

  static List<String> getJointYearsFromDate(String date) {
    List<String> years = [];
    try {
      var format = DateFormat("yyyy-MM-dd");
      final dateFormatted = format.parse(date);
      final jointYear = dateFormatted.year;
      final currentYear = DateTime.now().year;
      for (int i = currentYear; i >= jointYear; i--) {
        years.add("$i");
      }
      return years;
    } catch (e) {
      return years;
    }
  }

  static String getDayOfWeek(String date, String localeCode) {
    try {
      var format = DateFormat("yyyy-MM-dd");
      final dateFormatted = format.parse(date);
      return DateFormat('EEEE', localeCode).format(dateFormatted);
    } catch (e) {
      return "";
    }
  }

  static Duration calculateDateTime() {
    return DateTime.now()
        .copyWith(hour: 7, minute: 45)
        .difference(DateTime.now());
  }
}
