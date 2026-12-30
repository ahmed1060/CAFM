import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_dto.dart';
import 'package:tameer_client/domain/entities/orders/meter_reading.dart';
import 'package:tameer_client/domain/gateways/local/technician_offline_store.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/check_list_widget.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/on_hold_notice.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/ppm_counter_field.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/work_type_info_widget.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/overlay_loading.dart';
import 'package:tameer_client/features/requests/add/component/add_photos_widget.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';
import 'package:tameer_client/features/requests/details/request_photos.dart';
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
  // V7 S4: the machine's counter, on a PPM of a running-hours plan.
  final _counterController = TextEditingController();
  double? _lastHours;
  List<CheckListItem> checkListTasks = [];
  bool allCheckListCompleted = false;
  final List<String> _uploadedPhotos = [];
  // From the page that opened this one: the details answer did not always say it.
  bool get _isPpm => widget.workType == 1;

  @override
  void initState() {
    super.initState();
    if (widget.workType == 1) {
      ordersBloc.add(GetPpmOrderEvent(widget.orderId));
    } else {
      ordersBloc.add(GetCorrectiveOrderEvent(widget.orderId));
    }
  }

  /// V7 S4: a PPM counted by running hours asks for the counter, from a user who may record it.
  bool _asksCounter(Order order) =>
      _isPpm &&
      order.needsCounterReading &&
      (context.read<AuthBloc>().user?.can('asset_meters.record') ?? false);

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

            /// What the request was raised with, before and after the work
            if (!_isPpm)
              RequestPhotos(
                media: order.media,
                padding: const EdgeInsets.only(top: 16),
              ),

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

              if (_asksCounter(order)) ...[
                PpmCounterField(
                  assetId: order.asset!.id!,
                  controller: _counterController,
                  onLastHours: (hours) => _lastHours = hours,
                ),
                const SizedBox(height: 16),
              ],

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
                    if (!allCheckListCompleted && _isPpm) {
                      AlertMessages(context).showWarningDialog(
                        AppLocalizations.of(context)!.completeTasksFirst,
                      );
                      return;
                    }
                    if (_uploadedPhotos.isEmpty) {
                      AlertMessages(context).showWarningDialog(
                        AppLocalizations.of(context)!.select_photo_message,
                      );
                      return;
                    }
                    MeterReadingDto? reading;
                    if (_asksCounter(order)) {
                      final problem = counterProblem(context, _counterController.text, _lastHours);
                      if (problem != null) {
                        AlertMessages(context).showWarningDialog(problem);
                        return;
                      }
                      reading = MeterReadingDto(
                        assetId: order.asset!.id!,
                        reading: parseCounter(_counterController.text)!,
                      );
                    }
                    if (_isPpm) {
                      ordersBloc.add(
                        CompletePpmOrderEvent(
                          order.id ?? 0,
                          CompleteOrderDto(
                            notes: _descriptionController.text,
                            photos: _uploadedPhotos,
                          ),
                          reading: reading,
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
            if (order.status == WorkOrderStatusEnum.onHold.id)
              OnHoldNotice(
                isPpm: _isPpm,
                onAskMoreTime: () => _showMoreTimeDialog(context, order),
              ),
          ],
        ),
      ),
    );
  }

  /// Offline the work waits on the phone; a finished PPM closes, only a corrective is reviewed.
  String _completedMessage(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    if (getIt<TechnicianOfflineStore>().hasPendingFor(widget.orderId)) return l10n.orderSavedOffline;
    return _isPpm ? l10n.ppmDone : l10n.orderSentForReview;
  }

  void _listenToOrdersBloc(BuildContext context, OrdersState state) {
    if (state is OrdersLoadingState) {
      loading.show(context);
    } else if (state is OrderCreatedState) {
      loading.hide();
      AlertMessages(
        context,
      ).showAlertSuccess(_completedMessage(context));
    } else if (state is OrderHoldLoaded) {
      loading.hide();
      AlertMessages(
        context,
      ).showAlertSuccess(AppLocalizations.of(context)!.report_issue_message);
    } else if (state is PpmHoldMoreTimeSent) {
      loading.hide();
      AlertMessages(
        context,
      ).showAlertSuccess(AppLocalizations.of(context)!.ppmHoldMoreTimeSent);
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
    _counterController.dispose();
    super.dispose();
  }

  void showReasonDialog(
    BuildContext context,
    Order order,
    OrdersBloc ordersBloc,
  ) {
    final TextEditingController remarkController = TextEditingController();
    final TextEditingController reasonController = TextEditingController();
    // CC-23: a PPM is held as spare part or other reason, with an expected end.
    final isPpm = _isPpm;
    String reasonCode = 'spare_part';
    DateTime? expectedUntil;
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
          builder: (context, setDialogState) {
            final l10n = AppLocalizations.of(context)!;
            final reasons = <String, String>{
              'spare_part': l10n.ppmHoldReasonSparePart,
              'other': l10n.ppmHoldReasonOther,
            };

            Future<void> pickExpectedEnd() async {
              final picked = await _pickHoldEnd(context, expectedUntil);
              if (picked != null) setDialogState(() => expectedUntil = picked);
            }

            return AlertDialog(
              title: Text(l10n.enter_details),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const SizedBox(height: 12),
                    if (isPpm) ...[
                      DropdownButtonFormField<String>(
                        initialValue: reasonCode,
                        isExpanded: true,
                        decoration: InputDecoration(
                          labelText: l10n.reason,
                          border: const OutlineInputBorder(),
                        ),
                        items: reasons.entries
                            .map((e) => DropdownMenuItem(value: e.key, child: Text(e.value)))
                            .toList(),
                        onChanged: (v) => setDialogState(() => reasonCode = v ?? reasonCode),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        reasonCode == 'spare_part' ? l10n.ppmHoldStopsNow : l10n.ppmHoldNeedsApproval,
                        style: TextStyle(fontSize: 12, color: Colors.grey.shade700),
                      ),
                      const SizedBox(height: 12),
                      OutlinedButton.icon(
                        onPressed: pickExpectedEnd,
                        icon: const Icon(Icons.event),
                        label: Text(
                          expectedUntil == null
                              ? l10n.ppmHoldExpectedEnd
                              : '${l10n.ppmHoldExpectedEnd}: ${_formatHoldTime(expectedUntil!)}',
                        ),
                      ),
                      if (showErrors && expectedUntil == null)
                        Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Text(
                            l10n.ppmHoldPickExpectedEnd,
                            style: TextStyle(fontSize: 12, color: Theme.of(context).colorScheme.error),
                          ),
                        ),
                    ] else
                      TextField(
                        controller: reasonController,
                        decoration: InputDecoration(
                          labelText: l10n.reason,
                          border: const OutlineInputBorder(),
                          errorText: requiredError(context, reasonController),
                        ),
                        maxLines: 3,
                      ),
                    const SizedBox(height: 12),
                    // 📝 Remark Field
                    TextField(
                      controller: remarkController,
                      decoration: InputDecoration(
                        labelText: l10n.remark,
                        border: const OutlineInputBorder(),
                        errorText: requiredError(context, remarkController),
                      ),
                      maxLines: 3,
                    ),
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: Text(l10n.cancel),
                ),
                ElevatedButton(
                  onPressed: () {
                    final missingReason = !isPpm && reasonController.text.trim().isEmpty;
                    final missingEnd = isPpm && expectedUntil == null;
                    if (missingReason || missingEnd || remarkController.text.trim().isEmpty) {
                      setDialogState(() => showErrors = true);
                      return;
                    }
                    ordersBloc.add(
                      HoldOrderEvent(
                        order.id ?? 0,
                        order.workOrderType ?? 0,
                        isPpm ? reasons[reasonCode]! : reasonController.text,
                        remarkController.text,
                        reasonCode: isPpm ? reasonCode : null,
                        expectedUntil: isPpm ? expectedUntil : null,
                      ),
                    );
                    Navigator.pop(context);
                  },
                  child: Text(l10n.submit),
                ),
              ],
            );
          },
        );
      },
    );
  }

  /// A date and time from now to 90 days ahead, or null.
  Future<DateTime?> _pickHoldEnd(BuildContext context, DateTime? current) async {
    final now = DateTime.now();
    final date = await showDatePicker(
      context: context,
      initialDate: current ?? now,
      firstDate: now,
      lastDate: now.add(const Duration(days: 90)),
    );
    if (date == null || !context.mounted) return null;
    final time = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(current ?? now.add(const Duration(hours: 1))),
    );
    if (time == null) return null;
    final picked = DateTime(date.year, date.month, date.day, time.hour, time.minute);
    return picked.isAfter(now) ? picked : null;
  }

  /// CC-23: ask the supervisor for more time on a PPM hold.
  void _showMoreTimeDialog(BuildContext context, Order order) {
    final noteController = TextEditingController();
    DateTime? until;
    var showErrors = false;

    showDialog(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) {
          final l10n = AppLocalizations.of(context)!;
          return AlertDialog(
            title: Text(l10n.ppmHoldAskMoreTime),
            content: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  OutlinedButton.icon(
                    onPressed: () async {
                      final picked = await _pickHoldEnd(context, until);
                      if (picked != null) setDialogState(() => until = picked);
                    },
                    icon: const Icon(Icons.event),
                    label: Text(
                      until == null ? l10n.ppmHoldNewEnd : '${l10n.ppmHoldNewEnd}: ${_formatHoldTime(until!)}',
                    ),
                  ),
                  if (showErrors && until == null)
                    Padding(
                      padding: const EdgeInsets.only(top: 4),
                      child: Text(
                        l10n.ppmHoldPickExpectedEnd,
                        style: TextStyle(fontSize: 12, color: Theme.of(context).colorScheme.error),
                      ),
                    ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: noteController,
                    decoration: InputDecoration(
                      labelText: l10n.reason,
                      border: const OutlineInputBorder(),
                      errorText: showErrors && noteController.text.trim().isEmpty ? l10n.fieldRequired : null,
                    ),
                    maxLines: 3,
                  ),
                ],
              ),
            ),
            actions: [
              TextButton(onPressed: () => Navigator.pop(context), child: Text(l10n.cancel)),
              ElevatedButton(
                onPressed: () {
                  if (until == null || noteController.text.trim().isEmpty) {
                    setDialogState(() => showErrors = true);
                    return;
                  }
                  ordersBloc.add(ExtendPpmHoldEvent(order.id ?? 0, until!, noteController.text.trim()));
                  Navigator.pop(context);
                },
                child: Text(l10n.submit),
              ),
            ],
          );
        },
      ),
    );
  }

  String _formatHoldTime(DateTime t) {
    String two(int n) => n.toString().padLeft(2, '0');
    return '${t.year}-${two(t.month)}-${two(t.day)} ${two(t.hour)}:${two(t.minute)}';
  }
}
