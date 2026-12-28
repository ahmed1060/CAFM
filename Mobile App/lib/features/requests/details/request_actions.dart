import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/general_components/alert_messages.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';
import 'package:tameer_client/features/requests/details/request_action.dart';
import 'package:tameer_client/features/requests/details/technician_picker.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// The buttons of [RequestAction] under a request's details.
class RequestActions extends StatefulWidget {
  final RequestOrder request;
  final User? user;

  /// The request changed on the server: read it again.
  final VoidCallback onChanged;
  final RequestRepository? repository;

  const RequestActions({
    super.key,
    required this.request,
    required this.user,
    required this.onChanged,
    this.repository,
  });

  @override
  State<RequestActions> createState() => _RequestActionsState();
}

class _RequestActionsState extends State<RequestActions> {
  late final _repository = widget.repository ?? getIt<RequestRepository>();
  bool _busy = false;

  int get _id => widget.request.id ?? 0;

  @override
  Widget build(BuildContext context) {
    final actions = RequestAction.of(widget.user, widget.request);
    if (actions.isEmpty) return const SizedBox.shrink();
    final l10n = AppLocalizations.of(context)!;

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (widget.request.technicianUnavailable != null) ...[
            Text(
              l10n.technicianUnavailableNotice,
              style: AppTypography.meta(color: AppColors.error),
            ),
            const SizedBox(height: 10),
          ],
          if (_busy)
            const Padding(
              padding: EdgeInsets.all(12),
              child: Center(child: CircularProgressIndicator()),
            )
          else
            for (final (index, action) in actions.indexed) ...[
              if (index > 0) const SizedBox(height: 10),
              _button(l10n, action, isMain: index == 0),
            ],
        ],
      ),
    );
  }

  Widget _button(
    AppLocalizations l10n,
    RequestAction action, {
    required bool isMain,
  }) {
    return RoundedButton(
      text: switch (action) {
        RequestAction.assign => l10n.assignTechnician,
        RequestAction.changeTechnician => l10n.changeTechnician,
        RequestAction.resume => l10n.resumeWork,
        RequestAction.approveAndClose => l10n.approveAndClose,
        RequestAction.sendBack => l10n.sendBackSameTechnician,
        RequestAction.assignAnother => l10n.assignAnotherTechnician,
        RequestAction.doTheWork => l10n.workOnRequest,
      },
      color: isMain ? AppColors.primary : AppColors.white,
      borderColor: isMain ? null : AppColors.primary,
      textStyle: AppTypography.bodyButton(
        color: isMain ? AppColors.white : AppColors.primary,
      ),
      press: () => _start(action),
    );
  }

  Future<void> _start(RequestAction action) async {
    final l10n = AppLocalizations.of(context)!;
    switch (action) {
      case RequestAction.assign:
      case RequestAction.changeTechnician:
      case RequestAction.assignAnother:
        final technicianId = await showTechnicianPicker(
          context,
          read: () => _repository.getAssignableTechnicians(_id),
          currentId: widget.request.assignedTo?.id,
          staysOnHold: widget.request.status == WorkOrderStatusEnum.onHold.id,
        );
        if (technicianId == null) return;
        await _run(
          () => _repository.assignTechnician(_id, technicianId),
          l10n.technicianAssigned,
        );
      case RequestAction.sendBack:
        final remarks = await showDialog<String>(
          context: context,
          builder: (_) => const SendBackDialog(),
        );
        if (remarks == null) return;
        await _run(
          () => _repository.sendBackToTechnician(_id, remarks),
          l10n.requestSentBack,
        );
      case RequestAction.approveAndClose:
        final sure = await showDialog<bool>(
          context: context,
          builder: (dialogContext) => AlertDialog(
            title: Text(l10n.approveAndClose),
            content: Text(l10n.approveAndCloseQuestion),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogContext, false),
                child: Text(l10n.button_no),
              ),
              TextButton(
                onPressed: () => Navigator.pop(dialogContext, true),
                child: Text(l10n.button_yes),
              ),
            ],
          ),
        );
        if (sure != true) return;
        await _run(() => _repository.closeRequest(_id), l10n.requestClosed);
      case RequestAction.resume:
        await _run(
          () => _repository.progressCorrectiveOrder(_id),
          l10n.workResumed,
        );
      case RequestAction.doTheWork:
        await context.router.push(
          OrderDetailsRoute(
            orderId: _id,
            workType: WorkOrderTypeEnum.corrective.id,
          ),
        );
        if (mounted) widget.onChanged();
    }
  }

  Future<void> _run(Future<Object?> Function() send, String done) async {
    if (_busy || !mounted) return;
    setState(() => _busy = true);
    final messenger = ScaffoldMessenger.of(context);
    try {
      await send();
      messenger.showSnackBar(SnackBar(content: Text(done)));
      widget.onChanged();
    } catch (error) {
      if (mounted) {
        AlertMessages(
          context,
        ).showError(error is Exception ? error : Exception());
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }
}

/// Why the work goes back: the server asks for it and the technician reads it.
class SendBackDialog extends StatefulWidget {
  const SendBackDialog({super.key});

  @override
  State<SendBackDialog> createState() => _SendBackDialogState();
}

class _SendBackDialogState extends State<SendBackDialog> {
  final _remarks = TextEditingController();
  bool _showError = false;

  @override
  void dispose() {
    _remarks.dispose();
    super.dispose();
  }

  void _send() {
    final text = _remarks.text.trim();
    if (text.isEmpty) {
      setState(() => _showError = true);
      return;
    }
    Navigator.pop(context, text);
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    return AlertDialog(
      title: Text(l10n.sendBackSameTechnician),
      content: SingleChildScrollView(
        child: TextField(
          controller: _remarks,
          maxLines: 4,
          maxLength: 2000,
          decoration: InputDecoration(
            labelText: l10n.reason,
            hintText: l10n.sendBackHint,
            errorText: _showError ? l10n.fieldRequired : null,
            border: const OutlineInputBorder(),
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(l10n.cancel),
        ),
        TextButton(onPressed: _send, child: Text(l10n.sendBack)),
      ],
    );
  }
}
