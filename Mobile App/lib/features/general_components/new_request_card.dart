import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/general_components/action_card.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// The "New Request" card on a page of the signed-in user (CC-34): it goes by the permission
/// `corrective_requests.create`, not by the role's name, so the Roles screen opens or closes it.
class NewRequestSection extends StatelessWidget {
  final EdgeInsets padding;

  /// On the requests page: only for a role whose app has no home page to hold the card.
  final bool onlyWithoutHome;

  const NewRequestSection({
    super.key,
    this.padding = EdgeInsets.zero,
    this.onlyWithoutHome = false,
  });

  /// The other roles' apps open on the requests page.
  static const rolesWithHome = {
    UserRoleEnum.clientUser,
    UserRoleEnum.technician,
    UserRoleEnum.supervisor,
    UserRoleEnum.siteManager,
  };

  /// A user saved before the server sent permissions keeps what the app showed then: the card
  /// was the client's only.
  static bool isShown(User? user, {bool onlyWithoutHome = false}) {
    if (user == null) return false;
    if (onlyWithoutHome && rolesWithHome.contains(user.role)) return false;
    return user.permissions?.contains('corrective_requests.create') ??
        user.role == UserRoleEnum.clientUser;
  }

  @override
  Widget build(BuildContext context) {
    if (!isShown(
      context.read<AuthBloc>().user,
      onlyWithoutHome: onlyWithoutHome,
    )) {
      return const SizedBox.shrink();
    }
    final strings = AppLocalizations.of(context)!;
    return Padding(
      padding: padding,
      child: ActionCard(
        icon: Icons.add,
        color: AppColors.white,
        iconBackground: AppColors.primary,
        title: strings.new_request,
        subtitle: strings.create_request,
        onTap: () => context.router.push(const AddRequestRoute()),
      ),
    );
  }
}
