import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/requests/bloc/list/request_list_bloc.dart';
import 'package:tameer_client/features/requests/components/requests_list_widget.dart';
import 'package:tameer_client/features/requests/components/search_bar_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';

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
            AppLocalizations.of(context)!.my_requests,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.textSecondary,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
            ),
          ),
          backgroundColor: AppColors.white,
          bottom: const PreferredSize(
            preferredSize: Size.fromHeight(70),
            child: SearchBarWidget(),
          ),
        ),
        body: const RequestsListWidget(),
      ),
    );
  }
}
