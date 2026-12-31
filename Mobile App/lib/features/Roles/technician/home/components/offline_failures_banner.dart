import 'package:flutter/material.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_store.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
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

  /// Rebuilt when a sync is refused while the page is open, not only when it opens.
  @override
  Widget build(BuildContext context) {
    return ValueListenableBuilder(
      valueListenable: _store.failedOperationsListenable,
      builder: (context, _, _) => _buildBanner(context),
    );
  }

  Widget _buildBanner(BuildContext context) {
    final failed = _store.readFailedOperations();
    if (failed.isEmpty) return const SizedBox.shrink();
    final l10n = AppLocalizations.of(context)!;
    final colors = Theme.of(context).colorScheme;

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      child: Material(
        color: colors.error,
        borderRadius: BorderRadius.circular(12),
        child: ListTile(
          leading: Icon(Icons.sync_problem, color: colors.onError),
          title: Text(
            '${l10n.offlineChangesFailed} (${failed.length})',
            style: TextStyle(color: colors.onError, fontWeight: FontWeight.w600),
          ),
          subtitle: Text(
            l10n.offlineChangesFailedHint,
            style: TextStyle(color: colors.onError),
          ),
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
                  title: Text(_describe(l10n, op)),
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
    if (dismissed == true) await _store.dismissFailedOperations();
  }

  static String _describe(AppLocalizations l10n, Map<String, dynamic> op) {
    final payload = op['payload'];
    final orderId = payload is Map ? payload['orderId'] : null;
    final label = switch (op['type']) {
      TechnicianPendingMutationTypes.markChecklist => l10n.offlineOpTask,
      TechnicianPendingMutationTypes.completeCorrective ||
      TechnicianPendingMutationTypes.completePpm => l10n.offlineOpComplete,
      TechnicianPendingMutationTypes.holdCorrective ||
      TechnicianPendingMutationTypes.holdPpm => l10n.offlineOpHold,
      TechnicianPendingMutationTypes.extendPpmHold => l10n.offlineOpMoreTime,
      TechnicianPendingMutationTypes.progressCorrective ||
      TechnicianPendingMutationTypes.progressPpm => l10n.offlineOpStart,
      TechnicianPendingMutationTypes.createIncident => l10n.offlineOpIncident,
      TechnicianPendingMutationTypes.scanQr => l10n.offlineOpScan,
      _ => '${op['type'] ?? ''}',
    };
    return orderId == null ? label : '$label #$orderId';
  }
}
