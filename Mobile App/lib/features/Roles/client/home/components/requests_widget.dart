import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/components/request_card.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../requests/bloc/request_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

class RequestsWidget extends StatelessWidget {
  const RequestsWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<RequestBloc, RequestState>(
      // buildWhen: (previous, current) => current is RequestListLoaded,
      builder: (context, state) {
        if (state is GetRequestStatsLoaded) {
          return Container(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildHeader(context),
                const SizedBox(height: 12),
                ...state.list.map<RequestCard>(
                  (requestOrder) => RequestCard(requestOrder: requestOrder),
                ),
              ],
            ),
          );
        } else {
          return const SizedBox();
        }
      },
    );
  }

  _buildHeader(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Text(
            AppLocalizations.of(context)!.my_requests,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: Theme.of(context).textTheme.titleLarge?.copyWith(
                  color: AppColors.textPrimary,
                  fontWeight: FontWeight.bold,
                  fontSize: 16.sp,
                ),
          ),
        ),
        InkWell(
          onTap: () {
            context.router.push(const RequestsRoute());
          },
          child: Text(
            AppLocalizations.of(context)!.view_all,
            style: Theme.of(context).textTheme.titleLarge?.copyWith(
              color: AppColors.primary,
              fontWeight: FontWeight.w600,
              fontSize: 13.sp,
            ),
          ),
        ),
      ],
    );
  }
}
