import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/requests/request_dto.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/alert_messages.dart';
import 'package:tameer_client/features/general_components/overlay_loading.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';
import 'package:tameer_client/features/requests/add/component/add_photos_widget.dart';
import 'package:tameer_client/features/requests/add/component/building_floors_widget.dart';
import 'package:tameer_client/features/requests/add/component/category_widget.dart';
import 'package:tameer_client/features/requests/add/component/maintenance_category_widget.dart';
import 'package:tameer_client/features/requests/add/component/priority_widget.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';

import '../../../core/theme/app_colors.dart';
import '../../../domain/entities/requests/request_order.dart';
import '../../../l10n/app_localizations.dart';
import '../category_page.dart';

@RoutePage()
class AddRequestPage extends StatefulWidget {
  final Category category;

  const AddRequestPage({super.key, required this.category});

  @override
  State<AddRequestPage> createState() => _AddRequestPageState();
}

class _AddRequestPageState extends State<AddRequestPage> {
  final requestBloc = getIt<RequestBloc>();
  final loading = LoadingOverlay();

  final _descriptionController = TextEditingController();
  final _locationController = TextEditingController();
  WorkOrderPriorityEnum? _selectedPriority;
  MaintenanceCategoryEnum? _selectedMainCat;
  final List<String> _uploadedPhotos = [];
  Building? selectedBuilding;
  Floor? selectedFloor;

