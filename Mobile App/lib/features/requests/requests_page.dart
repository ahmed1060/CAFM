import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/requests/bloc/list/request_list_bloc.dart';
import 'package:tameer_client/features/requests/components/requests_list_widget.dart';
import 'package:tameer_client/features/requests/components/search_bar_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/general_components/new_request_card.dart';
import 'package:tameer_client/features/general_components/report_incident_card.dart';

@RoutePage()
class RequestsPage extends StatefulWidget {
  const RequestsPage({super.key});

  @override
  State<RequestsPage> createState() => _RequestsPageState();
}

class _RequestsPageState extends State<RequestsPage> {
  final requestRepo = getIt<RequestRepository>();

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => RequestListBloc(requestRepo)..add(FetchItems()),
      child: Scaffold(
        backgroundColor: AppColors.white,
        appBar: AppBar(
          centerTitle: false,
          title: Text(
            // Only a client's list is their own requests.
            context.read<AuthBloc>().user?.role == UserRoleEnum.clientUser
                ? AppLocalizations.of(context)!.my_requests
                : AppLocalizations.of(context)!.nav_requests,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.textSecondary,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
            ),
          ),
          backgroundColor: AppColors.white,
        ),
        body: const Column(
          children: [
            // An admin's app has no home page: requests are the first thing they see.
            NewRequestSection(
              onlyWithoutHome: true,
              padding: EdgeInsets.fromLTRB(16, 8, 16, 0),
            ),
            ReportIncidentSection(
              onlyFor: UserRoleEnum.admin,
              padding: EdgeInsets.fromLTRB(16, 8, 16, 8),
            ),
            SearchBarWidget(),
            Expanded(child: RequestsListWidget()),
          ],
        ),
      ),
    );
  }
}
