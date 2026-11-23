import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';

import '../../../../../core/theme/app_colors.dart';
import '../../../../../l10n/app_localizations.dart';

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
            padding: const EdgeInsets.symmetric(horizontal: 16),
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 12,
            mainAxisSpacing: 12,
            childAspectRatio: 1.2,
            children: [

              _buildStatCard(
                "${stats.pendingReview}",
                AppLocalizations.of(context)!.pending,
                Icons.access_time,
                Colors.orange,
                context,
              ),
              _buildStatCard(
                "${stats.completed}",
                AppLocalizations.of(context)!.done,
                Icons.check_circle_outline,
                Colors.green,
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
                  color: color.withOpacity(0.15),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, color: color, size: 20),
              ),
              const SizedBox(width: 10,),
              Text(
                label,
                style: Theme.of(context).textTheme.titleLarge?.copyWith(
                  color: Colors.grey,
                  fontWeight: FontWeight.w500,
                  fontSize: 12,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16,),
          Text(
            value,
            style: Theme.of(context).textTheme.titleLarge?.copyWith(
              color: Colors.black54,
              fontWeight: FontWeight.w600,
              fontSize: 30,
            ),
          ),
          const SizedBox(height: 4),
        ],
      ),
    );
  }
}
