import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/domain/entities/orders/incident_dto.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/Roles/technician/orders/bloc/orders_bloc.dart';
import 'package:tameer_client/features/general_components/overlay_loading.dart';
import 'package:tameer_client/features/requests/add/component/machine_picker_widget.dart';
import 'package:tameer_client/features/requests/add/component/machine_rules.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../core/utils/enums.dart';
import '../../../general_components/alert_messages.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class CreateIncidentPage extends StatefulWidget {
  const CreateIncidentPage({super.key});

  @override
  State<CreateIncidentPage> createState() => _CreateIncidentPageState();
}

class _CreateIncidentPageState extends State<CreateIncidentPage> {
  final ordersBloc = getIt<OrdersBloc>();
  final loading = LoadingOverlay();

  IncidentTypeEnum selectedIncidentType = IncidentTypeEnum.safetyIncident;

  /// Chosen by the reporter, for the type Other only.
  IncidentClassificationEnum? otherClassification;

  /// An incident points at Industrial machines only, so a Facility site shows no machine field.
  bool _showsMachine = false;
  int? _assetId;
  IncidentSeverityEnum selectedSeverity = IncidentSeverityEnum.minor;
  final TextEditingController _locationController = TextEditingController();
  final TextEditingController _descriptionController = TextEditingController();

  final List<IncidentSeverityEnum> severities = [
    IncidentSeverityEnum.minor,
    IncidentSeverityEnum.moderate,
    IncidentSeverityEnum.serious,
    IncidentSeverityEnum.critical,
  ];

  @override
  void initState() {
    super.initState();
    _loadSiteDomain();
  }

  Future<void> _loadSiteDomain() async {
    try {
      final response = await getIt<RequestRepository>().getAssetOptions(limit: 1, forIncident: true);
      final domain = response.meta?.siteDomain;
      if (mounted && domain != null && domain != MachineRules.siteFacility) {
        setState(() => _showsMachine = true);
      }
    } catch (_) {
      // Offline, or a server that doesn't offer this yet: the incident goes without a machine.
    }
  }

  @override
  void dispose() {
    _locationController.dispose();
    _descriptionController.dispose();
    loading.hide();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => ordersBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        appBar: AppBar(
          backgroundColor: AppColors.scaffoldBackground,
          elevation: 0,
          centerTitle: false,
          leading: const BackButton(color: AppColors.textPrimary),
          title: Text(
            AppLocalizations.of(context)!.create_incident_report,
            style: TextStyle(
              color: AppColors.textPrimary,
              fontSize: 18.sp,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        body: BlocListener<OrdersBloc, OrdersState>(
          bloc: ordersBloc,
          listener: _listenToOrdersBloc,
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildIncidentTypeSection(),
                const SizedBox(height: 16),
                if (selectedIncidentType == IncidentTypeEnum.other) ...[
                  _buildClassificationSection(),
                  const SizedBox(height: 16),
                ],
                _buildSeveritySection(),
                const SizedBox(height: 16),
                _buildLocationSection(),
                const SizedBox(height: 16),
                if (_showsMachine) ...[
                  _buildCard(
                    child: MachinePickerWidget.forIncident(
                      onChanged: (selection) => _assetId = selection.asset?.id,
                    ),
                  ),
                  const SizedBox(height: 16),
                ],
                _buildWhatHappenedSection(),
                const SizedBox(height: 24),
                _buildActionButtons(),
                const SizedBox(height: 16),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _listenToOrdersBloc(BuildContext context, OrdersState state) {
    if (state is OrdersLoadingState) {
      loading.show(context);
    } else if (state is CreateIncidentLoaded) {
      loading.hide();
      AlertMessages(
        context,
      ).showAlertSuccess(AppLocalizations.of(context)!.report_issue_message);
    } else if (state is OrdersFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is OrdersErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
    } else {
      loading.hide();
    }
  }

  Widget _buildCard({required Widget child}) {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: AppColors.textPrimary.withOpacity(0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      padding: const EdgeInsets.all(16),
      child: child,
    );
  }

  Widget _buildSectionTitle(String title) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Text(
        title,
        style: TextStyle(
          fontSize: 15.sp,
          fontWeight: FontWeight.w600,
          color: AppColors.textPrimary,
        ),
      ),
    );
  }

  Widget _buildIncidentTypeSection() {
    return _buildCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildSectionTitle(AppLocalizations.of(context)!.incident_type),
          _buildChips(
            values: IncidentTypeEnum.values,
            selected: selectedIncidentType,
            label: (type) => type.getName(context),
            onSelected: (type) => setState(() => selectedIncidentType = type),
          ),
        ],
      ),
    );
  }

