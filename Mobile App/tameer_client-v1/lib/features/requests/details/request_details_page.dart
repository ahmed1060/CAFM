import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';
import 'package:tameer_client/features/requests/components/priority_chip.dart';
import 'package:tameer_client/features/requests/components/status_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../core/theme/app_colors.dart';
import '../../general_components/alert_messages.dart';

@RoutePage()
class RequestDetailsPage extends StatefulWidget {
  final int requestId;

  const RequestDetailsPage({super.key, required this.requestId});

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
          iconTheme: const IconThemeData(
            color: Colors.white, // Change your color here
          ),
          title: Text(
            AppLocalizations.of(context)!.request_details,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.bold,
              fontSize: 18,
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
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      "${request.woNumber}",
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 16,
                      ),
                    ),
                    StatusWidget(id: request.status ?? 0, isBold: true),
                  ],
                ),
                const SizedBox(height: 5),
                Text(
                  "${AppLocalizations.of(context)!.created}:${TimeDateHelper.getReadableDateTime(request.createdAt ?? "", AppLocalizations.of(context)!.localeName)}",
                  style: const TextStyle(fontSize: 16),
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
                      color: Colors.grey.shade600,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    request.description ?? "",
                    style: const TextStyle(fontSize: 16),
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
                      color: Colors.grey.shade600,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Icon(
                        Icons.location_on_outlined,
                        color: Colors.grey.shade600,
                      ),
                      _buildLocation(context, request),
                    ],
                  ),
                ],
              ),
            ),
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
                        color: Colors.grey.shade600,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        const CircleAvatar(child: Icon(Icons.person)),
                        const SizedBox(width: 12),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              request.assignedTo?.fullName ?? "",
                              style: const TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            Text(
                              AppLocalizations.of(context)!.technician,
                              style: TextStyle(color: Colors.grey.shade600),
                            ),
                          ],
                        ),
                        const Spacer(),
                        CircleAvatar(
                          backgroundColor: Colors.teal.shade50,
                          child: const Icon(Icons.call, color: Colors.teal),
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
                        color: Colors.grey.shade600,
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
          const SizedBox(height: 30),
        ],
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
    final status = WorkOrderStatusEnum.fromId(item.status ?? 0);
    title = status.getName(context);
    IconData icon = Icons.access_time_outlined;
    if (status == WorkOrderStatusEnum.submitted) {
      icon = Icons.add;
    } else if (status == WorkOrderStatusEnum.assigned) {
      icon = Icons.person_outline;
      title = "$title ${request.assignedTo?.fullName}";
    } else if (status == WorkOrderStatusEnum.inProgress) {
      icon = Icons.pending_outlined;
    } else if (status == WorkOrderStatusEnum.onHold) {
      icon = Icons.stop_circle_outlined;
    } else if (status == WorkOrderStatusEnum.closed) {
      icon = Icons.check;
    }

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8.0),
      child: Row(
        children: [
          CircleAvatar(
            radius: 15,
            backgroundColor: Colors.teal.shade50,
            child: Icon(icon, size: 16, color: Colors.teal),
          ),
          const SizedBox(width: 12),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: const TextStyle(fontWeight: FontWeight.bold)),
              Text(value, style: TextStyle(color: Colors.grey.shade600)),
              if (item.comments != null)
                Text(
                  item.comments ?? "",
                  style: TextStyle(color: Colors.grey.shade600, fontSize: 12),
                ),
            ],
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
    String text = "";
    if (requestOrder.maintenanceCategory != null) {
      text =
          "$text${requestOrder.serviceType?.getName(context)} • ${requestOrder.maintenanceCategory?.getName(context)}";
    } else {
      text = "$text${requestOrder.serviceType?.getName(context)}";
    }
    return Text(text, style: Theme.of(context).textTheme.bodyMedium?.copyWith(
      fontSize: 14
    ));
  }

  _buildLocation(BuildContext context, RequestOrder request) {
    String text = "${request.subLocation}";
    if (request.building != null) {
      if (AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
        text = "$text, ${request.building?.name?.ar}";
      } else {
        text = "$text, ${request.building?.name?.en}";
      }
    }
    if (request.floor != null) {
      if (AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
        text = "$text, ${request.floor?.name}";
      } else {
        text = "$text, ${request.floor?.name}";
      }
    }
    return Flexible(child: Text(text, style: const TextStyle(fontSize: 14)));
  }
}
