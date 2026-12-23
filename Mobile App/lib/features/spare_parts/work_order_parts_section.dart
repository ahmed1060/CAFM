// V7 parts catalog (owner, Dec 23): the spare parts of an Industrial work order on the phone. The
// part is picked from the work order's machine's list only; the server checks it again. Adding
// needs work_orders.execute, as on the web. A Facility work order shows nothing here, as before.
// The picker searches the machine's list on the server and shows the first 25 matches.
import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/domain/gateways/local/local_gateway.dart';
import 'package:tameer_client/features/general_components/alert_messages.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'spare_parts_api.dart';

class WorkOrderPartsSection extends StatefulWidget {
  const WorkOrderPartsSection({super.key, required this.workOrderId, this.api, this.canAdd});

  final int workOrderId;
  final SparePartsApi? api;

  /// For tests; otherwise the signed-in user's work_orders.execute.
  final bool? canAdd;

  @override
  State<WorkOrderPartsSection> createState() => _WorkOrderPartsSectionState();
}

class _WorkOrderPartsSectionState extends State<WorkOrderPartsSection> {
  late final SparePartsApi _api = widget.api ?? SparePartsApi(getIt<Dio>());
  PartOptions? _options;
  List<WorkOrderPartItem> _parts = const [];

  bool get _canAdd => widget.canAdd ?? (getIt<LocalGateway>().getUser()?.can('work_orders.execute') ?? false);

  @override
  void initState() {
    super.initState();
    // After the first frame, so the language can be read from the page.
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    try {
      final lang = Localizations.maybeLocaleOf(context)?.languageCode ?? 'en';
      final options = await _api.partOptions(widget.workOrderId, lang: lang);
      final parts = options.industrial ? await _api.workOrderParts(widget.workOrderId) : const <WorkOrderPartItem>[];
      if (mounted) setState(() { _options = options; _parts = parts; });
    } catch (_) {
      // No section when the server refuses or the phone is offline; the rest of the page still works.
    }
  }

  Future<void> _add() async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (_) => _PickPartSheet(workOrderId: widget.workOrderId, options: _options!, api: _api),
    );
    if (saved == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    final options = _options;
    if (options == null || !options.industrial) return const SizedBox.shrink();
    final l10n = AppLocalizations.of(context)!;
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.symmetric(vertical: 8),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(border: Border.all(color: AppColors.gray200), borderRadius: BorderRadius.circular(12)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(children: [
            Expanded(
              child: Text(l10n.sparePartsCount(_parts.length), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
            ),
            if (_canAdd && options.parts.isNotEmpty)
              TextButton.icon(onPressed: _add, icon: const Icon(Icons.add), label: Text(l10n.addSparePart)),
          ]),
          if (_canAdd && options.parts.isEmpty)
            Text(options.hasMachine ? l10n.machineHasNoPartsList : l10n.setMachineFirst,
                style: const TextStyle(fontSize: 12, color: AppColors.textSecondary)),
          for (final part in _parts)
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Row(children: [
                Expanded(child: Text([part.partNumber, part.description].whereType<String>().join(' · '))),
                Text('${formatNumber(part.quantity) ?? ''} ${part.unit ?? ''}  ${part.statusLabel ?? ''}',
                    style: const TextStyle(fontSize: 12, color: AppColors.textSecondary)),
              ]),
            ),
        ],
      ),
    );
  }
}

class _PickPartSheet extends StatefulWidget {
  const _PickPartSheet({required this.workOrderId, required this.options, required this.api});

  final int workOrderId;
  final PartOptions options;
  final SparePartsApi api;

  @override
  State<_PickPartSheet> createState() => _PickPartSheetState();
}

class _PickPartSheetState extends State<_PickPartSheet> {
  final _quantity = TextEditingController(text: '1');
  late PartOptions _matches = widget.options;
  String _search = '';
  String _matchesFor = '';
  Timer? _debounce;
  MachinePart? _picked;
  bool _used = false;
  bool _saving = false;

  @override
  void dispose() {
    _debounce?.cancel();
    _quantity.dispose();
    super.dispose();
  }

  void _searchChanged(String value) {
    _search = value.trim();
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () async {
      final search = _search;
      try {
        final lang = Localizations.maybeLocaleOf(context)?.languageCode ?? 'en';
        final found = await widget.api.partOptions(widget.workOrderId, lang: lang, search: search);
        if (mounted && search == _search) {
          setState(() {
            _matches = found;
            _matchesFor = search;
          });
        }
      } catch (_) {
        // Keep the last matches; the next keystroke tries again.
      }
    });
  }

  Future<void> _save() async {
    final l10n = AppLocalizations.of(context)!;
    final quantity = double.tryParse(_quantity.text.trim());
    if (_picked == null || quantity == null || quantity <= 0) {
      AlertMessages(context).showErrorMessage(l10n.pickPartAndQuantity);
      return;
    }
    setState(() => _saving = true);
    try {
      await widget.api.addWorkOrderPart(widget.workOrderId, placeId: _picked!.id, quantity: quantity, unit: _picked!.unit, used: _used);
      if (mounted) Navigator.of(context).pop(true);
    } catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      AlertMessages(context).showErrorMessage(serverMessage(e) ?? l10n.sparePartSaveFailed);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final picked = _picked;
    // The picked part stays in the list while the user searches for something else.
    final shown = [
      if (picked != null && !_matches.parts.any((p) => p.id == picked.id)) picked,
      ..._matches.parts,
    ];
    final more = _matches.total - _matches.parts.length;
    return Padding(
      padding: EdgeInsets.only(left: 16, right: 16, top: 16, bottom: MediaQuery.of(context).viewInsets.bottom + 16),
      child: SizedBox(
        height: MediaQuery.of(context).size.height * 0.75,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(l10n.pickFromMachineList, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            TextField(
              decoration: InputDecoration(prefixIcon: const Icon(Icons.search), hintText: l10n.searchMachineParts, isDense: true, border: const OutlineInputBorder()),
              onChanged: _searchChanged,
            ),
            if (_matchesFor.isNotEmpty && _matches.parts.isEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(l10n.noMatchingParts, style: const TextStyle(fontSize: 12, color: AppColors.textSecondary)),
              ),
            if (more > 0)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(l10n.moreMatchingParts(more), style: const TextStyle(fontSize: 12, color: AppColors.textSecondary)),
              ),
            Expanded(
              child: ListView(children: [
                for (final part in shown)
                  ListTile(
                    dense: true,
                    selected: _picked?.id == part.id,
                    selectedTileColor: AppColors.primarySurfaceSelected,
                    leading: Icon(_picked?.id == part.id ? Icons.radio_button_checked : Icons.radio_button_off),
                    title: Text(part.label),
                    subtitle: part.isCritical ? Text(l10n.criticalPart) : null,
                    onTap: () => setState(() => _picked = part),
                  ),
              ]),
            ),
            Row(children: [
              SizedBox(
                width: 110,
                child: TextField(
                  controller: _quantity,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: InputDecoration(labelText: l10n.quantityLabel, isDense: true, border: const OutlineInputBorder()),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  value: _used,
                  title: Text(l10n.alreadyFitted),
                  onChanged: (v) => setState(() => _used = v ?? false),
                ),
              ),
            ]),
            FilledButton(
              onPressed: _saving ? null : _save,
              child: _saving
                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                  : Text(_used ? l10n.recordFittedPart : l10n.requestPart),
            ),
          ],
        ),
      ),
    );
  }
}
