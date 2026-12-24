import 'package:flutter/material.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/general_components/alert_messages.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/add/component/machine_picker_widget.dart';
import 'package:tameer_client/features/requests/add/component/machine_rules.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// V7 / CAFM Industrial (S2): the machine on a request's details, as RequestMachineRow on the
/// web. A user with corrective_requests.edit can correct it until the request is closed
/// (decision M1). With no machine and nothing to change, the card does not show.
class RequestMachineCard extends StatelessWidget {
  const RequestMachineCard({
    super.key,
    required this.request,
    required this.canChange,
    required this.roleId,
    required this.onChanged,
    this.repository,
  });

  final RequestOrder request;
  final bool canChange;
  final String? roleId;

  /// Called after a saved change, so the page reads the request again.
  final VoidCallback onChanged;

  /// For tests; the app's own repository otherwise.
  final RequestRepository? repository;

  static const int _scanned = 1;

  Department get _department => Department(
    id: request.department?.id,
    serviceClass: int.tryParse(request.department?.serviceClass ?? ''),
  );

  bool get _mayChange =>
      canChange &&
      request.id != null &&
      request.status != WorkOrderStatusEnum.closed.id &&
      (_department.worksOnAssets || request.asset != null);

  Future<void> _change(BuildContext context) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (_) => _ChangeMachineSheet(
        request: request,
        department: _department,
        roleId: roleId,
        repository: repository ?? getIt<RequestRepository>(),
      ),
    );
    if (saved == true) onChanged();
  }

  @override
  Widget build(BuildContext context) {
    final asset = request.asset;
    if (asset == null && !_mayChange) return const SizedBox.shrink();
    final strings = AppLocalizations.of(context)!;
    final note = request.machineNote?.trim() ?? '';
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8.0),
      child: CardView(
        elevation: 1,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    strings.requestMachine,
                    style: const TextStyle(
                      color: AppColors.textSecondary,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                if (_mayChange)
                  TextButton(
                    onPressed: () => _change(context),
                    child: Text(asset == null ? strings.selectMachine : strings.changeMachine),
                  ),
              ],
            ),
            const SizedBox(height: 8),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(Icons.precision_manufacturing_outlined, color: AppColors.textSecondary),
                const SizedBox(width: 8),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        asset == null ? strings.noMachineOnRequest : machineLabel(context, asset),
                        style: Theme.of(context).textTheme.bodyMedium,
                      ),
                      if (asset != null && request.machineSource != null)
                        Text(
                          [
                            request.machineSource == _scanned
                                ? strings.machineScanned
                                : strings.machinePicked,
                            if (note.isNotEmpty) note,
                          ].join(' · '),
                          style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
                        ),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _ChangeMachineSheet extends StatefulWidget {
  const _ChangeMachineSheet({
    required this.request,
    required this.department,
    required this.roleId,
    required this.repository,
  });

  final RequestOrder request;
  final Department department;
  final String? roleId;
  final RequestRepository repository;

  @override
  State<_ChangeMachineSheet> createState() => _ChangeMachineSheetState();
}

class _ChangeMachineSheetState extends State<_ChangeMachineSheet> {
  final _noteController = TextEditingController();
  MachineSelection _selection = const MachineSelection();
  bool _saving = false;

  @override
  void dispose() {
    _noteController.dispose();
    super.dispose();
  }

  /// The same rule as the request form: picked where the site needs a scan, staff say why and
  /// anyone else has to scan. The server applies it too.
  String? _scanRuleProblem(AppLocalizations strings) {
    final needsScan = MachineRules.pickedWhereScanRequired(
      siteRequiresScan: _selection.siteRequiresScan,
      department: widget.department,
      asset: _selection.asset,
      scanToken: _selection.scanToken,
    );
    if (!needsScan) return null;
    if (!MachineRules.isStaff(widget.roleId)) return strings.machineScanRequired;
    return _noteController.text.trim().isEmpty ? strings.machineNoteRequired : null;
  }

  Future<void> _save({required bool remove}) async {
    if (!remove) {
      final problem = _scanRuleProblem(AppLocalizations.of(context)!);
      if (problem != null) {
        AlertMessages(context).showErrorMessage(problem);
        return;
      }
    }
    setState(() => _saving = true);
    try {
      await widget.repository.changeRequestMachine(
        widget.request.id!,
        assetId: remove ? null : _selection.asset?.id,
        scanToken: remove ? null : _selection.scanToken,
        machineNote: remove ? null : _noteController.text.trim(),
      );
      if (mounted) Navigator.of(context).pop(true);
    } on Exception catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      AlertMessages(context).showError(e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    return SafeArea(
      child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(16, 16, 16, 16 + MediaQuery.of(context).viewInsets.bottom),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(strings.changeMachine, style: Theme.of(context).textTheme.titleMedium),
            MachinePickerWidget(
              department: widget.department,
              roleId: widget.roleId,
              noteController: _noteController,
              siteId: widget.request.siteId ?? widget.request.site?.id,
              forNewRequest: false,
              repository: widget.repository,
              onChanged: (selection) => setState(() => _selection = selection),
            ),
            const SizedBox(height: 16),
            ElevatedButton(
              onPressed: _saving || _selection.asset == null ? null : () => _save(remove: false),
              child: Text(strings.saveMachine),
            ),
            if (widget.request.asset != null)
              TextButton(
                onPressed: _saving ? null : () => _save(remove: true),
                child: Text(strings.clearRequestMachine),
              ),
          ],
        ),
      ),
    );
  }
}
