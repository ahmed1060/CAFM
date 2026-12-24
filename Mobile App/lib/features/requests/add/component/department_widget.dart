import 'package:flutter/material.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';

import '../../../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

class DepartmentWidget extends StatefulWidget {
  final List<Department> departmentList;
  final ValueChanged<Department> onSelect;

  const DepartmentWidget({
    super.key,
    required this.departmentList,
    required this.onSelect,
  });

  @override
  State<DepartmentWidget> createState() => _DepartmentWidgetState();
}

class _DepartmentWidgetState extends State<DepartmentWidget> {
  Department? selectedDepartment;
  final TextEditingController _departmentController = TextEditingController();

  @override
  void dispose() {
    _departmentController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          AppLocalizations.of(context)!.department,
          style: TextStyle(
            fontSize: 15.sp,
            fontWeight: FontWeight.w600,
            color: AppColors.textLabel,
          ),
        ),
        const SizedBox(height: 8),
        LayoutBuilder(
          builder: (context, constraints) {
            return DropdownMenu<Department>(
              controller: _departmentController,
              width: constraints.maxWidth,
              // A short list to pick from: no keyboard over it.
              requestFocusOnTap: false,
              initialSelection: selectedDepartment,
              hintText: AppLocalizations.of(context)!.selectDepartment,
              dropdownMenuEntries: widget.departmentList
                  .map<DropdownMenuEntry<Department>>((department) {
                return DropdownMenuEntry(
                  value: department,
                  label: department.name?.getName(context) ?? '',
                );
              }).toList(),
              onSelected: (value) {
                if (value == null) return;
                setState(() {
                  selectedDepartment = value;
                });
                widget.onSelect(value);
              },
            );
          },
        ),
      ],
    );
  }
}
