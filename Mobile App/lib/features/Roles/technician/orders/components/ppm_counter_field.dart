import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/domain/entities/orders/meter_reading.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// V7 / CAFM Industrial (S4, decision Q4): the machine's running hours, asked for when a PPM
/// counted by running hours is finished. The last reading shows under the field when the phone
/// is online; the server checks the new one either way.
class PpmCounterField extends StatefulWidget {
  const PpmCounterField({
    super.key,
    required this.assetId,
    required this.controller,
    required this.onLastHours,
    this.repository,
  });

  final int assetId;
  final TextEditingController controller;
  final ValueChanged<double?> onLastHours;

  /// For tests; the app's own repository otherwise.
  final TechnicianWorkOrdersRepository? repository;

  @override
  State<PpmCounterField> createState() => _PpmCounterFieldState();
}

class _PpmCounterFieldState extends State<PpmCounterField> {
  double? _lastHours;

  @override
  void initState() {
    super.initState();
    _loadLast();
  }

  Future<void> _loadLast() async {
    final repository = widget.repository ?? getIt<TechnicianWorkOrdersRepository>();
    final hours = await repository.lastMachineHours(widget.assetId);
    if (!mounted) return;
    setState(() => _lastHours = hours);
    widget.onLastHours(hours);
  }

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    final last = _lastHours;
    return TextField(
      controller: widget.controller,
      keyboardType: const TextInputType.numberWithOptions(decimal: true),
      // Arabic keyboards type their own digits and decimal mark.
      inputFormatters: [FilteringTextInputFormatter.allow(RegExp('[0-9٠-٩.٫]'))],
      decoration: InputDecoration(
        labelText: strings.counterReadingNow,
        helperText: last == null ? null : strings.counterLastReading(formatHours(last)),
        prefixIcon: const Icon(Icons.speed_outlined),
        filled: true,
        fillColor: AppColors.gray50,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
      ),
    );
  }
}

/// Why the typed counter can't be sent, or null when it can.
String? counterProblem(BuildContext context, String text, double? lastHours) {
  final strings = AppLocalizations.of(context)!;
  final reading = parseCounter(text);
  if (reading == null) return strings.counterReadingRequired;
  if (lastHours != null && reading < lastHours) {
    return strings.counterReadingTooLow(formatHours(lastHours));
  }
  return null;
}
