import 'package:flutter/material.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_store.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// Shows the changes made offline that the server refused for good (P1-21, MOB-06), so they
/// are not lost without a word: the technician sees why and can redo them online.
class OfflineFailuresBanner extends StatefulWidget {
  const OfflineFailuresBanner({super.key, this.store});

  /// For tests; the app's store otherwise.
  final TechnicianOfflineStore? store;

  @override
  State<OfflineFailuresBanner> createState() => _OfflineFailuresBannerState();
}

class _OfflineFailuresBannerState extends State<OfflineFailuresBanner> {
  TechnicianOfflineStore get _store => widget.store ?? getIt<TechnicianOfflineStore>();

  @override
  Widget build(BuildContext context) {
    final failed = _store.readFailedOperations();
    if (failed.isEmpty) return const SizedBox.shrink();
    final l10n = AppLocalizations.of(context)!;

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      child: Material(
        color: Theme.of(context).colorScheme.errorContainer,
        borderRadius: BorderRadius.circular(12),
        child: ListTile(
          leading: const Icon(Icons.sync_problem),
          title: Text('${l10n.offlineChangesFailed} (${failed.length})'),
          subtitle: Text(l10n.offlineChangesFailedHint),
          onTap: () => _showDetails(context, failed),
        ),
      ),
    );
  }

  Future<void> _showDetails(BuildContext context, List<Map<String, dynamic>> failed) async {
    final l10n = AppLocalizations.of(context)!;
    final dismissed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(l10n.offlineChangesFailed),
        content: SizedBox(
          width: double.maxFinite,
          child: ListView(
            shrinkWrap: true,
            children: [
              for (final op in failed)
                ListTile(
                  dense: true,
                  title: Text(_describe(op)),
                  subtitle: Text('${op['failedReason'] ?? ''}'),
                ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(l10n.button_ok),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(l10n.offlineChangesDismiss),
          ),
        ],
      ),
    );
    if (dismissed == true) {
      await _store.dismissFailedOperations();
      if (mounted) setState(() {});
    }
  }

  static String _describe(Map<String, dynamic> op) {
    final payload = op['payload'];
    final orderId = payload is Map ? payload['orderId'] : null;
    final type = '${op['type'] ?? ''}';
    return orderId == null ? type : '$type #$orderId';
  }
}
