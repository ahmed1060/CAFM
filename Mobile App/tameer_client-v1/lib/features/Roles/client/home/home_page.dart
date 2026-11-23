import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/features/Roles/client/home/components/add_request_card.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import 'components/header_widget.dart';
import 'components/requests_widget.dart';
import 'components/stats_widget.dart';

@RoutePage()
class HomePage extends StatefulWidget {
  const HomePage({super.key});

  @override
  State<HomePage> createState() => _HomePageState();
}

class _HomePageState extends State<HomePage> {
  final requestBloc = getIt<RequestBloc>();
  final loading = LoadingOverlay();

  @override
  Widget build(BuildContext context) {
    requestBloc.add(const GetRequestStatsEvent());
    return BlocProvider(
      create: (context) => requestBloc,
      child: Scaffold(
        backgroundColor: AppColors.backgroundHome,
        body: BlocListener<RequestBloc, RequestState>(
          listener: _listToRequestBloc,
          child: const SafeArea(
            child: SingleChildScrollView(
              child: Column(
                children: [
                  HeaderWidget(),
                  SizedBox(height: 16),
                  AddRequestCard(),
                  SizedBox(height: 8),
                  StatsWidget(),
                  SizedBox(height: 16),
                  RequestsWidget(),
                ],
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
