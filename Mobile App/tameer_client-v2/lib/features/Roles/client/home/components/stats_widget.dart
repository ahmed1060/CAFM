import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import '../../../../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

class StatsWidget extends StatelessWidget {
  const StatsWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<RequestBloc, RequestState>(
      // buildWhen: (previous, current) => current is GetRequestStatsLoaded,
      builder: (context, state) {
        if (state is GetRequestStatsLoaded) {
          final stats = state.requestStats;
          return GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            padding: EdgeInsets.symmetric(
              horizontal: AppSpacing.pageHorizontal(context),
            ),
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 12,
            mainAxisSpacing: 12,
            childAspectRatio: 1.2,
            children: [

              _buildStatCard(
                "${stats.pendingReview}",
                AppLocalizations.of(context)!.pending,
                Icons.access_time,
                AppColors.warning,
                context,
              ),
              _buildStatCard(
                "${stats.completed}",
                AppLocalizations.of(context)!.done,
                Icons.check_circle_outline,
                AppColors.success,
                context,
              ),
            ],
          );
        } else {
          return const SizedBox();
        }
      },
    );
  }
  Widget _buildStatCard(
    String value,
    String label,
    IconData icon,
    Color color,
    BuildContext context,
  ) {
    return CardView(
      elevation: 1.0,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10.r),
                ),
                child: Icon(icon, color: color, size: 20),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  label,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTypography.meta(color: AppColors.textSecondary),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16,),
          Text(
            value,
            style: AppTypography.numericKpi(color: AppColors.textPrimary),
          ),
          const SizedBox(height: 4),
        ],
      ),
    );
  }
}
