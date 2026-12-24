import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/features/profile/components/item_widget.dart';
import 'package:tameer_client/features/profile/components/logout_widget.dart';
import 'package:tameer_client/features/profile/components/profile_header_widget.dart';
import 'package:tameer_client/features/profile/delete_account_dialog.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../app/bloc/app_bloc.dart';
import '../auth/bloc/auth_bloc.dart';
import '../general_components/alert_messages.dart';
import '../general_components/overlay_loading.dart';

@RoutePage()
class ProfilePage extends StatefulWidget {
  const ProfilePage({super.key});

  @override
  State<ProfilePage> createState() => _ProfilePageState();
}

class _ProfilePageState extends State<ProfilePage> {
  final loading = LoadingOverlay();

  @override
  void dispose() {
    loading.hide();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        backgroundColor: AppColors.primary,
        foregroundColor: AppColors.white,
        surfaceTintColor: Colors.transparent,
        actionsIconTheme: const IconThemeData(color: AppColors.white),
        iconTheme: const IconThemeData(
          color: AppColors.white, // Change your color here
        ),
        title: Text(
          AppLocalizations.of(context)!.nav_profile,
          style: Theme.of(context).textTheme.titleSmall?.copyWith(
            color: AppColors.white,
            fontWeight: FontWeight.bold,
            fontSize: 18.sp,
          ),
        ),
        centerTitle: false,
      ),
      body: BlocListener<AuthBloc, AuthState>(
        listener: _listenToBloc,
        child: RefreshIndicator(
          onRefresh: context.read<AuthBloc>().refreshProfile,
          child: SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: EdgeInsets.all(16.w),
            child: Column(
              children: [
                BlocBuilder<AuthBloc, AuthState>(
                  buildWhen: (previous, current) =>
                      current is ProfileLoadedState &&
                      current.profileResponse.data != null,
                  builder: (context, state) => ProfileHeaderWidget(
                    profile: state is ProfileLoadedState
                        ? state.profileResponse.data
                        : null,
                  ),
                ),
                SizedBox(height: 24.h),
                ItemWidget(
                  icon: Icons.description_outlined,
                  title: AppLocalizations.of(context)!.lbl_terms,
                  onTap: () {
                    context.router.push(const TermsAndConditionsRoute());
                  },
                ),
                ItemWidget(
                  icon: Icons.security_outlined,
                  title: AppLocalizations.of(context)!.lbl_auth,
                  onTap: () {
                    context.router.push(const SecuritySettingsRoute());
                  },
                ),
                ItemWidget(
                  icon: Icons.language_outlined,
                  title: AppLocalizations.of(context)!.lbl_change_language,
                  onTap: () {
                    _showLanguageDialog(context);
                  },
                ),
                ItemWidget(
                  icon: Icons.delete_forever_outlined,
                  title: AppLocalizations.of(context)!.lbl_delete_account,
                  onTap: () async {
                    final ok = await confirmDeleteAccountDialog(context);
                    if (!context.mounted || !ok) return;
                    context.read<AuthBloc>().add(const DeleteAccountEvent());
                  },
                ),
                SizedBox(height: 24.h),
                const LogoutWidget(),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _listenToBloc(BuildContext context, AuthState state) {
    if (state is AuthLoadingState) {
      loading.show(context);
    } else if (state is AuthErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
    } else if (state is AuthFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is LogoutLoadedState) {
      loading.hide();
      context.router.replaceAll([const LoginRoute()]);
    } else {
      loading.hide();
    }
  }

  void _showLanguageDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(AppLocalizations.of(context)!.selectLanguage),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              title: const Text('English'),
              onTap: () {
                context.read<AppBloc>().add(
                  const ChangeLanguageEvent(Locale('en')),
                );
                Navigator.pop(context);
              },
            ),
            ListTile(
              title: const Text('العربية'),
              onTap: () {
                context.read<AppBloc>().add(
                  const ChangeLanguageEvent(Locale('ar')),
                );
                Navigator.pop(context);
              },
            ),
          ],
        ),
      ),
    );
  }
}