  @override
  void initState() {
    super.initState();
    requestBloc.add(const GetBuildingsEvent());
  }
  @override
  void dispose() {
    _descriptionController.dispose();
    _locationController.dispose();
    loading.hide();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final strings = Localizations.of<AppLocalizations>(
      context,
      AppLocalizations,
    )!;

    return BlocProvider(
      create: (context) => requestBloc,
      child: Scaffold(
        backgroundColor: AppColors.background,
        appBar: AppBar(
          backgroundColor: AppColors.primary,
          iconTheme: const IconThemeData(
            color: Colors.white, // Change your color here
          ),
          title: Text(
            strings.new_request,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.bold,
              fontSize: 18,
            ),
          ),
          centerTitle: false,
        ),
        body: BlocListener<RequestBloc, RequestState>(
          listener: _listenToRequestBloc,
          bloc: requestBloc,
          child: SafeArea(
            child: SingleChildScrollView(
              child: Padding(
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    CategoryWidget(category: widget.category),
                    if (widget.category.serviceTypeEnum ==
                        ServiceTypeEnum.maintenance)
                      MaintenanceCategoryWidget(
                        onSelect: (value) {
                          _selectedMainCat = value;
                          print('Selected: $value');
                        },
                        category: widget.category,
                      ),
                    const SizedBox(height: 16),

                    // Issue Description
                    Text(
                      strings.issueDescription,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF374151),
                      ),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _descriptionController,
                      maxLines: 5,
                      decoration: InputDecoration(
                        hintText: strings.describeIssue,
                        hintStyle: const TextStyle(
                          color: Color(0xFF9CA3AF),
                          fontSize: 14,
                        ),
                        filled: true,
                        fillColor: const Color(0xFFF9FAFB),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: Color(0xFFE5E7EB),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: Color(0xFFE5E7EB),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: Color(0xFF0D9488),
                            width: 2,
                          ),
                        ),
                        contentPadding: const EdgeInsets.all(16),
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Location
                    Text(
                      strings.location,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF374151),
                      ),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _locationController,
                      decoration: InputDecoration(
                        hintText: strings.roomFloorBuilding,
                        hintStyle: const TextStyle(
                          color: Color(0xFF9CA3AF),
                          fontSize: 14,
                        ),
                        prefixIcon: const Icon(
                          Icons.location_on_outlined,
                          color: Color(0xFF9CA3AF),
                          size: 20,
                        ),
                        filled: true,
                        fillColor: const Color(0xFFF9FAFB),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: Color(0xFFE5E7EB),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: Color(0xFFE5E7EB),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: Color(0xFF0D9488),
                            width: 2,
                          ),
                        ),
                        contentPadding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 14,
                        ),
                      ),
                    ),
                    const SizedBox(height: 8),
                    _buildBuildingFloor(context),
                    const SizedBox(height: 16),

                    // Priority
                    PriorityWidget(
                      onSelect: (value) {
                        _selectedPriority = value;
                      },
                    ),
                    // Add Photos
                    const AddPhotosWidget(),
                    const SizedBox(height: 16),
                    _buildSubmitButtons(context),
                    const SizedBox(height: 16),

                    // Submit Button - Fixed at bottom
                    // Container(
                    //   padding: const EdgeInsets.all(20.0),
                    //   decoration: const BoxDecoration(
                    //     color: Colors.white,
                    //     border: Border(
                    //       top: BorderSide(color: Color(0xFFF3F4F6), width: 1),
                    //     ),
                    //   ),
                    //   child: RoundedButton(
                    //     text: AppLocalizations.of(context)!.submitRequest,
                    //     press: () {
                    //       if (widget.category.serviceTypeEnum ==
                    //               ServiceTypeEnum.maintenance &&
                    //           _selectedMainCat == null) {
                    //         AlertMessages(context).showWarningDialog(
                    //           AppLocalizations.of(
                    //             context,
                    //           )!.select_category_type_message,
                    //         );
                    //         return;
                    //       }
                    //       if (_descriptionController.text.isEmpty) {
                    //         AlertMessages(context).showWarningDialog(
                    //           AppLocalizations.of(
                    //             context,
                    //           )!.enter_description_message,
                    //         );
                    //         return;
                    //       }
                    //
                    //       if (_locationController.text.isEmpty) {
                    //         AlertMessages(context).showWarningDialog(
                    //           AppLocalizations.of(context)!.enter_location_message,
                    //         );
                    //         return;
                    //       }
                    //       if (_selectedPriority == null) {
                    //         AlertMessages(context).showWarningDialog(
                    //           AppLocalizations.of(context)!.select_priority_message,
                    //         );
                    //         return;
                    //       }
                    //       if (_uploadedPhotos.isEmpty) {
                    //         AlertMessages(context).showWarningDialog(
                    //           AppLocalizations.of(context)!.select_photo_message,
                    //         );
                    //         return;
                    //       }
                    //       RequestDto requestDto = RequestDto(
                    //         siteId:
                    //             context.read<AuthBloc>().user?.currentSiteId ?? 0,
                    //         serviceType: widget.category.serviceTypeEnum.id,
                    //         description: _descriptionController.text,
                    //         subLocation: _locationController.text,
                    //         priority: _selectedPriority?.id,
                    //         maintenanceCategory: _selectedMainCat?.id,
                    //         photos: _uploadedPhotos,
                    //       );
                    //       requestBloc.add(CreateRequestEvent(requestDto));
                    //     },
                    //   ),
                    // ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  _buildSubmitButtons(BuildContext context) {
    final size = MediaQuery.of(context).size;
    return Row(
      children: [
        RoundedButton(
          width: (size.width * 0.5) - 25,
          color: Colors.white,
          borderColor: Colors.grey,
          borderRadius: 14,
          textStyle: const TextStyle(color: AppColors.textPrimary),
          text: AppLocalizations.of(context)!.cancel,
          press: () {
            context.router.back();
          },
        ),
        const SizedBox(width: 10),
        RoundedButton(
          width: (size.width * 0.5) - 25,
          borderRadius: 14,
          text: AppLocalizations.of(context)!.submitRequest,
          press: () {
            if (widget.category.serviceTypeEnum ==
                    ServiceTypeEnum.maintenance &&
                _selectedMainCat == null) {
              AlertMessages(context).showWarningDialog(
                AppLocalizations.of(context)!.select_category_type_message,
              );
              return;
            }
            if (_descriptionController.text.isEmpty) {
              AlertMessages(context).showWarningDialog(
                AppLocalizations.of(context)!.enter_description_message,
              );
              return;
            }

            if (_locationController.text.isEmpty) {
              AlertMessages(context).showWarningDialog(
                AppLocalizations.of(context)!.enter_location_message,
              );
              return;
            }
            if (_selectedPriority == null) {
              AlertMessages(context).showWarningDialog(
                AppLocalizations.of(context)!.select_priority_message,
              );
              return;
            }
            if (_uploadedPhotos.isEmpty) {
              AlertMessages(context).showWarningDialog(
                AppLocalizations.of(context)!.select_photo_message,
              );
              return;
            }
            RequestDto requestDto = RequestDto(
              siteId: context.read<AuthBloc>().user?.currentSiteId ?? 0,
              buildingId: selectedBuilding?.id,
              floorId: selectedFloor?.id,
              serviceType: widget.category.serviceTypeEnum.id,
              description: _descriptionController.text,
              subLocation: _locationController.text,
              priority: _selectedPriority?.id,
              maintenanceCategory: _selectedMainCat?.id,
              photos: _uploadedPhotos,
            );
            requestBloc.add(CreateRequestEvent(requestDto));
          },
        ),
      ],
    );
  }

  void _listenToRequestBloc(BuildContext context, RequestState state) {
    if (state is RequestLoadingState) {
      loading.show(context);
    } else if (state is PhotoRequestUploaded) {
      loading.hide();
      _uploadedPhotos.add(state.photoPath);
    } else if (state is CreateRequestLoaded) {
      loading.hide();
      AlertMessages(
        context,
      ).showAlertSuccess(AppLocalizations.of(context)!.request_created_message);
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

  _buildBuildingFloor(BuildContext context) {
    return BlocBuilder<RequestBloc, RequestState>(
      bloc: requestBloc,
      buildWhen: (previous, current) => current is BuildingsLoaded,
      builder: (context, state) {
        if (state is BuildingsLoaded) {
          return BuildingFloorsWidget(
            buildingList: state.list,
            onSelect: (Building building, Floor floor) {
              selectedBuilding = building;
              selectedFloor = floor;
            },
          );
        } else {
          return const SizedBox.shrink();
        }
      },
    );
  }
}
