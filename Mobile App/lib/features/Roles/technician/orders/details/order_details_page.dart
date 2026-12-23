import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_dto.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/check_list_widget.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/work_type_info_widget.dart';
import 'package:tameer_client/features/general_components/overlay_loading.dart';
import 'package:tameer_client/features/requests/add/component/add_photos_widget.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';
import 'package:tameer_client/features/spare_parts/work_order_parts_section.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../../domain/entities/orders/order.dart';
import '../../../../general_components/alert_messages.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class OrderDetailsPage extends StatefulWidget {
  final int orderId;
  final int workType;

  const OrderDetailsPage({
    super.key,
    required this.orderId,
    required this.workType,
  });

  @override
  State<OrderDetailsPage> createState() => _OrderDetailsPageState();
}

class _OrderDetailsPageState extends State<OrderDetailsPage> {
  final ordersBloc = getIt<OrdersBloc>();
  final requestBloc = getIt<RequestBloc>();
  final loading = LoadingOverlay();
  final _descriptionController = TextEditingController();
  List<CheckListItem> checkListTasks = [];
  bool allCheckListCompleted = false;
  final List<String> _uploadedPhotos = [];

  @override
  void initState() {
    super.initState();
    if (widget.workType == 1) {
      ordersBloc.add(GetPpmOrderEvent(widget.orderId));
    } else {
      ordersBloc.add(GetCorrectiveOrderEvent(widget.orderId));
    }
  }

  @override
  Widget build(BuildContext context) {
    return MultiBlocProvider(
      providers: [
        BlocProvider(create: (context) => ordersBloc),
        BlocProvider(create: (context) => requestBloc),
      ],
      child: Scaffold(
        backgroundColor: AppColors.white,
        appBar: AppBar(
          backgroundColor: AppColors.white,
          foregroundColor: AppColors.textPrimary,
          surfaceTintColor: Colors.transparent,
          iconTheme: const IconThemeData(color: AppColors.textPrimary),
          actionsIconTheme: const IconThemeData(color: AppColors.textPrimary),
          title: Text(AppLocalizations.of(context)!.order_details),
        ),
        body: BlocListener<RequestBloc, RequestState>(
          listener: _listenToRequestBloc,
          child: BlocConsumer<OrdersBloc, OrdersState>(
            bloc: ordersBloc,
            listener: _listenToOrdersBloc,
            buildWhen: (previous, current) => current is OrderDetailsLoaded,
            builder: (context, state) {
              if (state is OrderDetailsLoaded) {
                return _buildPageBody(context, state.order);
              } else {
                return const SizedBox.shrink();
              }
            },
          ),
        ),
      ),
    );
  }

