import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/utils/extensions.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:tameer_client/domain/entities/auth/security_overview_response.dart';
import '../../../core/routes/app_router.dart';
import '../../../l10n/app_localizations.dart';
import '../../general_components/alert_messages.dart';
import '../../general_components/overlay_loading.dart';
import '../bloc/auth_bloc.dart';

@RoutePage()
class SecuritySettingsPage extends StatefulWidget {
  const SecuritySettingsPage({super.key});

  @override
  State<SecuritySettingsPage> createState() => _SecuritySettingsPageState();
}

class _SecuritySettingsPageState extends State<SecuritySettingsPage> {
  final loading = LoadingOverlay();

  static const Color primaryGreen  = Color(0xFF22C55E);
  static const Color lightGreen    = Color(0xFFDCFCE7);
  static const Color primaryBlue   = Color(0xFF1D4ED8);
  static const Color lightBlue     = Color(0xFFEFF6FF);
  static const Color primaryRed    = Color(0xFFEF4444);
  static const Color textPrimary   = Color(0xFF111827);
  static const Color textSecondary = Color(0xFF6B7280);
  static const Color pageBg        = Color(0xFFF9FAFB);
  static const Color iconBg        = Color(0xFFF3F4F6);

  @override
  void initState() {
    context.read<AuthBloc>().add(const GetSecurityOverviewEvent());
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;

    return Scaffold(
      backgroundColor: pageBg,
      appBar: AppBar(
        backgroundColor: pageBg,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios_new_rounded,
              color: textPrimary, size: 20),
          onPressed: () => Navigator.of(context).pop(),
        ),
        title: Text(
          l10n.security,
          style: const TextStyle(
              color: textPrimary, fontWeight: FontWeight.w600, fontSize: 17),
        ),
        centerTitle: true,
      ),
      body: BlocConsumer<AuthBloc,AuthState>(
          listener: _listenToBloc,
          builder: (context,state) {
            if(state is SecurityOverviewLoadedState){
              return _buildPageContent(context,state.overview);
            }else {
              return const SizedBox.shrink();
            }
          }
      ),
    );
  }

   _buildPageContent(BuildContext context, SecurityOverviewResponse overview) {
    final l10n = AppLocalizations.of(context)!;
    return  SingleChildScrollView(
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // ── Two-Factor Authentication ──
          _SectionCard(
            child: Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: const BoxDecoration(
                      color: Color(0xFFE0F2FE), shape: BoxShape.circle),
                  child: const Icon(Icons.shield_outlined,
                      color: Color(0xFF0369A1), size: 22),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.twoFactorAuth,
                          style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w700,
                              color: textPrimary)),
                      const SizedBox(height: 3),
                      Text(l10n.twoFactorSubtitle,
                          style: const TextStyle(
                              fontSize: 13, color: textSecondary)),
                    ],
                  ),
                ),
                Switch(
                  value: overview.twoFactor?.enabled == true,
                  onChanged: (val) {},
                  activeColor: primaryGreen,
                  inactiveThumbColor: Colors.white,
                  inactiveTrackColor: const Color(0xFFD1D5DB),
                ),
              ],
            ),
          ),

          const SizedBox(height: 16),

          // ── Account Credentials ──
          _SectionCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l10n.accountCredentials,
                    style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: textPrimary)),
                const SizedBox(height: 8),
                _CredentialRow(
                  icon: Icons.lock_outline_rounded,
                  title: l10n.password,
                  subtitle: l10n.passwordLastChanged,
                  onTap: () {
                    context.router.push(const ChangePasswordRoute());
                  },
                ),
                const _Divider(),
                _CredentialRow(
                  icon: Icons.mail_outline_rounded,
                  title: l10n.emailAddress,
                  subtitle: overview.accountCredentials?.email??'',
                  onTap: () {},
                ),
                const _Divider(),
                _CredentialRow(
                  icon: Icons.phone_outlined,
                  title: l10n.phoneNumber,
                  subtitle: overview.accountCredentials?.phone??'',
                  onTap: () {},
                ),
              ],
            ),
          ),

          const SizedBox(height: 16),

          // ── Active Sessions ──
          _SectionCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l10n.activeSessions,
                    style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: textPrimary)),
                const SizedBox(height: 4),
                Text(l10n.activeSessionsSubtitle,
                    style:
                    const TextStyle(fontSize: 13, color: textSecondary)),
                const SizedBox(height: 16),

                // Current device
                if(overview.activeSessions?.isNotEmpty == true)
                ...overview.activeSessions!.map<Widget>((value){
                  return  _SessionRow(
                    icon: Icons.smartphone_rounded,
                    iconBgColor: lightGreen,
                    iconColor: primaryGreen,
                    deviceName: value.deviceName??'',
                    location: "--",
                    lastActive: TimeDateHelper.getReadableDateTime(value.lastActiveAt??'', AppLocalizations.of(context)!.localeName),
                    badge: value.isCurrent == true? _Badge(
                        label: l10n.current,
                        color: primaryGreen,
                        bg: lightGreen) : Text(l10n.revoke,
                        style: const TextStyle(
                            color: primaryRed,
                            fontWeight: FontWeight.w600,
                            fontSize: 14)),
                  );
                }),
              ],
            ),
          ),

          const SizedBox(height: 16),

          // ── Security Tips ──
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: lightBlue,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFBFDBFE), width: 1),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(Icons.shield_outlined,
                        color: primaryBlue, size: 20),
                    const SizedBox(width: 8),
                    Text(l10n.securityTips,
                        style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: primaryBlue)),
                  ],
                ),
                const SizedBox(height: 12),
                ...[
                  l10n.tip1,
                  l10n.tip2,
                  l10n.tip3,
                  l10n.tip4,
                ].map(
                      (tip) => Padding(
                    padding: const EdgeInsets.only(bottom: 6),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('• ',
                            style: TextStyle(
                                color: primaryBlue,
                                fontSize: 14,
                                fontWeight: FontWeight.bold)),
                        Expanded(
                          child: Text(tip,
                              style: const TextStyle(
                                  color: primaryBlue, fontSize: 14)),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 24),
        ],
      ),
    );
  }

  void _listenToBloc(BuildContext context, AuthState state) {
    if (state is AuthLoadingState) {
      loading.show(context);
    }else if (state is AuthErrorState) {
      AlertMessages(context).showErrorMessage(state.error);
      loading.hide();
    } else if (state is AuthFailedWithException) {
      AlertMessages(context).showError(state.exception);
      loading.hide();
    } else {
      loading.hide();
    }
  }

  @override
  void dispose() {
    loading.hide();
    super.dispose();
  }

}

