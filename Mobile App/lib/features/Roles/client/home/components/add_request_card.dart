import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../../../core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../../l10n/app_localizations.dart';
import '../../../../auth/bloc/auth_bloc.dart';
import '../../../../general_components/card_view.dart';
import '../../../../general_components/new_request_card.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

class AddRequestCard extends StatelessWidget {
  const AddRequestCard({super.key});

  @override
  Widget build(BuildContext context) {
    if (!NewRequestSection.isShown(context.read<AuthBloc>().user)) {
      return const SizedBox.shrink();
    }
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16.0,vertical: 5),
      child: CardView(
        elevation: 2,
        padding: EdgeInsets.zero,
        onTap: () {
          // The department is the type now: straight to the form (P1-31, contract C3).
          context.router.push(const AddRequestRoute());
        },
        backColor: AppColors.primary,
        splashColor: AppColors.white,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: SizedBox(
            width: double.infinity,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Card(
                  margin: EdgeInsets.zero,
                  elevation: 0,
                  color: AppColors.primaryBadge,
                  child: Padding(
                    padding: EdgeInsets.all(6.0),
                    child: Icon(Icons.add, color: AppColors.white, size: 28),
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  AppLocalizations.of(context)!.new_request,
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    color: AppColors.white,
                    fontWeight: FontWeight.bold,
                    fontSize: 16.sp,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  AppLocalizations.of(context)!.create_request,
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    color: AppColors.white.withOpacity(0.7),
                    fontSize: 11.sp,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
