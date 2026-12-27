import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// The incident card on a page of the signed-in user: nothing when their role may not report one,
/// or when [onlyFor] is given and they have another role.
class ReportIncidentSection extends StatelessWidget {
  final EdgeInsets padding;
  final UserRoleEnum? onlyFor;

  const ReportIncidentSection({super.key, this.padding = EdgeInsets.zero, this.onlyFor});

  @visibleForTesting
  static bool isShown(User? user, {UserRoleEnum? onlyFor}) =>
      user != null &&
      user.can('incidents.create') &&
      (onlyFor == null || user.roleId == onlyFor.id);

  @override
  Widget build(BuildContext context) {
    if (!isShown(context.read<AuthBloc>().user, onlyFor: onlyFor)) {
      return const SizedBox.shrink();
    }
    return Padding(padding: padding, child: const ReportIncidentCard());
  }
}

/// Opens the incident form.
class ReportIncidentCard extends StatelessWidget {
  const ReportIncidentCard({super.key});

  @override
  Widget build(BuildContext context) {
    return CardView(
      elevation: 1,
      padding: EdgeInsets.zero,
      onTap: () {
        context.router.push(const CreateIncidentRoute());
      },
      child: Padding(
        padding: AppSpacing.cardPadding(context),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const CircleAvatar(
              backgroundColor: AppColors.secondarySurface,
              child: Icon(Icons.access_time, color: AppColors.secondary),
            ),
            SizedBox(width: AppSpacing.listItemGap(context)),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    AppLocalizations.of(context)!.incident_report,
                    style: AppTypography.h4(),
                  ),
                  SizedBox(height: AppSpacing.inlineGap(context)),
                  Text(
                    AppLocalizations.of(context)!.create_incident_report,
                    style: AppTypography.meta(),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