  _buildPageBody(BuildContext context, Order order) {
    allCheckListCompleted = order.canCompleteOrder();
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          children: [
            /// Work Type Card
            WorkTypeInfoWidget(order: order),

            /// V7 parts catalog: the machine's parts on an Industrial work order (nothing for Facility)
            if (order.id != null) WorkOrderPartsSection(workOrderId: order.id!),

            const SizedBox(height: 20),

            /// Checklist
            if (order.checklists?.isNotEmpty == true &&
                order.tasks?.isNotEmpty == true)
              CheckListWidget(
                orderId: order.id ?? 0,
                title: order.checklists!.first.name?.getName(context) ?? '',
                orderCheckList: order.tasks!,
                status: order.status ?? 0,
              ),
            if ((order.status ?? 0) < 5 || order.status == 7) ...[
              const SizedBox(height: 16),
              const AddPhotosWidget(),
              const SizedBox(height: 16),
              TextField(
                controller: _descriptionController,
                maxLines: 5,
                decoration: InputDecoration(
                  hintText: AppLocalizations.of(context)!.add_note,
                  hintStyle: TextStyle(
                    color: AppColors.textTertiary,
                    fontSize: 15.sp,
                  ),
                  filled: true,
                  fillColor: AppColors.gray50,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                    borderSide: const BorderSide(color: AppColors.border),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                    borderSide: const BorderSide(color: AppColors.border),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                    borderSide: const BorderSide(
                      color: AppColors.primary,
                      width: 2,
                    ),
                  ),
                  contentPadding: const EdgeInsets.all(16),
                ),
              ),
              const SizedBox(height: 16),

              /// Complete Order Button
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    fixedSize: null,
                    minimumSize: const Size.fromHeight(48),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  onPressed: () {
                    if (!allCheckListCompleted && order.workOrderType == 1) {
                      AlertMessages(context).showWarningDialog(
                        AppLocalizations.of(context)!.enter_description_message,
                      );
                      return;
                    }
                    if (_uploadedPhotos.isEmpty) {
                      AlertMessages(context).showWarningDialog(
                        AppLocalizations.of(context)!.select_photo_message,
                      );
                      return;
                    }
                    if (order.workOrderType == 1) {
                      ordersBloc.add(
                        CompletePpmOrderEvent(
                          order.id ?? 0,
                          CompleteOrderDto(
                            notes: _descriptionController.text,
                            photos: _uploadedPhotos,
                          ),
                        ),
                      );
                    } else {
                      ordersBloc.add(
                        CompleteCorrectiveOrderEvent(
                          order.id ?? 0,
                          CompleteOrderDto(
                            notes: _descriptionController.text,
                            photos: _uploadedPhotos,
                          ),
                        ),
                      );
                    }
                  },
                  icon: const Icon(Icons.check),
                  label: Text(
                    AppLocalizations.of(context)!.complete_order,
                    style: TextStyle(fontSize: 17.sp),
                  ),
                ),
              ),
              const SizedBox(height: 10),

              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.white,
                    fixedSize: null,
                    minimumSize: const Size.fromHeight(48),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    shape: RoundedRectangleBorder(
                      side: const BorderSide(color: AppColors.primary),
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  onPressed: () {
                    showReasonDialog(context, order, ordersBloc);
                  },
                  icon: const Icon(Icons.check),
                  label: Text(
                    AppLocalizations.of(context)!.report_issue,
                    style: TextStyle(
                      fontSize: 17.sp,
                      color: AppColors.primary,
                    ),
                  ),
                ),
              ),
            ],
            if (order.site == 5) ...[
              /// make in progress Button
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    fixedSize: null,
                    minimumSize: const Size.fromHeight(48),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                  onPressed: () {
                    ordersBloc.add(
                      ProgressOrderEvent(
                        order.id ?? 0,
                        order.workOrderType ?? 0,
                      ),
                    );
                  },
                  icon: const Icon(Icons.check),
                  label: Text(
                    AppLocalizations.of(context)!.proceed,
                    style: TextStyle(fontSize: 17.sp),
                  ),
                ),
              ),
              const SizedBox(height: 10),
            ],
          ],
        ),
      ),
    );
  }

  void _listenToOrdersBloc(BuildContext context, OrdersState state) {
    if (state is OrdersLoadingState) {
      loading.show(context);
    } else if (state is OrderCreatedState) {
      loading.hide();
      AlertMessages(
        context,
      ).showAlertSuccess(AppLocalizations.of(context)!.request_created_message);
    } else if (state is OrderHoldLoaded) {
      loading.hide();
      AlertMessages(
        context,
      ).showAlertSuccess(AppLocalizations.of(context)!.report_issue_message);
    } else if (state is OrderProcessLoaded) {
      loading.hide();
      AlertMessages(
        context,
      ).showAlertSuccess(AppLocalizations.of(context)!.proceed);
    } else if (state is OrdersFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is OrdersErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
    } else if (state is MarkCheckListLoadedState) {
      loading.hide();
      allCheckListCompleted = state.canCompleteOrder;
    } else if (state is OrderDetailsLoaded) {
      loading.hide();
      allCheckListCompleted = state.order.canCompleteOrder();
    } else {
      loading.hide();
    }
  }

  void _listenToRequestBloc(BuildContext context, RequestState state) {
    if (state is RequestLoadingState) {
      loading.show(context);
    } else if (state is PhotoRequestUploaded) {
      loading.hide();
      _uploadedPhotos.add(state.photoPath);
    } else if (state is RequestFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is RequestErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
    } else {
      loading.hide();
    }
  }

  @override
  void dispose() {
    loading.hide();
    _descriptionController.dispose();
    super.dispose();
  }

  void showReasonDialog(
    BuildContext context,
    Order order,
    OrdersBloc ordersBloc,
  ) {
    final TextEditingController remarkController = TextEditingController();
    final TextEditingController reasonController = TextEditingController();
    var showErrors = false;
    String? requiredError(BuildContext context, TextEditingController controller) =>
        showErrors && controller.text.trim().isEmpty
            ? AppLocalizations.of(context)!.fieldRequired
            : null;

    showDialog(
      context: context,
      builder: (context) {
        // Both fields are required by the backend (P1-23, FRM-04).
        return StatefulBuilder(
          builder: (context, setDialogState) => AlertDialog(
          title: Text("Enter Details"),
          content: Builder(
            builder: (context) {
              return Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // 🔽 Reason Dropdown
                  const SizedBox(height: 12),

                  // 📝 Remark Field
                  TextField(
                    controller: reasonController,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context)!.reason,
                      border: OutlineInputBorder(),
                      errorText: requiredError(context, reasonController),
                    ),
                    maxLines: 3,
                  ),
                  const SizedBox(height: 12),
                  // 📝 Remark Field
                  TextField(
                    controller: remarkController,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context)!.remark,
                      border: OutlineInputBorder(),
                      errorText: requiredError(context, remarkController),
                    ),
                    maxLines: 3,
                  ),
                ],
              );
            },
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: Text(AppLocalizations.of(context)!.cancel),
            ),
            ElevatedButton(
              onPressed: () {
                if (reasonController.text.trim().isEmpty ||
                    remarkController.text.trim().isEmpty) {
                  setDialogState(() => showErrors = true);
                  return;
                }
                ordersBloc.add(
                  HoldOrderEvent(
                    order.id ?? 0,
                    order.workOrderType ?? 0,
                    reasonController.text,
                    remarkController.text,
                  ),
                );
                Navigator.pop(context);
              },
              child: Text(AppLocalizations.of(context)!.submit),
            ),
          ],
          ),
        );
      },
    );
  }
}
