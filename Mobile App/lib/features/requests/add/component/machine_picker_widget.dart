import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/domain/entities/requests/asset_option.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/general_components/alert_messages.dart';
import 'package:tameer_client/features/requests/add/component/machine_rules.dart';

import '../../../../l10n/app_localizations.dart';

/// What the request form has chosen for its machine.
class MachineSelection {
  final AssetOption? asset;

  /// Set only when the machine came from a scan of its sticker.
  final String? scanToken;

  /// The site's "require machine scan" setting, from /assets/options.
  final bool siteRequiresScan;

  const MachineSelection({this.asset, this.scanToken, this.siteRequiresScan = false});

  bool get scanned => scanToken != null && scanToken!.isNotEmpty;
}

/// The machine on a corrective request (V7 / CAFM Industrial): pick it from the site's list or
/// scan its QR sticker. Optional, as on the web. An Industrial machine with an open work order
/// shows a warning, and the user still chooses whether to send the request.
///
/// [MachinePickerWidget.forIncident] (CLS-05) offers Industrial machines only, with neither the
/// request's scan rule nor its open-work warning.
class MachinePickerWidget extends StatefulWidget {
  /// The request's department; null for an incident, which has none.
  final Department? department;
  final String? roleId;
  final TextEditingController? noteController;
  final ValueChanged<MachineSelection> onChanged;

  /// The request's site when it already exists (Change machine); null on a new request, which
  /// goes to the user's current site.
  final int? siteId;

  /// False when correcting an existing request: the warning about open work then says nothing
  /// about sending a request.
  final bool forNewRequest;

  final bool forIncident;

  /// For tests; the app's own repository otherwise.
  final RequestRepository? repository;

  const MachinePickerWidget({
    super.key,
    required Department this.department,
    required this.roleId,
    required TextEditingController this.noteController,
    required this.onChanged,
    this.siteId,
    this.forNewRequest = true,
    this.repository,
  }) : forIncident = false;

  const MachinePickerWidget.forIncident({super.key, required this.onChanged, this.repository})
    : department = null,
      roleId = null,
      noteController = null,
      siteId = null,
      forNewRequest = false,
      forIncident = true;

  @override
  State<MachinePickerWidget> createState() => _MachinePickerWidgetState();
}

