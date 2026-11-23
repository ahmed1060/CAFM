import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';

import '../../../../../core/routes/app_router.dart';
import '../../../../../core/theme/app_colors.dart';
import '../../../../../l10n/app_localizations.dart';
import '../../../../general_components/card_view.dart';

class AddRequestCard extends StatelessWidget {
  const AddRequestCard({super.key});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16.0,vertical: 5),
      child: CardView(
        elevation: 2,
        onTap: () {
          context.router.push(const CategoryRoute());
        },
        backColor: AppColors.primary,
        splashColor: Colors.white,
        child: SizedBox(
          height: 90,
          width: double.infinity,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Card(
                margin: EdgeInsets.zero,
                elevation: 0,
                color: AppColors.accent,
                child: Padding(
                  padding: EdgeInsets.all(6.0),
                  child: Icon(Icons.add, color: AppColors.white, size: 28),
                ),
              ),
              const Spacer(),
              Text(
                AppLocalizations.of(context)!.new_request,
                style: Theme.of(context).textTheme.titleLarge?.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  fontSize: 16,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                AppLocalizations.of(context)!.create_request,
                style: Theme.of(context).textTheme.titleLarge?.copyWith(
                  color: Colors.white70,
                  fontSize: 12,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
