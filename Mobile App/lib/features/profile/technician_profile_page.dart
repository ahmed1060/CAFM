import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/profile_response.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../domain/entities/auth/login_response.dart';
import '../app/bloc/app_bloc.dart';
import '../auth/bloc/auth_bloc.dart';
import '../general_components/alert_messages.dart';
import '../general_components/overlay_loading.dart';
import 'components/item_widget.dart';
import 'components/logout_widget.dart';
import 'delete_account_dialog.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class TechnicianProfilePage extends StatefulWidget {
  const TechnicianProfilePage({super.key});

  @override
  State<TechnicianProfilePage> createState() => _TechnicianProfilePageState();
}

class _TechnicianProfilePageState extends State<TechnicianProfilePage> {
  final loading = LoadingOverlay();

  @override
  void initState() {
    super.initState();
    context.read<AuthBloc>().add(const GetMyProfileEvent());
  }

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;
    return Scaffold(
      backgroundColor: AppColors.white,
      body: BlocListener<AuthBloc, AuthState>(
        listener: _listenToBloc,
        child: SingleChildScrollView(
          child: Column(
            children: [
              const ProfileHeader(),
              Transform.translate(
                offset: const Offset(0, -40),
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: _buildPageBody(context, user?.role),
                ),
              ),
            ],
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

  Widget? _buildPageBody(BuildContext context, UserRoleEnum? role) {
    return BlocBuilder<AuthBloc, AuthState>(
      buildWhen: (previous, current) => current is ProfileLoadedState,
      builder: (context, state) {
        if (state is ProfileLoadedState) {
          return Column(
            children: [
              if(state.profileResponse.data != null)
               ContactInfoCard(user: state.profileResponse.data!),
              const SizedBox(height: 16),
              if (state.profileResponse.technicianDashboard != null)
                MonthlyStatsCard(
                  technicianDashboard:
                      state.profileResponse.technicianDashboard!,
                ),
              const SizedBox(height: 16),
              // if (role == UserRoleEnum.technician) const CertificationCard(),
              // const SizedBox(height: 16),
              ItemWidget(
                icon: Icons.security_outlined,
                title: AppLocalizations.of(context)!.lbl_auth,
                onTap: () {
                  context.router.push(const SecuritySettingsRoute());
                },
              ),
              ItemWidget(
                icon: Icons.description_outlined,
                title: AppLocalizations.of(context)!.lbl_terms,
                onTap: () {
                  context.router.push(const TermsAndConditionsRoute());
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
              const LogoutWidget(),
            ],
          );
        } else {
          return const SizedBox.shrink();
        }
      },
    );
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
              title: Text('English'),
              onTap: () {
                context.read<AppBloc>().add(
                  const ChangeLanguageEvent(Locale('en')),
                );
                Navigator.pop(context);
              },
            ),
            ListTile(
              title: Text('العربية'),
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

class ProfileHeader extends StatelessWidget {
  const ProfileHeader({super.key});

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.only(top: 60, bottom: 80),
      decoration: const BoxDecoration(color: AppColors.primary),
      child: Column(
        children: [
          CircleAvatar(
            radius: 45,
            backgroundColor: AppColors.white.withOpacity(0.24),
            child: Icon(Icons.person, size: 40, color: AppColors.white),
          ),
          const SizedBox(height: 12),
          Text(
            user?.fullName ?? '',
            style: TextStyle(
              color: AppColors.white,
              fontSize: 18.sp,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            user?.role?.getName(context) ?? '',
            style: TextStyle(color: AppColors.white.withOpacity(0.7)),
          ),
          // const SizedBox(height: 10),
          // Container(
          //   padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
          //   decoration: BoxDecoration(
          //     color: AppColors.white.withOpacity(0.24),
          //     borderRadius: BorderRadius.circular(20),
          //   ),
          //   child: const Row(
          //     mainAxisSize: MainAxisSize.min,
          //     children: [
          //       Icon(Icons.workspace_premium, color: AppColors.white, size: 16),
          //       SizedBox(width: 6),
          //
          //       Text(
          //         "Level 3 Certified",
          //         style: TextStyle(color: AppColors.white),
          //       ),
          //     ],
          //   ),
          // ),
        ],
      ),
    );
  }
}

class ContactInfoCard extends StatelessWidget {
  final User user;
  const ContactInfoCard({super.key, required this.user});

  @override
  Widget build(BuildContext context) {
    return Card(
      color: AppColors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
             Text(
              AppLocalizations.of(context)!.contact_information,
              style: TextStyle(fontSize: 16.sp, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 14),
            InfoRow(icon: Icons.email, text: user.email ?? ''),
            const SizedBox(height: 10),
            InfoRow(icon: Icons.phone, text: user.phone ?? ''),
            const SizedBox(height: 10),
            InfoRow(
              icon: Icons.location_on,
              text: user.currentSite?.name ?? '',
            ),
          ],
        ),
      ),
    );
  }
}

class InfoRow extends StatelessWidget {
  final IconData icon;
  final String text;

  const InfoRow({super.key, required this.icon, required this.text});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(icon, color: AppColors.textSecondary),
        const SizedBox(width: 10),
        Expanded(child: Text(text, style: TextStyle(fontSize: 15.sp))),
      ],
    );
  }
}

class MonthlyStatsCard extends StatelessWidget {
  final TechnicianDashboard technicianDashboard;

  const MonthlyStatsCard({super.key, required this.technicianDashboard});

  @override
  Widget build(BuildContext context) {
    return Card(
      color: AppColors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context)!.this_month,
              style: TextStyle(fontSize: 16.sp, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: StatBox(
                    title: AppLocalizations.of(context)!.completed,
                    value: '${technicianDashboard.thisMonth?.completed}',
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: StatBox(
                    title: AppLocalizations.of(context)!.pending,
                    value: '${technicianDashboard.thisMonth?.inProgress}',
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: StatBox(
                    title: AppLocalizations.of(context)!.avg_time,
                    value: '${technicianDashboard.thisMonth?.avgTimeHours}h',
                  ),
                ),
                const SizedBox(width: 12),
                const Expanded(
                  child: StatBox(title: "Rating", value: "0.0 ⭐"),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class StatBox extends StatelessWidget {
  final String title;
  final String value;

  const StatBox({super.key, required this.title, required this.value});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.gray100,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: TextStyle(color: AppColors.textSecondary)),
          const SizedBox(height: 6),
          Text(
            value,
            style: TextStyle(fontSize: 18.sp, fontWeight: FontWeight.bold),
          ),
        ],
      ),
    );
  }
}

class CertificationCard extends StatelessWidget {
  const CertificationCard({super.key});

  @override
  Widget build(BuildContext context) {
    return Card(
      color: AppColors.white,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              "Certifications",
              style: TextStyle(fontSize: 16.sp, fontWeight: FontWeight.bold),
            ),
            SizedBox(height: 16),
            CertificationItem(
              title: "HVAC Specialist",
              subtitle: "Valid until Dec 2026",
            ),
            SizedBox(height: 12),
            CertificationItem(
              title: "Electrical Safety",
              subtitle: "Valid until Mar 2027",
            ),
          ],
        ),
      ),
    );
  }
}

class CertificationItem extends StatelessWidget {
  final String title;
  final String subtitle;

  const CertificationItem({
    super.key,
    required this.title,
    required this.subtitle,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.gray100,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          const Icon(Icons.workspace_premium, color: AppColors.primary),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: TextStyle(fontWeight: FontWeight.w600)),
              Text(subtitle, style: TextStyle(color: AppColors.textSecondary)),
            ],
          ),
        ],
      ),
    );
  }
}