class _MachinePickerWidgetState extends State<MachinePickerWidget> {
  late final RequestRepository _repo = widget.repository ?? getIt<RequestRepository>();
  MachineSelection _selection = const MachineSelection();
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    if (!widget.forIncident) _loadSiteSetting();
  }

  /// One small read for the site's scan setting; the list itself loads in the picker.
  Future<void> _loadSiteSetting() async {
    try {
      final response = await _repo.getAssetOptions(limit: 1, siteId: widget.siteId);
      if (!mounted) return;
      _update(MachineSelection(
        asset: _selection.asset,
        scanToken: _selection.scanToken,
        siteRequiresScan: response.meta?.requireMachineScan ?? false,
      ));
    } catch (_) {
      // The server checks the rule on submit either way.
    }
  }

  void _update(MachineSelection selection) {
    setState(() => _selection = selection);
    widget.onChanged(selection);
  }

  void _setAsset(AssetOption? asset, {String? scanToken}) {
    if (scanToken == null) widget.noteController?.clear();
    _update(MachineSelection(
      asset: asset,
      scanToken: scanToken,
      siteRequiresScan: _selection.siteRequiresScan,
    ));
  }

  Future<void> _pickFromList() async {
    final picked = await showModalBottomSheet<AssetOption>(
      context: context,
      isScrollControlled: true,
      backgroundColor: AppColors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (_) => _MachineSearchSheet(
        repo: _repo,
        siteId: widget.siteId,
        forIncident: widget.forIncident,
      ),
    );
    if (picked != null && mounted) _setAsset(picked);
  }

  Future<void> _scan() async {
    final strings = AppLocalizations.of(context)!;
    final raw = await Navigator.of(context).push<String>(
      MaterialPageRoute(builder: (_) => const _MachineScanPage()),
    );
    if (raw == null || !mounted) return;
    final id = MachineRules.parseAssetId(raw);
    if (id == null) {
      AlertMessages(context).showErrorMessage(strings.invalidMachineQr);
      return;
    }
    setState(() => _busy = true);
    try {
      final response = await _repo.lookupAsset(
        id,
        siteId: widget.siteId,
        forIncident: widget.forIncident,
      );
      if (!mounted) return;
      final asset = response.data;
      if (asset == null) {
        AlertMessages(context).showErrorMessage(strings.machineNotAtSite);
      } else {
        _setAsset(asset, scanToken: asset.scanToken);
      }
    } on NotFoundedException {
      if (mounted) AlertMessages(context).showErrorMessage(strings.machineNotAtSite);
    } on Exception catch (e) {
      if (mounted) AlertMessages(context).showError(e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    final asset = _selection.asset;
    final needsScan = MachineRules.pickedWhereScanRequired(
      siteRequiresScan: _selection.siteRequiresScan,
      department: widget.department,
      asset: asset,
      scanToken: _selection.scanToken,
    );

    return Padding(
      padding: const EdgeInsets.only(top: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            strings.machineOptional,
            style: TextStyle(
              fontSize: 15.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textLabel,
            ),
          ),
          const SizedBox(height: 8),
          if (asset != null) _buildChosen(context, asset),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _busy ? null : _pickFromList,
                  icon: const Icon(Icons.list_alt_outlined),
                  label: Text(asset == null ? strings.selectMachine : strings.changeMachine),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _busy ? null : _scan,
                  icon: _busy
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.qr_code_scanner),
                  label: Text(strings.scanMachine),
                ),
              ),
            ],
          ),
          if (!widget.forIncident && asset?.openWorkOrder != null)
            _buildOpenOrderWarning(context, asset!.openWorkOrder!),
          if (needsScan) _buildScanRule(context),
        ],
      ),
    );
  }

  Widget _buildChosen(BuildContext context, AssetOption asset) {
    final strings = AppLocalizations.of(context)!;
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: AppColors.gray50,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        children: [
          Icon(
            _selection.scanned ? Icons.verified_outlined : Icons.precision_manufacturing_outlined,
            color: _selection.scanned ? AppColors.success : AppColors.textSecondary,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  machineLabel(context, asset),
                  style: TextStyle(fontSize: 14.sp, fontWeight: FontWeight.w600),
                ),
                if (asset.machine != null)
                  Text(
                    strings.partOfMachine(_machineName(context, asset.machine!)),
                    style: TextStyle(fontSize: 12.sp, color: AppColors.textSecondary),
                  ),
                if (_selection.scanned)
                  Text(
                    strings.machineScanned,
                    style: TextStyle(fontSize: 12.sp, color: AppColors.success),
                  ),
              ],
            ),
          ),
          IconButton(
            tooltip: strings.removeMachine,
            icon: const Icon(Icons.close),
            onPressed: () => _setAsset(null),
          ),
        ],
      ),
    );
  }

  Widget _buildOpenOrderWarning(BuildContext context, OpenWorkOrder order) {
    final strings = AppLocalizations.of(context)!;
    final status = switch (order.status) {
      4 => strings.openWorkStatusInProgress,
      5 => strings.openWorkStatusOnHold,
      _ => strings.openWorkStatusOpen,
    };
    final number = order.woNumber ?? '#${order.id ?? ''}';
    return _notice(
      context,
      icon: Icons.warning_amber_rounded,
      color: AppColors.warning,
      text: widget.forNewRequest
          ? strings.openWorkWarning(number, status)
          : strings.machineHasOpenWork(number, status),
    );
  }

  /// Picked from the list on a site that needs the sticker scanned: staff may say why,
  /// anyone else has to scan (the server applies the same rule).
  Widget _buildScanRule(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    if (!MachineRules.isStaff(widget.roleId)) {
      return _notice(
        context,
        icon: Icons.qr_code_scanner,
        color: AppColors.error,
        text: strings.machineScanRequired,
      );
    }
    return Padding(
      padding: const EdgeInsets.only(top: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            strings.machineNote,
            style: TextStyle(
              fontSize: 14.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textLabel,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            strings.machineNoteHelp,
            style: TextStyle(fontSize: 12.sp, color: AppColors.textSecondary),
          ),
          const SizedBox(height: 8),
          TextField(
            controller: widget.noteController,
            maxLength: 255,
            decoration: InputDecoration(
              hintText: strings.machineNotePlaceholder,
              filled: true,
              fillColor: AppColors.gray50,
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
            ),
          ),
        ],
      ),
    );
  }

  Widget _notice(
    BuildContext context, {
    required IconData icon,
    required Color color,
    required String text,
  }) {
    return Container(
      margin: const EdgeInsets.only(top: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: color.withValues(alpha: 0.5)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(width: 8),
          Expanded(child: Text(text, style: TextStyle(fontSize: 13.sp))),
        ],
      ),
    );
  }
}