// ── Reusable Widgets ──────────────────────────

class _SectionCard extends StatelessWidget {
  final Widget child;
  const _SectionCard({required this.child});

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(18),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      boxShadow: [
        BoxShadow(
          color: Colors.black.withOpacity(0.05),
          blurRadius: 10,
          offset: const Offset(0, 2),
        ),
      ],
    ),
    child: child,
  );
}

class _CredentialRow extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  const _CredentialRow({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Row(
          children: [
            Icon(icon, color: const Color(0xFF9CA3AF), size: 22),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title,
                      style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w600,
                          color: Color(0xFF111827))),
                  const SizedBox(height: 3),
                  Text(subtitle,
                      style: const TextStyle(
                          fontSize: 13, color: Color(0xFF6B7280))),
                ],
              ),
            ),
            const Icon(Icons.chevron_right_rounded,
                color: Color(0xFF9CA3AF), size: 22),
          ],
        ),
      ),
    );
  }
}

class _SessionRow extends StatelessWidget {
  final IconData icon;
  final Color iconBgColor;
  final Color iconColor;
  final String deviceName;
  final String location;
  final String lastActive;
  final Widget badge;

  const _SessionRow({
    required this.icon,
    required this.iconBgColor,
    required this.iconColor,
    required this.deviceName,
    required this.location,
    required this.lastActive,
    required this.badge,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
                color: iconBgColor, shape: BoxShape.circle),
            child: Icon(icon, color: iconColor, size: 22),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Text(deviceName,
                        style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                            color: Color(0xFF111827))),
                    const SizedBox(width: 8),
                    badge,
                  ],
                ),
                const SizedBox(height: 3),
                Text('$location • $lastActive',
                    style: const TextStyle(
                        fontSize: 13, color: Color(0xFF6B7280))),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  final String label;
  final Color color;
  final Color bg;

  const _Badge({required this.label, required this.color, required this.bg});

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
    decoration: BoxDecoration(
        color: bg, borderRadius: BorderRadius.circular(20)),
    child: Text(label,
        style: TextStyle(
            color: color, fontSize: 12, fontWeight: FontWeight.w600)),
  );
}

class _Divider extends StatelessWidget {
  const _Divider();
  @override
  Widget build(BuildContext context) =>
      const Divider(height: 1, color: Color(0xFFF3F4F6));
}