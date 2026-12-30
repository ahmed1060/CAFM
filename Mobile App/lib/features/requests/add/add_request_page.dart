import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';
import 'package:tameer_client/domain/entities/requests/request_dto.dart';
import 'package:tameer_client/domain/entities/requests/site_option.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/alert_messages.dart';
import 'package:tameer_client/features/general_components/overlay_loading.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';
import 'package:tameer_client/features/requests/add/component/add_photos_widget.dart';
import 'package:tameer_client/features/requests/add/component/building_floors_widget.dart';
import 'package:tameer_client/features/requests/add/component/department_widget.dart';
import 'package:tameer_client/features/requests/add/component/machine_picker_widget.dart';
import 'package:tameer_client/features/requests/add/component/machine_rules.dart';
import 'package:tameer_client/features/requests/add/component/priority_widget.dart';
import 'package:tameer_client/features/requests/add/component/site_widget.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../domain/entities/requests/request_order.dart';
import '../../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class AddRequestPage extends StatefulWidget {
  // The department is the request's type (P1-31, contract C3): no category step before it.
  const AddRequestPage({super.key});

  @override
  State<AddRequestPage> createState() => _AddRequestPageState();
}

class _AddRequestPageState extends State<AddRequestPage> {
  final requestBloc = getIt<RequestBloc>();
  final loading = LoadingOverlay();

  final _descriptionController = TextEditingController();
  final _locationController = TextEditingController();
  WorkOrderPriorityEnum? _selectedPriority;
  final List<String> _uploadedPhotos = [];
  Building? selectedBuilding;
  Floor? selectedFloor;
  Department? selectedDepartment;
  DepartmentCategory? selectedCategory;
  MachineSelection _machine = const MachineSelection();
  final _machineNoteController = TextEditingController();
  // Site domain (Dec 22): read once from /assets/options; a Both site asks for the request's
  // domain when no machine is chosen.
  int? _siteDomain;
  // IC-11: the server lists only Industrial machines for this user (a client).
  bool _industrialOnly = false;
  int? _requestDomain;
  // IC-22: an admin isn't bound to a site, so the form asks for it first. Everyone else's
  // request goes to their current site: the server sets it, and [_siteId] stays null.
  late final bool _choosesSite;
  List<SiteOption> _sites = const [];
  int? _siteId;

  @override
  void initState() {
    super.initState();
    _choosesSite = MachineRules.choosesSite(context.read<AuthBloc>().user?.role);
    if (_choosesSite) {
      _loadSites();
    } else {
      _loadSiteLists();
    }
  }

  Future<void> _loadSites() async {
    try {
      final response = await getIt<RequestRepository>().getSiteOptions();
      if (!mounted) return;
      setState(() => _sites = response.data);
      if (_sites.length == 1) _chooseSite(_sites.single.id);
    } on Exception catch (e) {
      if (mounted) AlertMessages(context).showError(e);
    }
  }

  /// Everything after the site belongs to it, so a new site clears what was chosen.
  void _chooseSite(int siteId) {
    setState(() {
      _siteId = siteId;
      selectedBuilding = null;
      selectedFloor = null;
      selectedDepartment = null;
      selectedCategory = null;
      _machine = const MachineSelection();
      _machineNoteController.clear();
      _siteDomain = null;
      _requestDomain = null;
    });
    _loadSiteLists();
  }

  int? get _requestSiteId => _siteId ?? context.read<AuthBloc>().user?.currentSiteId;

  void _loadSiteLists() {
    requestBloc.add(GetBuildingsEvent(_requestSiteId));
    requestBloc.add(GetDepartmentsEvent(_siteId));
    _loadSiteDomain();
  }

