import 'package:flutter/material.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// Shows confirmation; returns true if user confirms permanent deletion.
Future<bool> confirmDeleteAccountDialog(BuildContext context) async {
  final l10n = AppLocalizations.of(context)!;
  final result = await showDialog<bool>(
        context: context,
        barrierDismissible: false,
        builder: (ctx) => AlertDialog(
          title: Text(l10n.lbl_delete_account),
          content: Text(l10n.delete_account_confirmation_message),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(false),
              child: Text(l10n.cancel),
            ),
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(true),
              style: TextButton.styleFrom(foregroundColor: Colors.red.shade700),
              child: Text(l10n.delete_account_permanently),
            ),
          ],
        ),
      ) ??
      false;
  return result;
}