/// "SERIAL · Name" for a machine, in the app's language.
String machineLabel(BuildContext context, AssetOption asset) {
  final name = asset.name?.getName(context) ?? '';
  final serial = asset.serialNumber ?? '';
  if (serial.isEmpty) return name.isEmpty ? '#${asset.id ?? ''}' : name;
  return name.isEmpty ? serial : '$serial · $name';
}

String _machineName(BuildContext context, AssetOptionMachine machine) {
  final name = machine.name?.getName(context) ?? '';
  final serial = machine.serialNumber ?? '';
  if (serial.isEmpty) return name;
  return name.isEmpty ? serial : '$serial · $name';
}

/// Searchable list of the site's machines, from GET /assets/options.
class _MachineSearchSheet extends StatefulWidget {
  final RequestRepository repo;
  final int? siteId;
  final bool forIncident;

  const _MachineSearchSheet({required this.repo, this.siteId, this.forIncident = false});

  @override
  State<_MachineSearchSheet> createState() => _MachineSearchSheetState();
}

class _MachineSearchSheetState extends State<_MachineSearchSheet> {
  static const int _pageSize = 50;
  final _searchController = TextEditingController();
  Timer? _debounce;
  List<AssetOption> _items = const [];
  bool _loading = true;
  Exception? _error;
  int _requestSeq = 0;

  @override
  void initState() {
    super.initState();
    _load(null);
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  void _onSearch(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () => _load(value.trim()));
  }

  Future<void> _load(String? search) async {
    final seq = ++_requestSeq;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final response = await widget.repo.getAssetOptions(
        search: (search == null || search.isEmpty) ? null : search,
        limit: _pageSize,
        siteId: widget.siteId,
        forIncident: widget.forIncident,
      );
      if (!mounted || seq != _requestSeq) return;
      setState(() => _items = response.data ?? const []);
    } on Exception catch (e) {
      if (!mounted || seq != _requestSeq) return;
      setState(() => _error = e);
    } finally {
      if (mounted && seq == _requestSeq) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
        child: SizedBox(
          height: MediaQuery.of(context).size.height * 0.75,
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
                child: TextField(
                  controller: _searchController,
                  autofocus: true,
                  onChanged: _onSearch,
                  decoration: InputDecoration(
                    hintText: strings.searchMachine,
                    prefixIcon: const Icon(Icons.search),
                    filled: true,
                    fillColor: AppColors.gray50,
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                ),
              ),
              Expanded(child: _buildBody(context)),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildBody(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    if (_loading && _items.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null) {
      return Center(
        child: TextButton.icon(
          onPressed: () => _load(_searchController.text.trim()),
          icon: const Icon(Icons.refresh),
          label: Text(strings.retry),
        ),
      );
    }
    if (_items.isEmpty) {
      return Center(child: Text(strings.noMachinesFound));
    }
    return ListView.separated(
      itemCount: _items.length,
      separatorBuilder: (_, __) => const Divider(height: 1),
      itemBuilder: (context, index) {
        final asset = _items[index];
        return ListTile(
          leading: Icon(
            !widget.forIncident && asset.openWorkOrder != null
                ? Icons.warning_amber_rounded
                : Icons.precision_manufacturing_outlined,
            color: !widget.forIncident && asset.openWorkOrder != null
                ? AppColors.warning
                : AppColors.textSecondary,
          ),
          title: Text(machineLabel(context, asset)),
          subtitle: asset.machine == null
              ? null
              : Text(strings.partOfMachine(_machineName(context, asset.machine!))),
          onTap: () => Navigator.of(context).pop(asset),
        );
      },
    );
  }
}

/// Full-screen QR scanner; returns the sticker's raw text.
class _MachineScanPage extends StatefulWidget {
  const _MachineScanPage();

  @override
  State<_MachineScanPage> createState() => _MachineScanPageState();
}

class _MachineScanPageState extends State<_MachineScanPage> {
  final MobileScannerController _controller = MobileScannerController();
  bool _done = false;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppColors.primary,
        foregroundColor: AppColors.white,
        title: Text(strings.scanMachine),
      ),
      body: MobileScanner(
        controller: _controller,
        onDetect: (capture) {
          if (_done || capture.barcodes.isEmpty) return;
          final raw = capture.barcodes.first.rawValue;
          if (raw == null || raw.isEmpty) return;
          _done = true;
          Navigator.of(context).pop(raw);
        },
      ),
    );
  }
}
