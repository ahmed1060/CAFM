import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../l10n/app_localizations.dart';
import '../../general_components/alert_messages.dart';
import '../../general_components/overlay_loading.dart';
import '../bloc/auth_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

@RoutePage()
class ForgotPasswordPage extends StatefulWidget {
  const ForgotPasswordPage({super.key});

  @override
  State<ForgotPasswordPage> createState() => _ForgotPasswordPageState();
}

class _ForgotPasswordPageState extends State<ForgotPasswordPage> {
  final loading = LoadingOverlay();

  final TextEditingController _emailController = TextEditingController();
  static const Color backgroundColor    = AppColors.white;
  static const Color textPrimaryColor   = AppColors.textPrimary;
  static const Color textSecondaryColor = AppColors.textSecondary;
  static const Color inputBorderColor   = AppColors.border;
  static const Color inputFillColor     = AppColors.gray50;
  static const Color iconBgColor        = AppColors.gray100;

  @override
  void dispose() {
    _emailController.dispose();
    loading.hide();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n  = AppLocalizations.of(context)!;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    return BlocListener<AuthBloc,AuthState>(
    listener: _listenToBloc,
      child: Scaffold(
        backgroundColor: backgroundColor,
        body: SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 24.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                const SizedBox(height: 60),

                // ── Mail Icon ──
                Container(
                  width: 100,
                  height: 100,
                  decoration: BoxDecoration(
                    color: iconBgColor,
                    borderRadius: BorderRadius.circular(24),
                  ),
                  child: const Center(
                    child: Icon(Icons.mail_outline_rounded, size: 48, color: AppColors.primary),
                  ),
                ),

                const SizedBox(height: 36),

                // ── Title ──
                Text(
                  l10n.forgotPassword,
                  style: TextStyle(
                    fontSize: 28.sp,
                    fontWeight: FontWeight.w700,
                    color: textPrimaryColor,
                    letterSpacing: -0.5,
                  ),
                  textAlign: TextAlign.center,
                ),

                const SizedBox(height: 12),

                // ── Subtitle ──
                Text(
                  l10n.forgotPasswordSubtitle,
                  style: TextStyle(
                    fontSize: 15.sp,
                    color: textSecondaryColor,
                    height: 1.5,
                  ),
                  textAlign: TextAlign.center,
                ),

                const SizedBox(height: 40),

                // ── Email Label ──
                Align(
                  alignment: isRtl ? Alignment.centerRight : Alignment.centerLeft,
                  child: Text(
                    l10n.emailAddress,
                    style: TextStyle(
                      fontSize: 15.sp,
                      fontWeight: FontWeight.w600,
                      color: textPrimaryColor,
                    ),
                  ),
                ),

                const SizedBox(height: 8),

                // ── Email Input ──
                TextField(
                  controller: _emailController,
                  keyboardType: TextInputType.emailAddress,
                  textDirection: TextDirection.ltr, // email always LTR
                  style: TextStyle(fontSize: 17.sp, color: textPrimaryColor),
                  decoration: InputDecoration(
                    hintText: l10n.emailHint,
                    hintStyle: TextStyle(color: AppColors.textPlaceholder, fontSize: 17.sp),
                    filled: true,
                    fillColor: inputFillColor,
                    contentPadding:
                    const EdgeInsets.symmetric(horizontal: 16, vertical: 18),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: inputBorderColor, width: 1.5),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: inputBorderColor, width: 1.5),
                    ),
                    focusedBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: AppColors.primary, width: 2),
                    ),
                  ),
                ),

                const SizedBox(height: 24),

                // ── Send Reset Link Button ──
                SizedBox(
                  width: double.infinity,
                  height: 56,
                  child: ElevatedButton(
                    onPressed: () {
                      if (isValidEmail(_emailController.text)) {
                        context.read<AuthBloc>().add(ForgotPasswordEvent(
                            _emailController.text));
                      } else {
                        AlertMessages(context).showWarningDialog(
                            AppLocalizations.of(context)!.email_error_msg);
                      }
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.primary,
                      foregroundColor: AppColors.white,
                      disabledBackgroundColor: AppColors.primary.withOpacity(0.7),
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(14)),
                    ),
                    child: Text(
                      l10n.sendResetLink,
                      style: TextStyle(
                          fontSize: 16.sp,
                          fontWeight: FontWeight.w600,
                          letterSpacing: 0.2),
                    ),
                  ),
                ),

                const SizedBox(height: 28),

                TextButton(
                  onPressed: () => context.router.pop(),
                  child: Text(
                    l10n.back_to_login,
                    style: TextStyle(
                      fontSize: 15.sp,
                      color: AppColors.primary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),

                const SizedBox(height: 24),
              ],
            ),
          ),
        ),
      ),
    );
  }

  bool isValidEmail(String email) {
    final emailRegex = RegExp(
      r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$',
    );

    return emailRegex.hasMatch(email);
  }
  void _listenToBloc(BuildContext context, AuthState state) {
    if (state is AuthLoadingState) {
      loading.show(context);
    }else if (state is AuthErrorState) {
      AlertMessages(context).showErrorMessage(state.error);
      loading.hide();
    } else if (state is EmailSentLoadedState) {
      loading.hide();
      AlertMessages(context).showAlertSuccess(AppLocalizations.of(context)!.forget_password_email_sent,onlyBack: true);
    } else if (state is AuthFailedWithException) {
      AlertMessages(context).showError(state.exception);
      loading.hide();
    } else {
      loading.hide();
    }
  }
}