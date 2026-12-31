import 'package:flutter/material.dart';

import '../../core/services/app_update.dart';
import '../../core/services/internal_app_updater.dart';
import '../../core/theme/app_colors.dart';
import '../../l10n/app_localizations.dart';

/// Takes the place of the whole app once the server refuses this version (AppUpdate.required).
class UpdateRequiredPage extends StatefulWidget {
  const UpdateRequiredPage({super.key});

  @override
  State<UpdateRequiredPage> createState() => _UpdateRequiredPageState();
}

class _UpdateRequiredPageState extends State<UpdateRequiredPage> {
  InternalUpdateManifest? _update;

  @override
  void initState() {
    super.initState();
    // The company's own builds download the update here; the others get it from the store.
    InternalAppUpdater.available().then((update) {
      if (mounted) setState(() => _update = update);
    });
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final update = _update;
    return Material(
      color: AppColors.background,
      child: SafeArea(
        child: update != null
            ? InternalUpdateDialog(manifest: update)
            : Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.system_update, size: 64, color: AppColors.primary),
                    const SizedBox(height: 24),
                    Text(
                      l10n.updateRequiredTitle,
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700),
                    ),
                    const SizedBox(height: 12),
                    Text(l10n.updateRequiredBody, textAlign: TextAlign.center),
                    const SizedBox(height: 24),
                    // The version the server accepts may have been lowered again.
                    FilledButton(
                      onPressed: () => AppUpdate.required.value = false,
                      child: Text(l10n.updateRequiredRetry),
                    ),
                  ],
                ),
              ),
      ),
    );
  }
}
