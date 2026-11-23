import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/orders/order_check_list.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';

import '../../../../../core/theme/app_colors.dart';

class CheckListWidget extends StatefulWidget {
  final int orderId;
  final String title;
  final int status;
  final List<MaintenanceTasks> orderCheckList;

  const CheckListWidget({
    super.key,
    required this.title,
    required this.orderCheckList,
    required this.orderId, required this.status,
  });

  @override
  State<CheckListWidget> createState() => _CheckListWidgetState();
}

class _CheckListWidgetState extends State<CheckListWidget> {
  List<CheckListItem> checklist = [];

  @override
  void initState() {
    super.initState();
    checklist = widget.orderCheckList
        .map(
          (task) => CheckListItem(
            task.id ?? 0,
            task.name ?? const Name(),
            task.description ?? '',
            task.completed == 1,
            task.required ?? false,
          ),
        )
        .toList();
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.borderGrey),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Text(
              widget.title,
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
          ),

          ...checklist.map((item) {
            return CheckboxListTile(
              value: item.checked,
              contentPadding: const EdgeInsets.symmetric(horizontal: 16),
              isThreeLine: false,
              enabled: (item.checked == false && widget.status < 5),
              activeColor: AppColors.primaryColor,
              title: Text(
                item.title.getName(context),
                style: TextStyle(
                  decoration: item.checked ? TextDecoration.lineThrough : null,
                ),
              ),
              subtitle: Text(
                item.description,
                style: TextStyle(
                  fontSize: 11,
                  color: Colors.black38,
                  decoration: item.checked ? TextDecoration.lineThrough : null,
                ),
              ),
              onChanged: (val) {
                setState(() {
                  item.checked = val ?? false;
                  bool allCheckListCompleted = true;
                  for (var action in checklist) {
                    if (action.isRequired && !action.checked) {
                      allCheckListCompleted = false;
                      break;
                    }
                  }
                  context.read<OrdersBloc>().add(
                    MarkCheckListEvent(
                      item.id,
                      widget.orderId,
                      allCheckListCompleted,
                    ),
                  );
                });
              },
            );
          }),
        ],
      ),
    );
  }
}

class CheckListItem {
  int id;
  Name title;
  String description;
  bool checked;
  bool isRequired;

  CheckListItem(
    this.id,
    this.title,
    this.description,
    this.checked,
    this.isRequired,
  );
}
