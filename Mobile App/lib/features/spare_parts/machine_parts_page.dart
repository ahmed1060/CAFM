// V7 parts catalog (owner, Dec 23): a machine's spare parts list on the phone, opened from the
// scanned asset. Anyone who can see the asset sees the list; the Add form shows only when the
// server says the user may manage parts (spare_parts.manage). Empty stock means unknown, not 0.
// The server pages and searches the list: 25 parts at a time, "Show more" for the next page.
import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/features/general_components/alert_messages.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'spare_parts_api.dart';

/// A button that opens the machine's parts list, shown only for an Industrial asset.
class MachinePartsButton extends StatefulWidget {
  const MachinePartsButton({super.key, required this.assetId, this.api});

  final int assetId;
  final SparePartsApi? api;

  @override
  State<MachinePartsButton> createState() => _MachinePartsButtonState();
}

class _MachinePartsButtonState extends State<MachinePartsButton> {
  late final SparePartsApi _api = widget.api ?? SparePartsApi(getIt<Dio>());
  MachinePartsList? _list;

  @override
  void initState() {
    super.initState();
    _api.machineParts(widget.assetId).then((list) {
      if (mounted) setState(() => _list = list);
    }).catchError((_) {});
  }

  @override
  Widget build(BuildContext context) {
    final list = _list;
    if (list == null || !list.industrial) return const SizedBox.shrink();
    final l10n = AppLocalizations.of(context)!;
    return SizedBox(
      width: double.infinity,
      child: OutlinedButton.icon(
        icon: const Icon(Icons.build_outlined),
        label: Text(l10n.sparePartsCount(list.total)),
        onPressed: () => Navigator.of(context).push(
          MaterialPageRoute(builder: (_) => MachinePartsPage(assetId: widget.assetId, api: _api)),
        ),
      ),
    );
  }
}

class MachinePartsPage extends StatefulWidget {
  const MachinePartsPage({super.key, required this.assetId, this.api});

  final int assetId;
  final SparePartsApi? api;

  @override
  State<MachinePartsPage> createState() => _MachinePartsPageState();
}

class _MachinePartsPageState extends State<MachinePartsPage> {
  late final SparePartsApi _api = widget.api ?? SparePartsApi(getIt<Dio>());
  MachinePartsList? _list;
  List<MachinePart> _parts = const [];
  bool _failed = false;
  bool _loadingMore = false;
  String _search = '';
  Timer? _debounce;

  @override
  void initState() {
    super.initState();
    // After the first frame, so the language can be read from the page.
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  String get _lang => Localizations.maybeLocaleOf(context)?.languageCode ?? 'en';

  /// The first page, for the search as it stands.
  Future<void> _load() async {
    final search = _search;
    try {
      final list = await _api.machineParts(widget.assetId, lang: _lang, search: search);
      if (!mounted || search != _search) return;
      setState(() { _list = list; _parts = list.parts; _failed = false; });
    } catch (_) {
      if (mounted) setState(() => _failed = true);
    }
  }

  Future<void> _loadMore() async {
    final list = _list;
    if (list == null || !list.hasMore || _loadingMore) return;
    setState(() => _loadingMore = true);
    final search = _search;
    try {
      final next = await _api.machineParts(widget.assetId, lang: _lang, search: search, page: list.currentPage + 1);
      if (!mounted || search != _search) return;
      setState(() { _list = next; _parts = [..._parts, ...next.parts]; });
    } catch (_) {
      // The button stays; a second tap tries again.
    } finally {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  void _searchChanged(String value) {
    _search = value.trim();
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), _load);
  }

  Future<void> _add() async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(16))),
      builder: (_) => AddMachinePartSheet(assetId: widget.assetId, api: _api),
    );
    if (saved == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final list = _list;
    final parts = _parts;
    final left = (list?.total ?? 0) - parts.length;

    return Scaffold(
      backgroundColor: AppColors.white,
      appBar: AppBar(
        backgroundColor: AppColors.white,
        foregroundColor: AppColors.textPrimary,
        surfaceTintColor: Colors.transparent,
        title: Text(l10n.spareParts),
      ),
      floatingActionButton: list?.canManage == true
          ? FloatingActionButton.extended(
              backgroundColor: AppColors.primary,
              foregroundColor: AppColors.white,
              icon: const Icon(Icons.add),
              label: Text(l10n.addSparePart),
              onPressed: _add,
            )
          : null,
      body: _failed
          ? Center(child: Text(l10n.sparePartsLoadFailed))
          : list == null
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
                    children: [
                      TextField(
                        decoration: InputDecoration(
                          prefixIcon: const Icon(Icons.search),
                          hintText: l10n.searchMachineParts,
                          isDense: true,
                          border: const OutlineInputBorder(),
                        ),
                        onChanged: _searchChanged,
                      ),
                      const SizedBox(height: 12),
                      if (parts.isEmpty)
                        Padding(
                          padding: const EdgeInsets.all(24),
                          child: Text(l10n.noSparePartsOnMachine, textAlign: TextAlign.center),
                        ),
                      for (final part in parts) MachinePartTile(part: part, machineId: widget.assetId),
                      if (list.hasMore && left > 0)
                        Center(
                          child: TextButton(
                            onPressed: _loadingMore ? null : _loadMore,
                            child: _loadingMore
                                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                                : Text(l10n.loadMoreParts(left)),
                          ),
                        ),
                    ],
                  ),
                ),
    );
  }
}

