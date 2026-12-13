import 'package:flutter/material.dart';
import 'package:tameer_client/core/utils/enums.dart';

import '../../../../l10n/app_localizations.dart';
import 'priority_button.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class PriorityWidget extends StatefulWidget {
  final Function(WorkOrderPriorityEnum) onSelect;

  const PriorityWidget({super.key, required this.onSelect});

  @override
  State<PriorityWidget> createState() => _PriorityWidgetState();
}

class _PriorityWidgetState extends State<PriorityWidget> {
  WorkOrderPriorityEnum? _selectedPriority;

  @override
  Widget build(BuildContext context) {
    if (_selectedPriority != null) widget.onSelect(_selectedPriority!);
    final strings = Localizations.of<AppLocalizations>(
      context,
      AppLocalizations,
    )!;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Priority
        Text(
          strings.priority,
          style: TextStyle(
            fontSize: 15.sp,
            fontWeight: FontWeight.w600,
            color: AppColors.textLabel,
          ),
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: PriorityButton(
                priorityEnum: WorkOrderPriorityEnum.low,
                label: strings.low,
                isSelected: _selectedPriority == WorkOrderPriorityEnum.low,
                onTap: () => setState(
                  () => _selectedPriority = WorkOrderPriorityEnum.low,
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: PriorityButton(
                priorityEnum: WorkOrderPriorityEnum.medium,
                label: strings.medium,
                isSelected: _selectedPriority == WorkOrderPriorityEnum.medium,
                onTap: () => setState(
                  () => _selectedPriority = WorkOrderPriorityEnum.medium,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: PriorityButton(
                priorityEnum: WorkOrderPriorityEnum.high,
                label: strings.high,
                isSelected: _selectedPriority == WorkOrderPriorityEnum.high,
                onTap: () => setState(
                  () => _selectedPriority = WorkOrderPriorityEnum.high,
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: PriorityButton(
                priorityEnum: WorkOrderPriorityEnum.emergency,
                label: strings.emergency,
                isSelected:
                    _selectedPriority == WorkOrderPriorityEnum.emergency,
                onTap: () => setState(
                  () => _selectedPriority = WorkOrderPriorityEnum.emergency,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 24),
      ],
    );
  }
}
