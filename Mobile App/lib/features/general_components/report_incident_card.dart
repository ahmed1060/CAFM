import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/action_card.dart';
import 'package:tameer_client/features/general_components/new_request_card.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// The incident card on a page of the signed-in user (IC-21): it goes by the permission
/// `incidents.create`, which every role has unless the Roles screen takes it away.
class ReportIncidentSection extends StatelessWidget {
  final EdgeInsets padding;

  /// On the requests page: only for a role whose app has no home page to hold the card.
  final bool onlyWithoutHome;

  const ReportIncidentSection({
    super.key,
    this.padding = EdgeInsets.zero,
    this.onlyWithoutHome = false,
  });

  /// A user saved before the server sent permissions counts as having it; the server still checks.
  static bool isShown(User? user, {bool onlyWithoutHome = false}) {
    if (user == null) return false;
    if (onlyWithoutHome && NewRequestSection.rolesWithHome.contains(user.role)) return false;
    return user.permissions?.contains('incidents.create') ?? true;
  }

  @override
  Widget build(BuildContext context) {
    if (!isShown(context.read<AuthBloc>().user, onlyWithoutHome: onlyWithoutHome)) {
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
    final strings = AppLocalizations.of(context)!;
    return ActionCard(
      icon: Icons.access_time,
      color: AppColors.secondary,
      iconBackground: AppColors.secondarySurface,
      title: strings.incident_report,
      subtitle: strings.create_incident_report,
      onTap: () => context.router.push(const CreateIncidentRoute()),
    );
  }
}
