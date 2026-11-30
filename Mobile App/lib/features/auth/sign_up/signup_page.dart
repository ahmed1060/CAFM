import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/signup_dto.dart';
import 'package:tameer_client/features/auth/sign_up/components/roles_widget.dart';
import 'package:tameer_client/features/general_components/alert_messages.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';
import 'package:tameer_client/l10n/app_localizations.dart';
import 'package:tameer_client/l10n/app_localizations_ar.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../login/password_widget.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class SignupPage extends StatefulWidget {
  const SignupPage({super.key});

  @override
  State<SignupPage> createState() => _SignupPageState();
}

class _SignupPageState extends State<SignupPage> {
  final _formKey = GlobalKey<FormState>();
  final _fullNameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  @override
  void dispose() {
    _fullNameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppColors.primary,
        foregroundColor: AppColors.white,
        surfaceTintColor: Colors.transparent,
        actionsIconTheme: const IconThemeData(color: AppColors.white),
        iconTheme: const IconThemeData(
          color: AppColors.white, // Change your color here
        ),
        title: Text(
          AppLocalizations.of(context)!.create_account,
          style: Theme.of(context).textTheme.titleSmall?.copyWith(
            color: AppColors.white,
            fontWeight: FontWeight.bold,
            fontSize: 18.sp,
          ),
        ),
        centerTitle: false,
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24.0),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const SizedBox(height: 8),

                // Title
                Text(
                  AppLocalizations.of(context)!.file_account_info,
                  style: TextStyle(
                    fontSize: 17.sp,
                    color: AppColors.textSecondary,
                  ),
                ),
                const SizedBox(height: 32),

                // Full Name Label
                Text(
                  AppLocalizations.of(context)!.full_name,
                  style: TextStyle(
                    fontSize: 15.sp,
                    fontWeight: FontWeight.w500,
                    color: AppColors.textLabel,
                  ),
                ),
                const SizedBox(height: 8),

                // Full Name Input
                TextFormField(
                  controller: _fullNameController,
                  validator: _validateFullName,
                  decoration: InputDecoration(
                    hintText: AppLocalizations.of(context)!.enter_full_name,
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

                // Email Label
                Text(
                  AppLocalizations.of(context)!.email,
                  style: TextStyle(
                    fontSize: 15.sp,
                    fontWeight: FontWeight.w500,
                    color: AppColors.textLabel,
                  ),
                ),
                const SizedBox(height: 8),

                // Email Input
                TextFormField(
                  controller: _emailController,
                  keyboardType: TextInputType.emailAddress,
                  validator: _validateEmail,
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

                // Phone Number Label
                Text(
                  AppLocalizations.of(context)!.phone_number,
                  style: TextStyle(
                    fontSize: 15.sp,
                    fontWeight: FontWeight.w500,
                    color: AppColors.textLabel,
                  ),
                ),
                const SizedBox(height: 8),

                // Phone Number Input
                TextFormField(
                  controller: _phoneController,
                  keyboardType: TextInputType.phone,
                 // validator: _validateEgyptPhone,
                  decoration: InputDecoration(
                    hintText: '+20 XXX XXX XXXX',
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
                  style: TextStyle(
                    fontSize: 15.sp,
                    fontWeight: FontWeight.w500,
                    color: AppColors.textLabel,
                  ),
                ),
                const SizedBox(height: 8),

                // Password Input
                PasswordWidget(controller: _passwordController,hint: AppLocalizations.of(context)!.create_password,),

                const SizedBox(height: 20),

                // Password Label
                Text(
                  AppLocalizations.of(context)!.confirm_password,
                  style: TextStyle(
                    fontSize: 15.sp,
                    fontWeight: FontWeight.w500,
                    color: AppColors.textLabel,
                  ),
                ),
                const SizedBox(height: 8),

                // Password Input
                PasswordWidget(controller: _confirmPasswordController,hint: AppLocalizations.of(context)!.confirm_password,),

                const SizedBox(height: 20),

                // Continue Button
                RoundedButton(
                  text: AppLocalizations.of(context)!.continue_lbl,
                  press: () {
                    if (_formKey.currentState!.validate()) {
                      if (_passwordController.text !=
                          _confirmPasswordController.text) {
                        AlertMessages(context).showWarningDialog(
                          AppLocalizations.of(
                            context,
                          )!.password_confirm_not_matched,
                        );
                        return;
                      }
                      // Handle sign up
                      final nameSplitted = splitName(_fullNameController.text);
                      SignupDto dto = SignupDto(
                        firstName: nameSplitted['firstName'],
                        lastName: nameSplitted['lastName'],
                        email: _emailController.text,
                        phone: _phoneController.text,
                        password: _passwordController.text,
                        passwordConfirmation: _confirmPasswordController.text,
                      );
                      context.router.push(SiteRoute(signupDto: dto));
                    }
                  },
                ),
                const SizedBox(height: 40),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // Email validation
  String? _validateEmail(String? value) {
    if (value == null || value.isEmpty) {
      return AppLocalizations.of(context)!.enter_your_email;
    }
    // Simple email regex
    final emailRegex = RegExp(r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$');
    if (!emailRegex.hasMatch(value)) {
      return AppLocalizations.of(context)!.email_error_msg;
    }
    return null;
  }


  String? _validateEgyptPhone(String? value) {
    if (value == null || value.isEmpty) {
      return AppLocalizations.of(context)!.phone_is_required;
    }

    final regex = RegExp(r'^01[0125][0-9]{8}$');

    if (!regex.hasMatch(value)) {
      return AppLocalizations.of(context)!.phone_is_invalid;
    }

    return null;
  }

  String? _validateFullName(String? value) {
    if (value == null || value.trim().isEmpty) {
      return AppLocalizations.of(context)!.full_name_required;
    }

    final name = value.trim();

    // At least 2 words
    if (!name.contains(' ')) {
      return AppLocalizations.of(context)!.full_name_invalid;
    }

    // Only Arabic or English letters + spaces
    final regex = RegExp(r'^[a-zA-Z\u0600-\u06FF\s]+$');

    if (!regex.hasMatch(name)) {
      return AppLocalizations.of(context)!.full_name_required;
    }

    if (name.length < 3) {
      return AppLocalizations.of(context)!.full_name_too_short;
    }

    return null;
  }

  Map<String, String> splitName(String fullName) {
    final parts = fullName.trim().split(RegExp(r'\s+'));

    String firstName = '';
    String lastName = '';

    if (parts.isNotEmpty) {
      firstName = parts.first;
      lastName = parts.length > 1 ? parts.sublist(1).join(' ') : '';
    }

    return {'firstName': firstName, 'lastName': lastName};
  }
}