  /// Every type but Other carries its classification (CLS-05), so only Other asks for it.
  Widget _buildClassificationSection() {
    return _buildCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildSectionTitle(AppLocalizations.of(context)!.incidentClassification),
          _buildChips(
            values: IncidentClassificationEnum.values,
            selected: otherClassification,
            label: (value) => value.getName(context),
            onSelected: (value) => setState(() => otherClassification = value),
          ),
        ],
      ),
    );
  }

  Widget _buildChips<T>({
    required List<T> values,
    required T? selected,
    required String Function(T) label,
    required ValueChanged<T> onSelected,
  }) {
    return Wrap(
      spacing: 10,
      runSpacing: 10,
      children: values.map((value) {
        final isSelected = selected == value;
        return GestureDetector(
          onTap: () => onSelected(value),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            decoration: BoxDecoration(
              color: isSelected ? AppColors.primarySurfaceSelected : AppColors.white,
              border: Border.all(
                color: isSelected ? AppColors.primary : AppColors.gray300,
                width: isSelected ? 1.5 : 1,
              ),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text(
              label(value),
              style: TextStyle(
                fontSize: 13.sp,
                fontWeight: FontWeight.w500,
                color: isSelected ? AppColors.primary : AppColors.textSecondary,
              ),
            ),
          ),
        );
      }).toList(),
    );
  }

  Widget _buildSeveritySection() {
    return _buildCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildSectionTitle(AppLocalizations.of(context)!.severity),
          Row(
            children: severities.map((severity) {
              final isSelected = selectedSeverity == severity;
              return Expanded(
                child: GestureDetector(
                  onTap: () => setState(() => selectedSeverity = severity),
                  child: Container(
                    margin: EdgeInsets.only(
                      right: severity != severities.last ? 10 : 0,
                    ),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    decoration: BoxDecoration(
                      color: isSelected
                          ? AppColors.successLight
                          : AppColors.white,
                      border: Border.all(
                        color: isSelected
                            ? AppColors.success
                            : AppColors.gray300,
                        width: isSelected ? 1.5 : 1,
                      ),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    alignment: Alignment.center,
                    child: Text(
                      severity.getName(context),
                      style: TextStyle(
                        fontSize: 15.sp,
                        fontWeight: FontWeight.w500,
                        color: isSelected
                            ? AppColors.success
                            : AppColors.textSecondary,
                      ),
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  Widget _buildLocationSection() {
    return _buildCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildSectionTitle(AppLocalizations.of(context)!.location),
          TextField(
            controller: _locationController,
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context)!.location_place_holder,
              hintStyle: TextStyle(color: AppColors.textTertiary, fontSize: 15.sp),
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 14,
                vertical: 12,
              ),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(color: AppColors.gray300),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(color: AppColors.gray300),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(
                  color: AppColors.primary,
                  width: 1.5,
                ),
              ),
              filled: true,
              fillColor: AppColors.gray50,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildWhatHappenedSection() {
    return _buildCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildSectionTitle(AppLocalizations.of(context)!.what_happened),
          TextField(
            controller: _descriptionController,
            maxLines: 5,
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context)!.describe_incident,
              hintStyle: TextStyle(color: AppColors.textTertiary, fontSize: 15.sp),
              contentPadding: const EdgeInsets.all(14),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(color: AppColors.gray300),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(color: AppColors.gray300),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(
                  color: AppColors.primary,
                  width: 1.5,
                ),
              ),
              filled: true,
              fillColor: AppColors.gray50,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildActionButtons() {
    return Row(
      children: [
        Expanded(
          child: OutlinedButton(
            onPressed: () => Navigator.pop(context),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(vertical: 14),
              side: const BorderSide(color: AppColors.gray300),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
              backgroundColor: AppColors.white,
            ),
            child: Text(
              AppLocalizations.of(context)!.cancel,
              style: TextStyle(
                fontSize: 15.sp,
                fontWeight: FontWeight.w500,
                color: AppColors.textSecondary,
              ),
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: ElevatedButton(
            onPressed: _submitReport,
            style: ElevatedButton.styleFrom(
              padding: const EdgeInsets.symmetric(vertical: 14),
              backgroundColor: AppColors.primaryDark,
              foregroundColor: AppColors.white,
              elevation: 0,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            child: Text(
              AppLocalizations.of(context)!.submit,
              style: TextStyle(fontSize: 15.sp, fontWeight: FontWeight.w600),
            ),
          ),
        ),
      ],
    );
  }

  void _submitReport() {
    final isOther = selectedIncidentType == IncidentTypeEnum.other;
    if (isOther && otherClassification == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context)!.selectIncidentClassification),
        ),
      );
      return;
    }
    if (_locationController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context)!.enter_location_message),
        ),
      );
      return;
    }
    //
    if (_descriptionController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            AppLocalizations.of(context)!.enter_description_message,
          ),
        ),
      );
      return;
    }
    final dto = IncidentDto(
      // The server takes the English name, not an id (P1-20, API-04), and reads the
      // classification from it.
      incidentType: selectedIncidentType.name,
      classification: isOther ? otherClassification?.id : null,
      assetId: _assetId,
      severity: selectedSeverity.id,
      location: _locationController.text,
      description: _descriptionController.text,
    );
    ordersBloc.add(CreateIncidentEvent(dto));
  }
}
