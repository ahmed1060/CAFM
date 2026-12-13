import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/features/Roles/manager/reports/report_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../bloc/manager_bloc.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

@RoutePage()
class ReportsPage extends StatefulWidget {
  const ReportsPage({super.key});

  @override
  State<ReportsPage> createState() => _ReportsPageState();
}

class _ReportsPageState extends State<ReportsPage> {
  final loading = LoadingOverlay();
  final managerBloc = getIt<ManagerBloc>();

  @override
  void initState() {
    super.initState();
    managerBloc.add(const GetReportEvent());
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      lazy: false,
      create: (context) => managerBloc,
      child: Scaffold(
        backgroundColor: AppColors.lightGrey,
        appBar: AppBar(
          elevation: 0,
          backgroundColor: AppColors.white,
          title: Text(
            AppLocalizations.of(context)!.nav_reports,
            style: TextStyle(
              color: AppColors.textPrimary,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        body: RefreshIndicator(
          onRefresh: () => managerBloc.refresh(
            (completion) => GetReportEvent(refreshCompletion: completion),
          ),
          child: BlocConsumer<ManagerBloc, ManagerState>(
            listener: _listenToManagerBloc,
            bloc: managerBloc,
            buildWhen: (_, current) => current is ManagerReportState,
            builder: (context, state) {
              if (state is ManagerReportState) {
                return ReportWidget(report: state.report,);
              } else {
                return ListView(physics: const AlwaysScrollableScrollPhysics());
              }
            },
          ),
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