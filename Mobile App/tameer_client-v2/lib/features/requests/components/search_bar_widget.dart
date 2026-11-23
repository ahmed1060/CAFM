import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../core/utils/enums.dart';
import '../bloc/list/request_list_bloc.dart';

class SearchBarWidget extends StatefulWidget {
  const SearchBarWidget({super.key});

  @override
  State<SearchBarWidget> createState() => _SearchBarWidgetState();
}

class _SearchBarWidgetState extends State<SearchBarWidget> {
  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: EdgeInsets.all(16.w),
          child: Row(
            children: [
              Expanded(
                child: TextField(
                  onSubmitted: (value) =>
                      context.read<RequestListBloc>().add(SearchItems(value)),
                  decoration: InputDecoration(
                    hintText: AppLocalizations.of(context)!.search_hint,
                    prefixIcon: const Icon(Icons.search),
                    hintStyle: TextStyle(color: AppColors.textTertiary,fontSize: 13.sp),
                    prefixIconColor: AppColors.textTertiary,
                    filled: true,
                    fillColor: AppColors.surface,
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(40.r),
                      borderSide: BorderSide.none,
                    ),
                  ),
                ),
              ),
              SizedBox(width: 12.w),
              InkWell(
                onTap: () {
                  _showFilterDialog(context);
                },
                child: Container(
                  height: 48.h,
                  width: 48.h,
                  decoration: BoxDecoration(
                    color: AppColors.primary,
                    borderRadius: BorderRadius.circular(14.r),
                  ),
                  child: const Icon(Icons.filter_alt_outlined, color: AppColors.white),
                ),
              ),
            ],
          ),
        ),
        const Divider(color: AppColors.gray200,),
      ],
    );
  }

  void _showFilterDialog(BuildContext context) {
    final bloc = context.read<RequestListBloc>();
    final currentStatus = bloc.state.status;

    WorkOrderStatusEnum? selected = WorkOrderStatusEnum.values
        .where((e) => e.id == currentStatus)
        .cast<WorkOrderStatusEnum?>()
        .firstOrNull;

    showDialog(
      context: context,
      builder: (_) {
        return AlertDialog(
          title: Text(AppLocalizations.of(context)!.filter_by_status),
          content: StatefulBuilder(
            builder: (context, setState) {
              return SizedBox(
                width: double.maxFinite,
                child: ListView(
                  shrinkWrap: true,
                  padding: EdgeInsets.zero,
                  children: WorkOrderStatusEnum.values.map((status) {
                    return RadioListTile<WorkOrderStatusEnum>(
                      title: Text(status.getName(context)),
                      value: status,
                      groupValue: selected,
                      onChanged: (value) {
                        setState(() {
                          selected = value;
                        });
                      },
                    );
                  }).toList(),
                ),
              );
            },
          ),
          actions: [
            TextButton(
              onPressed: () {
                bloc.add(ClearFilter()); // ✅ clear
                Navigator.pop(context);
              },
              child: Text(AppLocalizations.of(context)!.clear),
            ),
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: Text(AppLocalizations.of(context)!.cancel),
            ),
            ElevatedButton(
              onPressed: () {
                if (selected != null) {
                  bloc.add(FilterItems(selected!.id));
                }
                Navigator.pop(context);
              },
              child: Text(AppLocalizations.of(context)!.apply),
            ),
          ],
        );
      },
    );
  }
}
