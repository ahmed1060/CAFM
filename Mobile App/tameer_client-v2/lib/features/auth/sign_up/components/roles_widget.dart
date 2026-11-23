import 'package:flutter/material.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/requests/category_page.dart';

import '../../../../l10n/app_localizations.dart';

class RolesWidget extends StatefulWidget {
  final Function(UserRoleEnum) onSelect;

  const RolesWidget({
    super.key,
    required this.onSelect,
  });

  @override
  State<RolesWidget> createState() =>
      _RolesWidgetState();
}

class _RolesWidgetState extends State<RolesWidget> {
  UserRoleEnum? selected;

  @override
  Widget build(BuildContext context) {
    if (selected != null) widget.onSelect(selected!);
    return Container(
      // padding: const EdgeInsets.all(16),
      margin: const EdgeInsets.only(top: 8),

      child: DropdownMenu<UserRoleEnum>(
        initialSelection: selected,
        width: double.infinity,
        hintText: AppLocalizations.of(context)!.select_role,
        onSelected: (UserRoleEnum? value) {
          // Handle selection
          setState(() {
            selected = value;
          });
        },
        dropdownMenuEntries: UserRoleEnum.signupRoles!
            .map<DropdownMenuEntry<UserRoleEnum>>((
            UserRoleEnum value,
            ) {
              return DropdownMenuEntry<UserRoleEnum>(
                value: value,
                label: value.getName(context),
              );
            })
            .toList(),
      ),
    );
  }
}
