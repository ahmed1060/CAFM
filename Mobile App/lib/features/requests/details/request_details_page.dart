import 'package:cached_network_image/cached_network_image.dart';
import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/core/utils/enum_catalog.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';
import 'package:tameer_client/features/requests/details/request_machine_card.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/requests/details/request_actions.dart';
import '../../general_components/alert_messages.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

/// Where the work is, from the parts that are filled in; a dash when there are none.
String locationText({String? subLocation, String? building, String? floor}) {
  final parts = [subLocation, building, floor]
      .map((part) => part?.trim() ?? '')
      .where((part) => part.isNotEmpty);
  return parts.isEmpty ? '-' : parts.join(', ');
}

@RoutePage()
class RequestDetailsPage extends StatefulWidget {
  final int requestId;

  /// The page that opened this one reads its list again after a step taken here.
  final VoidCallback? onChanged;

  const RequestDetailsPage({
    super.key,
    required this.requestId,
    this.onChanged,
  });

  @override
  State<RequestDetailsPage> createState() => _RequestDetailsPageState();
}

class _RequestDetailsPageState extends State<RequestDetailsPage> {
  final requestBloc = getIt<RequestBloc>();

  @override
  void initState() {
    super.initState();
    requestBloc.add(GetRequestEvent(widget.requestId));
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => requestBloc,
      child: Scaffold(
        appBar: AppBar(
          backgroundColor: AppColors.primary,
          foregroundColor: AppColors.white,
          surfaceTintColor: Colors.transparent,
          actionsIconTheme: const IconThemeData(color: AppColors.white),
          iconTheme: const IconThemeData(
            color: AppColors.white, // Change your color here
          ),
          title: Text(
            AppLocalizations.of(context)!.request_details,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.white,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
            ),
          ),
          centerTitle: false,
        ),
        body: BlocConsumer<RequestBloc, RequestState>(
          bloc: requestBloc,
          listener: _listenToRequestBloc,
          builder: (context, state) {
            if (state is GetRequestLoaded) {
              return _buildRequest(context, state.request);
            } else if (state is RequestLoadingState) {
              return const Center(child: CircularProgressIndicator());
            } else {
              return const SizedBox();
            }
          },
        ),
      ),
    );
  }

  _buildRequest(BuildContext context, RequestOrder request) {
    return SingleChildScrollView(
      // padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Request Info Card
          CardView(
            radius: 0,
            elevation: 2,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Text(
                        "${request.woNumber}",
                        style: Theme.of(context).textTheme.titleMedium?.copyWith(
                              fontWeight: FontWeight.bold,
                            ),
                      ),
                    ),
                    StatusWidget(id: request.status ?? 0, isBold: true),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  "${AppLocalizations.of(context)!.created}:${TimeDateHelper.getReadableDateTime(request.createdAt ?? "", AppLocalizations.of(context)!.localeName)}",
                  style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                        color: AppColors.textSecondary,
                      ),
                ),
                const SizedBox(height: 12),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    PriorityShip(priority: request.priority ?? 0, isBold: true),
                    _buildCategory(context, request),
                  ],
                ),
                const SizedBox(height: 12,),

              ],
            ),
          ),

          RequestActions(
            request: request,
            user: context.read<AuthBloc>().user,
            onChanged: _requestChanged,
          ),

          // Description
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8.0),
            child: CardView(
              elevation: 1,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text(
                    AppLocalizations.of(context)!.description,
                    style: TextStyle(
                      color: AppColors.textSecondary,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    request.description ?? "",
                    style: Theme.of(context).textTheme.bodyMedium,
                  ),
                ],
              ),
            ),
          ),

          //Location
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8.0),
            child: CardView(
              elevation: 1,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    AppLocalizations.of(context)!.location,
                    style: TextStyle(
                      color: AppColors.textSecondary,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        Icons.location_on_outlined,
                        color: AppColors.textSecondary,
                      ),
                      const SizedBox(width: 4),
                      _buildLocation(context, request),
                    ],
                  ),
                ],
              ),
            ),
          ),

          // Machine (V7 S2)
          RequestMachineCard(
            request: request,
            canChange: context.read<AuthBloc>().user?.can('corrective_requests.edit') ?? false,
            roleId: context.read<AuthBloc>().user?.roleId,
            onChanged: () => requestBloc.add(GetRequestEvent(widget.requestId)),
          ),

          // Assigned Technician Card
          if (request.assignedTo != null)
            Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: 16,
                vertical: 8.0,
              ),
              child: CardView(
                elevation: 1,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      AppLocalizations.of(context)!.assign_to,
                      style: TextStyle(
                        color: AppColors.textSecondary,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const CircleAvatar(child: Icon(Icons.person)),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                request.assignedTo?.fullName ?? "",
                                style: Theme.of(context)
                                    .textTheme
                                    .titleMedium
                                    ?.copyWith(fontWeight: FontWeight.bold),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                AppLocalizations.of(context)!.technician,
                                style: Theme.of(context)
                                    .textTheme
                                    .bodyMedium
                                    ?.copyWith(color: AppColors.textSecondary),
                              ),
                            ],
                          ),
                        ),
                        CircleAvatar(
                          backgroundColor: AppColors.primarySurfaceSelected,
                          child: const Icon(Icons.call, color: AppColors.primary),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),

          // Timeline
          if (request.assignmentHistory?.isNotEmpty == true)
            Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: 16,
                vertical: 8.0,
              ),
              child: CardView(
                elevation: 1,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      AppLocalizations.of(context)!.timeline,
                      style: TextStyle(
                        color: AppColors.textSecondary,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Column(
                      children: request.assignmentHistory!
                          .map<Widget>(
                            (item) => timelineItem(context, item, request),
                          )
                          .toList(),
                    ),
                  ],
                ),
              ),
            ),

          if (_hasMedia(request))
            Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: 16,
                vertical: 8.0,
              ),
              child: CardView(
                elevation: 1,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      AppLocalizations.of(context)!.photos,
                      style: const TextStyle(
                        color: AppColors.textSecondary,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 12),
                    _buildMediaGrid(context, request),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 30),
        ],
      ),
    );
  }

  void _requestChanged() {
    widget.onChanged?.call();
    if (!requestBloc.isClosed) {
      requestBloc.add(GetRequestEvent(widget.requestId));
    }
  }

  bool _hasMedia(RequestOrder request) {
    return request.media?.any((item) => item.fileUrl?.isNotEmpty == true) ==
        true;
  }

  Widget _buildMediaGrid(BuildContext context, RequestOrder request) {
    final mediaItems = request.media!
        .where((item) => item.fileUrl?.isNotEmpty == true)
        .toList();

    return GridView.builder(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 3,
        crossAxisSpacing: 8,
        mainAxisSpacing: 8,
      ),
      itemCount: mediaItems.length,
      itemBuilder: (context, index) {
        final url = mediaItems[index].fileUrl!;
        return GestureDetector(
          onTap: () => _showImagePreview(context, url),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(8),
            child: CachedNetworkImage(
              imageUrl: url,
              fit: BoxFit.cover,
              placeholder: (_, __) => Container(
                color: AppColors.gray100,
                child: const Center(
                  child: CircularProgressIndicator(strokeWidth: 2),
                ),
              ),
              errorWidget: (_, __, ___) => Container(
                color: AppColors.gray100,
                child: const Icon(
                  Icons.broken_image_outlined,
                  color: AppColors.textSecondary,
                ),
              ),
            ),
          ),
        );
      },
    );
  }

  void _showImagePreview(BuildContext context, String url) {
    showDialog(
      context: context,
      builder: (context) => Dialog(
        insetPadding: const EdgeInsets.all(16),
        child: InteractiveViewer(
          child: CachedNetworkImage(
            imageUrl: url,
            fit: BoxFit.contain,
            placeholder: (_, __) => const SizedBox(
              height: 200,
              child: Center(child: CircularProgressIndicator()),
            ),
            errorWidget: (_, __, ___) => const SizedBox(
              height: 200,
              child: Icon(Icons.broken_image_outlined, size: 48),
            ),
          ),
        ),
      ),
    );
  }

  Widget timelineItem(
    BuildContext context,
    AssignmentHistory item,
    RequestOrder request,
  ) {
    String title = "";
    String value = TimeDateHelper.getReadableDateTime(
      "${item.createdAt}",
      AppLocalizations.of(context)!.localeName,
    );
    final statusId = item.status ?? WorkOrderStatusEnum.submitted.id;
    final status = WorkOrderStatusEnum.fromIdOrNull(statusId);
    title = enumLabelById(context, EnumGroup.workOrderStatus, statusId) ?? '';
    IconData icon = Icons.access_time_outlined;
    if (status == WorkOrderStatusEnum.submitted) {
      icon = Icons.add;
    } else if (status == WorkOrderStatusEnum.assigned) {
      icon = Icons.person_outline;
      title = "$title ${request.assignedTo?.fullName ?? ''}".trim();
    } else if (status == WorkOrderStatusEnum.inProgress) {
      icon = Icons.pending_outlined;
    } else if (status == WorkOrderStatusEnum.onHold) {
      icon = Icons.stop_circle_outlined;
    } else if (status == WorkOrderStatusEnum.closed) {
      icon = Icons.check;
    }

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          CircleAvatar(
            radius: 15,
            backgroundColor: AppColors.primarySurfaceSelected,
            child: Icon(icon, size: 16, color: AppColors.primary),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: Theme.of(context).textTheme.titleSmall?.copyWith(
                        fontWeight: FontWeight.bold,
                      ),
                ),
                const SizedBox(height: 4),
                Text(
                  value,
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: AppColors.textSecondary,
                      ),
                ),
                if (item.comments != null && item.comments!.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(
                    item.comments!,
                    style: Theme.of(context).textTheme.bodySmall?.copyWith(
                          color: AppColors.textSecondary,
                        ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  void _listenToRequestBloc(BuildContext context, RequestState state) {
    if (state is RequestFailedWithException) {
      AlertMessages(context).showError(state.exception);
    } else if (state is RequestErrorState) {
      AlertMessages(context).showErrorMessage(state.error);
    }
  }

  _buildCategory(BuildContext context, RequestOrder requestOrder) {
    return Text(
      requestOrder.categoryText(context),
      style: Theme.of(context).textTheme.bodyMedium?.copyWith(
            color: AppColors.textSecondary,
          ),
    );
  }

  _buildLocation(BuildContext context, RequestOrder request) {
    final isArabic = AppLocalizations.of(context)!.localeName == AppConstants.ARABIC;
    final text = locationText(
      subLocation: request.subLocation,
      building: isArabic ? request.building?.name?.ar : request.building?.name?.en,
      floor: request.floor?.name,
    );
    return Expanded(
      child: Text(
        text,
        style: Theme.of(context).textTheme.bodyMedium?.copyWith(
              color: AppColors.textSecondary,
            ),
      ),
    );
  }
}
