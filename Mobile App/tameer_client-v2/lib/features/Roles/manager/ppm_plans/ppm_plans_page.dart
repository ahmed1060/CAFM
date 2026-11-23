import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/manager/ppm_plans_response.dart';
import 'package:tameer_client/features/Roles/manager/ppm_plans/list_of_ppms_widget.dart';
import 'package:tameer_client/features/Roles/manager/ppm_plans/ppm_plans_card.dart';

import '../../../../core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../l10n/app_localizations.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../bloc/manager_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class PpmPlansPage extends StatefulWidget {
  const PpmPlansPage({super.key});

  @override
  State<PpmPlansPage> createState() => _PpmPlansPageState();
}

class _PpmPlansPageState extends State<PpmPlansPage> {
  final loading = LoadingOverlay();
  final managerBloc = getIt<ManagerBloc>();

  @override
  void initState() {
    super.initState();
    managerBloc.add(GetPpmPlansEvent(null));
  }

  @override
  Widget build(BuildContext context) {
    final tabs = [
      AppLocalizations.of(context)!.all,
      AppLocalizations.of(context)!.due_this_week,
      AppLocalizations.of(context)!.upcoming,
    ];
    return BlocProvider(
      create: (context) => managerBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        appBar: AppBar(
          centerTitle: false,
          title: Text(
            AppLocalizations.of(context)!.ppm_plans,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.textSecondary,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
            ),
          ),
          backgroundColor: AppColors.scaffoldBackground,
        ),
        body: BlocListener<ManagerBloc, ManagerState>(
          listener: _listenToManagerBloc,
          bloc: managerBloc,
          child: ListOfPpmsWidget(tabs: tabs),
        ),
      ),
    );
  }

  void _listenToManagerBloc(BuildContext context, ManagerState state) {
    if (state is ManagerLoadingState) {
      loading.show(context);
    } else if (state is ManagerFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is ManagerErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
    } else {
      loading.hide();
    }
  }

  @override
  void dispose() {
    loading.hide();
    super.dispose();
  }
}
