import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/reload_on_return.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/features/Roles/client/home/components/add_request_card.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/responsive.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import 'components/header_widget.dart';
import 'components/requests_widget.dart';
import 'components/stats_widget.dart';
import 'package:tameer_client/features/general_components/report_incident_card.dart';

@RoutePage()
class HomePage extends StatefulWidget {
  const HomePage({super.key});

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> with ReloadOnReturn {
  final requestBloc = getIt<RequestBloc>();
  final loading = LoadingOverlay();
  @override
  void initState() {
    super.initState();
    requestBloc.add(const GetRequestStatsEvent());
  }

  @override
  void reload() => requestBloc.add(const GetRequestStatsEvent());

  Future<void> _refresh() async {
    await Future.wait([
      requestBloc.refreshStats(),
      context.read<AuthBloc>().refreshNotificationCount(),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => requestBloc,
      child: Scaffold(
        backgroundColor: AppColors.backgroundHome,
        body: BlocListener<RequestBloc, RequestState>(
          listener: _listToRequestBloc,
          child: ResponsiveLayout.constrainTabletWidth(
            context: context,
            child: SafeArea(
              top: false,
              bottom: false,
              child: RefreshIndicator(
                onRefresh: _refresh,
                child: const SingleChildScrollView(
                  physics: AlwaysScrollableScrollPhysics(),
                  child: Column(
                    children: [
                      HeaderWidget(),
                      SizedBox(height: 24),
                      AddRequestCard(),
                      ReportIncidentSection(
                        padding: EdgeInsets.fromLTRB(16, 12, 16, 0),
                      ),
                      SizedBox(height: 24),
                      StatsWidget(),
                      SizedBox(height: 24),
                      RequestsWidget(),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    loading.hide();
    super.dispose();
  }

  void _listToRequestBloc(BuildContext context, RequestState state) {
    if (state is RequestLoadingState) {
      loading.show(context);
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
}
