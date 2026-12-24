import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import '../../../core/di/injection_container.dart';
import '../../../l10n/app_localizations.dart';
import '../../general_components/alert_messages.dart';
import '../../general_components/overlay_loading.dart';
import '../bloc/auth_bloc.dart';

@RoutePage()
class ChangePasswordPage extends StatefulWidget {
  const ChangePasswordPage({super.key});

  @override
  State<ChangePasswordPage> createState() => _ChangePasswordPageState();
}

class _ChangePasswordPageState extends State<ChangePasswordPage> {
  final authBloc = getIt<AuthBloc>();
  final loading = LoadingOverlay();
  final _formKey = GlobalKey<FormState>();

  final currentPasswordController = TextEditingController();
  final newPasswordController = TextEditingController();
  final confirmPasswordController = TextEditingController();

  @override
  void dispose() {
    loading.hide();
    currentPasswordController.dispose();
    newPasswordController.dispose();
    confirmPasswordController.dispose();
    super.dispose();
  }

  bool obscure1 = true;
  bool obscure2 = true;
  bool obscure3 = true;

  void changePassword() {
    if (_formKey.currentState!.validate()) {
      // Call API here
      authBloc.add(ChangePasswordEvent(
        currentPasswordController.text,
        newPasswordController.text,
        confirmPasswordController.text,
      ));
    }
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => authBloc,
      child: BlocListener<AuthBloc, AuthState>(
        bloc: authBloc,
        listener: _listenToBloc,
        child: Scaffold(
          appBar: AppBar(
            title: Text(AppLocalizations.of(context)!.changePassword),
          ),
          body: Padding(
            padding: const EdgeInsets.all(20),
            child: Form(
              key: _formKey,
              child: Column(
                children: [

                  /// Current Password
                  TextFormField(
                    controller: currentPasswordController,
                    obscureText: obscure1,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context)!.current_password,
                      border: OutlineInputBorder(),
                      suffixIcon: IconButton(
                        icon: Icon(
                            obscure1 ? Icons.visibility : Icons.visibility_off),
                        onPressed: () {
                          setState(() {
                            obscure1 = !obscure1;
                          });
                        },
                      ),
                    ),
                    validator: (value) {
                      if (value!.isEmpty) {
                        return AppLocalizations.of(context)!
                            .enter_current_password;
                      }
                      return null;
                    },
                  ),

                  const SizedBox(height: 20),

                  /// New Password
                  TextFormField(
                    controller: newPasswordController,
                    obscureText: obscure2,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context)!.new_password,
                      border: OutlineInputBorder(),
                      suffixIcon: IconButton(
                        icon: Icon(
                            obscure2 ? Icons.visibility : Icons.visibility_off),
                        onPressed: () {
                          setState(() {
                            obscure2 = !obscure2;
                          });
                        },
                      ),
                    ),
                    validator: (value) {
                      if (value!.length < 8) {
                        return AppLocalizations.of(context)!
                            .password_min_length;
                      }
                      return null;
                    },
                  ),

                  const SizedBox(height: 20),

                  /// Confirm Password
                  TextFormField(
                    controller: confirmPasswordController,
                    obscureText: obscure3,
                    decoration: InputDecoration(
                      labelText: AppLocalizations.of(context)!.confirm_password,
                      border: OutlineInputBorder(),
                      suffixIcon: IconButton(
                        icon: Icon(
                            obscure3 ? Icons.visibility : Icons.visibility_off),
                        onPressed: () {
                          setState(() {
                            obscure3 = !obscure3;
                          });
                        },
                      ),
                    ),
                    validator: (value) {
                      if (value != newPasswordController.text) {
                        return AppLocalizations.of(context)!.password_not_match;
                      }
                      return null;
                    },
                  ),

                  const SizedBox(height: 30),

                  /// Button
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton(
                      onPressed: changePassword,
                      child: Text(
                        AppLocalizations.of(context)!.changePassword,
                      ),
                    ),
                  )
                ],
              ),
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
    } else if (state is PasswordChangedState) {
      loading.hide();
      AlertMessages(context).showAlertSuccess(
          AppLocalizations.of(context)!.password_changed_success,
          onlyBack: true);
    } else {
      loading.hide();
    }
  }
}
