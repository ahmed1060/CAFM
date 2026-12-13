

import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import 'app_constants.dart';

extension StringExtensions on String {
  bool equalsIgnoreCase(String other) => toLowerCase() == other.toLowerCase();
}

extension EnumLocalization on Object {
  String localizedName(BuildContext context, String nameEn, String nameAr) {
    if (AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
      return nameAr;
    }
    return nameEn;
  }
}
