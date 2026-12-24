import 'package:flutter/material.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// CC-24: the technician doesn't resume work on hold; a supervisor does. On a PPM they
/// can ask for more time (CC-23).
class OnHoldNotice extends StatelessWidget {
  final bool isPpm;
  final VoidCallback onAskMoreTime;

  const OnHoldNotice({
    super.key,
    required this.isPpm,
    required this.onAskMoreTime,
  });

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const SizedBox(height: 16),
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: AppColors.gray50,
            border: Border.all(color: AppColors.border),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Row(
            children: [
              const Icon(Icons.pause_circle_outline, color: AppColors.primary),
              const SizedBox(width: 8),
              Expanded(child: Text(l10n.workOnHoldWaiting)),
            ],
          ),
        ),
        if (isPpm) ...[
          const SizedBox(height: 10),
          OutlinedButton.icon(
            onPressed: onAskMoreTime,
            icon: const Icon(Icons.more_time),
            label: Text(l10n.ppmHoldAskMoreTime),
          ),
        ],
      ],
    );
  }
}
