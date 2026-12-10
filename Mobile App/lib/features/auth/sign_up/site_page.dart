import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/domain/entities/auth/signup_dto.dart';
import 'package:tameer_client/domain/entities/auth/sites_response.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/auth/sign_up/components/site_list_widget.dart';
import 'package:tameer_client/features/general_components/overlay_loading.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../core/utils/enums.dart';
import '../../../l10n/app_localizations.dart';
import '../../general_components/alert_messages.dart';
import '../../general_components/rounded_button.dart';
import 'components/roles_widget.dart';
import 'components/site_card.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class SitePage extends StatefulWidget {
  final SignupDto signupDto;

  const SitePage({super.key, required this.signupDto});

  @override
  State<SitePage> createState() => _SitePageState();
}

class _SitePageState extends State<SitePage> {
  final loading = LoadingOverlay();
  final _searchController = TextEditingController();
  RegisterSite? _selectedSite;
  UserRoleEnum? role;

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    context.read<AuthBloc>().add(const GetSitesEvent(1));
    return BlocListener<AuthBloc, AuthState>(
      listener: _listenToBloc,
      child: Scaffold(
        backgroundColor: AppColors.white,
        appBar: AppBar(
          backgroundColor: AppColors.primary,
          foregroundColor: AppColors.white,
          surfaceTintColor: Colors.transparent,
          actionsIconTheme: const IconThemeData(color: AppColors.white),
          iconTheme: const IconThemeData(
            color: AppColors.white, // Change your color here
          ),
          title: Text(
            AppLocalizations.of(context)!.select_site,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.white,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
            ),
          ),
          centerTitle: false,
        ),
        body: SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(20.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // Title
                Text(
                  AppLocalizations.of(context)!.select_site,
                  style: TextStyle(
                    fontSize: 16.sp,
                    color: AppColors.textSecondary,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  AppLocalizations.of(context)!.choose_site_slogo,
                  style: TextStyle(fontSize: 15.sp, color: AppColors.textSecondary),
                ),
                const SizedBox(height: 24),
                Expanded(child: _buildListSites(context)),
                RolesWidget(
                  onSelect: (UserRoleEnum userRole) {
                    role = userRole;
                  },
                ),
                // Submit Button - Fixed at bottom
                // Continue Button
                Padding(
                  padding: const EdgeInsets.symmetric(vertical: 20.0),
                  child: RoundedButton(
                    text: AppLocalizations.of(context)!.submit_request,
                    press: () {
                      print('Selected site: $_selectedSite');
                      if (role == null) {
                        AlertMessages(context).showWarningDialog(
                          AppLocalizations.of(context)!.should_select_role,
                        );
                        return;
                      }
                      if (_selectedSite == null) {
                        AlertMessages(context).showWarningDialog(
                          AppLocalizations.of(context)!.select_site,
                        );
                        return;
                      }
                      SignupDto dto = SignupDto(
                        siteId: _selectedSite?.id,
                        role: role?.id,
                        firstName: widget.signupDto.firstName,
                        lastName: widget.signupDto.lastName,
                        email: widget.signupDto.email,
                        phone: widget.signupDto.phone,
                        password: widget.signupDto.password,
                        passwordConfirmation:
                            widget.signupDto.passwordConfirmation,
                      );
                      context.read<AuthBloc>().add(RegisterEvent(dto));
                    },
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  _buildListSites(BuildContext context) {
    return BlocBuilder<AuthBloc, AuthState>(
      buildWhen: (previous, current) => current is SitesLoadedState,
      builder: (context, state) {
        if (state is SitesLoadedState) {
          return SiteListWidget(
            list: state.list,
            onSelect: (site) {
              _selectedSite = site;
            },
          );
        } else {
          return const SizedBox();
        }
      },
    );
  }

  void _listenToBloc(BuildContext context, AuthState state) {
    if (state is AuthLoadingState) {
      loading.show(context);
    } else if (state is UserRegisteredState) {
      loading.hide();
      context.router.replaceAll([ApprovalRoute(user: state.user)]);
    } else if (state is AuthErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
    } else if (state is AuthFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else {
      loading.hide();
    }
  }
}
