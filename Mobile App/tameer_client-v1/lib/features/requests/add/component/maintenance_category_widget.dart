import 'package:flutter/material.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/requests/category_page.dart';

import '../../../../l10n/app_localizations.dart';

class MaintenanceCategoryWidget extends StatefulWidget {
  final Category category;
  final Function(MaintenanceCategoryEnum) onSelect;

  const MaintenanceCategoryWidget({
    super.key,
    required this.onSelect,
    required this.category,
  });

  @override
  State<MaintenanceCategoryWidget> createState() =>
      _MaintenanceCategoryWidgetState();
}

class _MaintenanceCategoryWidgetState extends State<MaintenanceCategoryWidget> {
  MaintenanceCategoryEnum? selected;

  @override
  Widget build(BuildContext context) {
    if (selected != null) widget.onSelect(selected!);
    return Container(
      // padding: const EdgeInsets.all(16),
      margin: const EdgeInsets.only(top: 8),

      child: DropdownMenu<MaintenanceCategoryEnum>(
        initialSelection: selected,
        width: double.infinity,
        hintText: AppLocalizations.of(context)!.select_sub_category,
        onSelected: (MaintenanceCategoryEnum? value) {
          // Handle selection
          setState(() {
            selected = value;
          });
        },
        dropdownMenuEntries: widget.category.list!
            .map<DropdownMenuEntry<MaintenanceCategoryEnum>>((
              MaintenanceCategoryEnum value,
            ) {
              return DropdownMenuEntry<MaintenanceCategoryEnum>(
                value: value,
                label: value.getName(context),
              );
            })
            .toList(),
      ),
    );
  }
}
