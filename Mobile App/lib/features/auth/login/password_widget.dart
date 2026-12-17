import 'package:flutter/material.dart';

import '../../../l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class PasswordWidget extends StatefulWidget {
  final TextEditingController controller;
  final String? hint;

  /// Sign-in doesn't judge a password's length; the server does (P1-23, FRM-07).
  final bool checkLength;
  const PasswordWidget({
    super.key,
    required this.controller,
    this.hint,
    this.checkLength = true,
  });

  @override
  State<PasswordWidget> createState() => _PasswordWidgetState();
}

class _PasswordWidgetState extends State<PasswordWidget> {
  bool _obscurePassword = true;


  @override
  Widget build(BuildContext context) {
    return TextFormField(
      controller: widget.controller,
      obscureText: _obscurePassword,
      validator: _validatePassword,
      decoration: InputDecoration(
        hintText: widget.hint?? AppLocalizations.of(context)!.enter_your_password,
        hintStyle: TextStyle(
          color: AppColors.textTertiary,
          fontSize: 15.sp,
        ),
        suffixIcon: IconButton(
          icon: Icon(
            _obscurePassword ? Icons.visibility_off : Icons.visibility,
          ),
          onPressed: _togglePasswordVisibility,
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
    );
  }
  void _togglePasswordVisibility() {
    setState(() {
      _obscurePassword = !_obscurePassword;
    });
  }
  // Password validation
  String? _validatePassword(String? value) {
    if (value == null || value.isEmpty) {
      return AppLocalizations.of(context)!.enter_your_password;
    }
    // The backend's rule: at least 8 characters (P1-23, FRM-07).
    if (widget.checkLength && value.length < 8) {
      return AppLocalizations.of(context)!.password_error_msg;
      //return 'Password must be at least 6 characters';
    }
    return null;
  }
}