class MachinePartTile extends StatelessWidget {
  const MachinePartTile({super.key, required this.part, required this.machineId});

  final MachinePart part;
  final int machineId;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    String known(double? v) => formatNumber(v) ?? l10n.unknownValue;
    final where = [
      if (part.assetId != null && part.assetId != machineId && part.assetName != null) part.assetName!,
      if (part.assemblyNo != null) part.assemblyNo!,
      if (part.assemblyGroup != null) part.assemblyGroup!,
      if (part.position != null) part.position!,
    ].join(' · ');
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(children: [
              Expanded(child: Text(part.partNumber, style: const TextStyle(fontWeight: FontWeight.w600))),
              if (part.isCritical) _Chip(text: l10n.criticalPart, color: AppColors.warning),
              if (part.stock.belowMin) _Chip(text: l10n.belowMinStock, color: AppColors.error),
            ]),
            if (part.description != null || part.maker != null)
              Text([part.description, part.maker].whereType<String>().join(' · '),
                  style: const TextStyle(color: AppColors.textSecondary)),
            if (where.isNotEmpty) Text(where, style: const TextStyle(fontSize: 12, color: AppColors.textSecondary)),
            const SizedBox(height: 4),
            Text(
              '${l10n.quantityLabel}: ${known(part.quantity)} ${part.unit ?? ''}   '
              '${l10n.stockLabel}: ${known(part.stock.onHand)} / ${known(part.stock.minStock)}',
              style: const TextStyle(fontSize: 12),
            ),
            if (part.suppliers.isNotEmpty)
              Text('${l10n.suppliersLabel}: ${part.suppliers.join(', ')}', style: const TextStyle(fontSize: 12)),
          ],
        ),
      ),
    );
  }
}

class _Chip extends StatelessWidget {
  const _Chip({required this.text, required this.color});

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
        margin: const EdgeInsetsDirectional.only(start: 4),
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
        decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(8)),
        child: Text(text, style: TextStyle(color: color, fontSize: 11, fontWeight: FontWeight.w600)),
      );
}

/// The form under the machine: part number is required; everything else may stay empty.
class AddMachinePartSheet extends StatefulWidget {
  const AddMachinePartSheet({super.key, required this.assetId, required this.api});

  final int assetId;
  final SparePartsApi api;

  @override
  State<AddMachinePartSheet> createState() => _AddMachinePartSheetState();
}

class _AddMachinePartSheetState extends State<AddMachinePartSheet> {
  final _fields = <String, TextEditingController>{
    for (final key in ['part_number', 'maker', 'description', 'assembly_no', 'position', 'quantity', 'unit', 'quantity_on_hand', 'min_stock', 'note'])
      key: TextEditingController(),
  };
  bool _critical = false;
  bool _saving = false;

  static const _numbers = {'quantity', 'quantity_on_hand', 'min_stock'};

  @override
  void dispose() {
    for (final c in _fields.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    final l10n = AppLocalizations.of(context)!;
    if (_fields['part_number']!.text.trim().isEmpty) {
      AlertMessages(context).showErrorMessage(l10n.partNumberRequired);
      return;
    }
    final data = <String, dynamic>{'is_critical': _critical};
    _fields.forEach((key, controller) {
      final text = controller.text.trim();
      data[key] = text.isEmpty ? null : (_numbers.contains(key) ? double.tryParse(text) : text);
    });
    setState(() => _saving = true);
    try {
      await widget.api.addMachinePart(widget.assetId, data);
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
    final labels = {
      'part_number': '${l10n.partNumberLabel} *',
      'maker': l10n.makerLabel,
      'description': l10n.descriptionLabel,
      'assembly_no': l10n.assemblyNoLabel,
      'position': l10n.positionLabel,
      'quantity': l10n.quantityLabel,
      'unit': l10n.unitLabel,
      'quantity_on_hand': l10n.stockOnHandLabel,
      'min_stock': l10n.minStockLabel,
      'note': l10n.noteLabel,
    };
    return Padding(
      padding: EdgeInsets.only(left: 16, right: 16, top: 16, bottom: MediaQuery.of(context).viewInsets.bottom + 16),
      child: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(l10n.addSparePart, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
            const SizedBox(height: 12),
            for (final entry in _fields.entries)
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: TextField(
                  controller: entry.value,
                  keyboardType: _numbers.contains(entry.key)
                      ? const TextInputType.numberWithOptions(decimal: true)
                      : TextInputType.text,
                  decoration: InputDecoration(labelText: labels[entry.key], isDense: true, border: const OutlineInputBorder()),
                ),
              ),
            Text(l10n.emptyStockIsUnknown, style: const TextStyle(fontSize: 12, color: AppColors.textSecondary)),
            CheckboxListTile(
              contentPadding: EdgeInsets.zero,
              value: _critical,
              title: Text(l10n.criticalPart),
              onChanged: (v) => setState(() => _critical = v ?? false),
            ),
            FilledButton(
              onPressed: _saving ? null : _save,
              child: _saving
                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                  : Text(l10n.saveSparePart),
            ),
          ],
        ),
      ),
    );
  }
}