  Future<void> _loadSiteDomain() async {
    final siteId = _siteId;
    try {
      final response = await getIt<RequestRepository>().getAssetOptions(
        limit: 1,
        siteId: siteId,
      );
      // Another site may have been chosen meanwhile.
      if (mounted && siteId == _siteId) {
        setState(() {
          _siteDomain = response.meta?.siteDomain;
          _industrialOnly = response.meta?.industrialOnly ?? false;
        });
      }
    } catch (_) {
      // The server applies the rule on submit either way.
    }
  }
  @override
  void dispose() {
    _descriptionController.dispose();
    _locationController.dispose();
    _machineNoteController.dispose();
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
          foregroundColor: AppColors.white,
          surfaceTintColor: Colors.transparent,
          actionsIconTheme: const IconThemeData(color: AppColors.white),
          iconTheme: const IconThemeData(
            color: AppColors.white, // Change your color here
          ),
          title: Text(
            strings.new_request,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.white,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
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
                    if (_choosesSite)
                      SiteWidget(
                        // A new list, or its only site, starts the field again.
                        key: ValueKey('site-${_sites.length}'),
                        sites: _sites,
                        selectedId: _siteId,
                        onSelect: _chooseSite,
                      ),

                    // Issue Description
                    Text(
                      strings.issueDescription,
                      style: TextStyle(
                        fontSize: 15.sp,
                        fontWeight: FontWeight.w600,
                        color: AppColors.textLabel,
                      ),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _descriptionController,
                      maxLines: 5,
                      decoration: InputDecoration(
                        hintText: strings.describeIssue,
                        hintStyle: TextStyle(
                          color: AppColors.textTertiary,
                          fontSize: 15.sp,
                        ),
                        filled: true,
                        fillColor: AppColors.gray50,
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: AppColors.border,
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: AppColors.border,
                          ),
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

                    // Location
                    Text(
                      strings.location,
                      style: TextStyle(
                        fontSize: 15.sp,
                        fontWeight: FontWeight.w600,
                        color: AppColors.textLabel,
                      ),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _locationController,
                      decoration: InputDecoration(
                        hintText: strings.roomFloorBuilding,
                        hintStyle: TextStyle(
                          color: AppColors.textTertiary,
                          fontSize: 15.sp,
                        ),
                        prefixIcon: const Icon(
                          Icons.location_on_outlined,
                          color: AppColors.textTertiary,
                          size: 20,
                        ),
                        filled: true,
                        fillColor: AppColors.gray50,
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: AppColors.border,
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: AppColors.border,
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(8),
                          borderSide: const BorderSide(
                            color: AppColors.primary,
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
                    _buildDepartment(context),
                    _buildDepartmentCategory(context),
                    _buildMachine(context),
                    _buildRequestDomain(context),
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
                    //     color: AppColors.white,
                    //     border: Border(
                    //       top: BorderSide(color: AppColors.gray100, width: 1),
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
          color: AppColors.white,
          borderColor: AppColors.textSecondary,
          borderRadius: 14,
          textStyle: TextStyle(color: AppColors.textPrimary),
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
            if (_choosesSite && _siteId == null) {
              AlertMessages(context).showWarningDialog(
                AppLocalizations.of(context)!.selectSiteMessage,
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
            if (selectedDepartment == null) {
              AlertMessages(context).showWarningDialog(
                AppLocalizations.of(context)!.select_department_message,
              );
              return;
            }
            // The server asks for a category when the department has any (contract C3).
            if ((selectedDepartment?.categories ?? const <DepartmentCategory>[])
                    .isNotEmpty &&
                selectedCategory == null) {
              AlertMessages(context).showWarningDialog(
                AppLocalizations.of(context)!.select_category_message,
              );
              return;
            }
            if (!_machineReady(context)) return;
            if (!_domainReady(context)) return;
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
              siteId: _requestSiteId,
              buildingId: selectedBuilding?.id,
              floorId: selectedFloor?.id,
              departmentId: selectedDepartment?.id,
              departmentCategoryId: selectedCategory?.id,
              description: _descriptionController.text,
              subLocation: _locationController.text,
              priority: _selectedPriority?.id,
              photos: _uploadedPhotos,
              assetId: _machine.asset?.id,
              scanToken: _machine.asset == null ? null : _machine.scanToken,
              machineNote: _machine.asset == null || _machineNoteController.text.trim().isEmpty
                  ? null
                  : _machineNoteController.text.trim(),
              requestDomain:
                  MachineRules.asksDomain(siteDomain: _siteDomain, asset: _machine.asset)
                      ? _requestDomain
                      : null,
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
            key: ValueKey('buildings-$_siteId'),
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

  _buildDepartment(BuildContext context) {
    return BlocBuilder<RequestBloc, RequestState>(
      bloc: requestBloc,
      buildWhen: (previous, current) => current is DepartmentsLoaded,
      builder: (context, state) {
        if (state is DepartmentsLoaded) {
          return DepartmentWidget(
            key: ValueKey('departments-$_siteId'),
            departmentList: state.list,
            onSelect: (department) {
              setState(() {
                selectedDepartment = department;
                selectedCategory = null;
                _machine = const MachineSelection();
                _machineNoteController.clear();
              });
            },
          );
        } else {
          return const SizedBox.shrink();
        }
      },
    );
  }

  /// The machine field, for departments that work on assets (not Soft), as on the web.
  Widget _buildMachine(BuildContext context) {
    final department = selectedDepartment;
    if (!MachineRules.showsPicker(department, siteDomain: _siteDomain, industrialOnly: _industrialOnly)) {
      return const SizedBox.shrink();
    }
    return MachinePickerWidget(
      key: ValueKey('machine-$_siteId-${department!.id}'),
      department: department,
      siteId: _siteId,
      roleId: context.read<AuthBloc>().user?.roleId,
      noteController: _machineNoteController,
      onChanged: (selection) => setState(() => _machine = selection),
    );
  }

  /// On a Both site with no machine, Facility or Industrial (decision #11).
  Widget _buildRequestDomain(BuildContext context) {
    if (!MachineRules.asksDomain(siteDomain: _siteDomain, asset: _machine.asset)) {
      return const SizedBox.shrink();
    }
    final strings = AppLocalizations.of(context)!;
    Widget choice(int value, String label) => ChoiceChip(
          label: Text(label),
          selected: _requestDomain == value,
          onSelected: (_) => setState(() => _requestDomain = value),
        );
    return Padding(
      padding: const EdgeInsets.only(top: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(strings.requestDomain, style: const TextStyle(color: AppColors.textPrimary)),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            children: [
              choice(MachineRules.domainFacility, strings.requestDomainFacility),
              choice(MachineRules.domainIndustrial, strings.requestDomainIndustrial),
            ],
          ),
        ],
      ),
    );
  }

  /// The domain is chosen where asked, and an Industrial Hard request has its machine. The
  /// server applies the same rules; this saves a failed send.
  bool _domainReady(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    if (MachineRules.asksDomain(siteDomain: _siteDomain, asset: _machine.asset) &&
        _requestDomain == null) {
      AlertMessages(context).showWarningDialog(strings.requestDomainRequired);
      return false;
    }
    if (MachineRules.needsMachine(
      siteDomain: _siteDomain,
      chosenDomain: _requestDomain,
      department: selectedDepartment,
      asset: _machine.asset,
    )) {
      AlertMessages(context).showWarningDialog(strings.machineRequiredIndustrial);
      return false;
    }
    return true;
  }

  /// A machine picked from the list on a scan-only site: staff need a note, others must scan.
  /// The server applies the same rule; this saves a failed send.
  bool _machineReady(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    final picked = MachineRules.pickedWhereScanRequired(
      siteRequiresScan: _machine.siteRequiresScan,
      department: selectedDepartment,
      asset: _machine.asset,
      scanToken: _machine.scanToken,
    );
    if (!picked) return true;
    if (!MachineRules.isStaff(context.read<AuthBloc>().user?.roleId)) {
      AlertMessages(context).showWarningDialog(strings.machineScanRequired);
      return false;
    }
    if (_machineNoteController.text.trim().isEmpty) {
      AlertMessages(context).showWarningDialog(strings.machineNoteRequired);
      return false;
    }
    return true;
  }

  /// The chosen department's categories, when it has any; one must be picked (contract C3).
  Widget _buildDepartmentCategory(BuildContext context) {
    final categories = selectedDepartment?.categories ?? const <DepartmentCategory>[];
    if (categories.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(top: 16),
      child: DropdownButtonFormField<DepartmentCategory>(
        key: ValueKey(selectedDepartment?.id),
        initialValue: selectedCategory,
        isExpanded: true,
        decoration: InputDecoration(
          labelText: AppLocalizations.of(context)!.departmentCategory,
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
        ),
        items: [
          for (final category in categories)
            DropdownMenuItem(
              value: category,
              child: Text(category.name?.getName(context) ?? ''),
            ),
        ],
        onChanged: (category) => setState(() => selectedCategory = category),
      ),
    );
  }
}
