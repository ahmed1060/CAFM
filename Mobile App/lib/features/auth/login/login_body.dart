import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/utils/email.dart';
import 'package:tameer_client/features/auth/login/password_widget.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';

import '../../../core/di/injection_container.dart';
import '../../../core/routes/app_router.dart';
import '../../../core/utils/post_login_navigation.dart';
import '../../../domain/gateways/local/local_gateway.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../core/utils/response_extension.dart';
import '../../../l10n/app_localizations.dart';
import '../../general_components/alert_messages.dart';
import '../../general_components/overlay_loading.dart';
import '../bloc/auth_bloc.dart';
import 'login_code_form.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

class LoginBody extends StatefulWidget {
  const LoginBody({super.key});

  @override
  State<LoginBody> createState() => _LoginBodyState();
}

class _LoginBodyState extends State<LoginBody> {
  final loading = LoadingOverlay();
  //final usernameController = TextEditingController(text: "superadmin@tameer.com"); // admin
  //final usernameController = TextEditingController(text: "supervisor@tameer.com");
 // final usernameController = TextEditingController(text: "manager@tameer.com");
 // final usernameController = TextEditingController(text: "jooyehia611@gmail.com"); // technician
  //final usernameController = TextEditingController(text: "client@tameer.com");
//  final passwordController = TextEditingController(text: "password");

  final usernameController = TextEditingController();
  final passwordController = TextEditingController();
  bool _rememberMe = false;

  final _formKey = GlobalKey<FormState>();

  @override
  void dispose() {
    // Another page's loading can start it again while this one closes; nobody else removes it.
    loading.hide();
    usernameController.dispose();
    passwordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return BlocConsumer<AuthBloc, AuthState>(
      listener: _listenToBloc,
      builder: (context, state) {
        if (state is LoginCodeRequired) {
          return LoginCodeForm(status: state.status);
        }
        return _buildCredentials(context);
      },
    );
  }

  Widget _buildCredentials(BuildContext context) {
    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Email Label
          Text(
            AppLocalizations.of(context)!.email,
            style: Theme.of(context).textTheme.titleLarge?.copyWith(
              fontWeight: FontWeight.w600,
              color: AppColors.textSecondary,
              fontSize: 15.sp,
            ),
          ),
          const SizedBox(height: 8),

          // Email Input
          TextFormField(
            controller: usernameController,
            keyboardType: TextInputType.emailAddress,
            validator: _validateEmail,
            textInputAction: TextInputAction.next,
            onFieldSubmitted: (_) => FocusScope.of(context).nextFocus(),
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context)!.enter_your_email,
              hintStyle: TextStyle(
                color: AppColors.textTertiary,
                fontSize: 15.sp,
              ),
              filled: true,
              fillColor: AppColors.gray50,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(color: AppColors.border),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(color: AppColors.border),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(8),
                borderSide: const BorderSide(
                  color: AppColors.primary,
                  width: 2,
                ),
              ),
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 16,
                vertical: 14,
              ),
            ),
          ),
          const SizedBox(height: 20),

          // Password Label
          Text(
            AppLocalizations.of(context)!.password,
            style: Theme.of(context).textTheme.titleLarge?.copyWith(
                fontWeight: FontWeight.w600,
                color: AppColors.textSecondary,
              fontSize: 15.sp,
            ),
          ),
          const SizedBox(height: 8),

          // Password Input
          PasswordWidget(controller: passwordController, checkLength: false),
          const SizedBox(height: 4),
          // Remember me: 30 days instead of 7 (P1-14)
          CheckboxListTile(
            key: const Key('remember_me'),
            value: _rememberMe,
            onChanged: (value) => setState(() => _rememberMe = value ?? false),
            title: Text(AppLocalizations.of(context)!.rememberMe),
            controlAffinity: ListTileControlAffinity.leading,
            contentPadding: EdgeInsets.zero,
            dense: true,
          ),
          const SizedBox(height: 4),
          // Forgot Password Link
          Align(
            alignment: Alignment.centerLeft,
            child: TextButton(
              onPressed: () {
                // Handle forgot password
                context.router.push(const ForgotPasswordRoute());
              },
              style: TextButton.styleFrom(
                padding: EdgeInsets.zero,
                minimumSize: const Size(0, 0),
                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
              ),
              child: Text(
                AppLocalizations.of(context)!.forget_password,
                style: Theme.of(context).textTheme.titleLarge?.copyWith(
                  fontWeight: FontWeight.w600,
                  color: AppColors.primary,
                  fontSize: 15.sp,
                ),
              ),
            ),
          ),
          const SizedBox(height: 24),
          // Sign In Button
          RoundedButton(
            width: double.infinity,
            text: AppLocalizations.of(context)!.login,
            press: () {
              // Handle sign in
              if (_formKey.currentState!.validate()) {
                // Process sign in
                _login(usernameController.text, passwordController.text);
              }
            },
          ),
          const SizedBox(height: 20),
        ],
      ),
    );
  }

  void _login(String username, String password) {
    //context.router.replaceAll([const MainRoute()]);

    context.read<AuthBloc>().add(
      LoginUserEvent(username, password, remember: _rememberMe),
    );
  }
  // Email validation
  String? _validateEmail(String? value) {
    if (value == null || value.isEmpty) {
      return AppLocalizations.of(context)!.enter_your_email;
    }
    if (!isValidEmail(value)) {
      return AppLocalizations.of(context)!.email_error_msg;
    }
    return null;
  }



  void _listenToBloc(BuildContext context, AuthState state) {
    if (state is AuthLoadingState) {
      loading.show(context);
    } else if (state is AuthErrorState) {
      AlertMessages(context).showErrorMessage(state.error);
      loading.hide();
    } else if (state is AuthFailedWithException) {
      final exception = state.exception;
      // Wrong email or password comes back as a 422 on the email field: keep the app's own,
      // translated text for it. Any other refusal (account not active, site inactive or not
      // set) shows the server's message, as the backend sends it today (P1-20, API-05, MOB-19).
      if (exception is MobileAccessDeniedException) {
        // Not signed in yet, so just say why; there is no session to end.
        AlertMessages(context).showErrorMessage(
          exception.message ?? AppLocalizations.of(context)!.forbidden_exception,
        );
      } else if (exception is UnauthorizedException ||
          (exception is ValidationException &&
              exception.errors.containsKey('email'))) {
        AlertMessages(
          context,
        ).showErrorMessage(AppLocalizations.of(context)!.auth_enter_failure);
      } else {
        AlertMessages(context).showError(state.exception);
      }
      loading.hide();
    } else if (state is LoginCodeRequired) {
      passwordController.clear();
      loading.hide();
    } else if (state is LoginSuccessState) {
      loading.hide();
      context.router.replaceAll(
        postLoginRoutes(state.user, getIt<LocalGateway>()),
      );
    } else if (state is LoginInActiveState) {
      loading.hide();
      context.router.replaceAll([ApprovalRoute(user: state.user)]);
    } else {
      loading.hide();
    }
  }
}
