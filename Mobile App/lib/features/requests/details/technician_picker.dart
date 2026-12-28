import 'package:flutter/material.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import 'package:tameer_client/domain/entities/orders/order.dart'
    show specialtyText;
import 'package:tameer_client/domain/entities/requests/assignable_technician.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// Pick who takes a request; answers the technician's id, or null when nobody was picked.
Future<int?> showTechnicianPicker(
  BuildContext context, {
  required Future<AssignableTechniciansResponse> Function() read,
  int? currentId,
  bool staysOnHold = false,
}) {
  return showModalBottomSheet<int>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: AppColors.white,
    builder: (_) => FractionallySizedBox(
      heightFactor: 0.8,
      child: TechnicianPicker(
        read: read,
        currentId: currentId,
        staysOnHold: staysOnHold,
      ),
    ),
  );
}

class TechnicianPicker extends StatefulWidget {
  final Future<AssignableTechniciansResponse> Function() read;

  /// Who has the work now: shown, but can't be picked again (as on the web, CC-25).
  final int? currentId;
  final bool staysOnHold;

  const TechnicianPicker({
    super.key,
    required this.read,
    this.currentId,
    this.staysOnHold = false,
  });

  @override
  State<TechnicianPicker> createState() => _TechnicianPickerState();
}

class _TechnicianPickerState extends State<TechnicianPicker> {
  late Future<AssignableTechniciansResponse> _technicians = widget.read();
  int? _selectedId;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    return Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(l10n.select_technician, style: AppTypography.h4()),
          if (widget.staysOnHold) ...[
            const SizedBox(height: 6),
            Text(l10n.staysOnHoldNotice, style: AppTypography.meta()),
          ],
          const SizedBox(height: 12),
          Expanded(
            child: FutureBuilder<AssignableTechniciansResponse>(
              future: _technicians,
              builder: (context, snapshot) {
                if (snapshot.connectionState != ConnectionState.done) {
                  return const Center(child: CircularProgressIndicator());
                }
                if (snapshot.hasError) {
                  return Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(l10n.error_occurred),
                        TextButton(
                          onPressed: () => setState(() {
                            _technicians = widget.read();
                          }),
                          child: Text(l10n.retry),
                        ),
                      ],
                    ),
                  );
                }
                final technicians = snapshot.data?.technicians ?? const [];
                if (technicians.isEmpty) {
                  return Center(
                    child: Text(
                      l10n.noTechniciansForRequest,
                      textAlign: TextAlign.center,
                    ),
                  );
                }
                return ListView.separated(
                  itemCount: technicians.length,
                  separatorBuilder: (_, _) =>
                      const Divider(height: 1, color: AppColors.gray200),
                  itemBuilder: (context, index) =>
                      _tile(context, technicians[index]),
                );
              },
            ),
          ),
          const SizedBox(height: 12),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: AppColors.primary,
              minimumSize: const Size.fromHeight(48),
            ),
            onPressed: _selectedId == null
                ? null
                : () => Navigator.pop(context, _selectedId),
            child: Text(l10n.assignTechnician),
          ),
        ],
      ),
    );
  }

  Widget _tile(BuildContext context, AssignableTechnician technician) {
    final l10n = AppLocalizations.of(context)!;
    final isCurrent = technician.id == widget.currentId;
    final details = [
      specialtyText(context, departments: technician.departments),
      '${l10n.openRequests}: ${technician.openRequests}',
      if (isCurrent) l10n.currentTechnician,
    ].where((text) => text.isNotEmpty).join(' • ');
    return ListTile(
      enabled: !isCurrent,
      selected: technician.id == _selectedId,
      selectedColor: AppColors.primary,
      title: Text(technician.fullName),
      subtitle: Text(details),
      trailing: technician.id == _selectedId
          ? const Icon(Icons.check_circle, color: AppColors.primary)
          : null,
      onTap: () => setState(() => _selectedId = technician.id),
    );
  }
}
