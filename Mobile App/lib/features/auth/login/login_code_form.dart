import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../bloc/auth_bloc.dart';

class LoginCodeForm extends StatefulWidget {
  const LoginCodeForm({super.key, required this.status});

  final LoginCodeStatus status;

  @override
  State<LoginCodeForm> createState() => _LoginCodeFormState();
}

class _LoginCodeFormState extends State<LoginCodeForm> {
  final _form = GlobalKey<FormState>();
  final _code = TextEditingController();

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final bloc = context.read<AuthBloc>();
    final busy = widget.status == LoginCodeStatus.busy;
    final expired = widget.status == LoginCodeStatus.expired;
    final notice = switch (widget.status) {
      LoginCodeStatus.invalid => l10n.loginCodeInvalid,
      LoginCodeStatus.limited => l10n.loginCodeLimited,
      LoginCodeStatus.resent => l10n.loginCodeSent,
      LoginCodeStatus.expired => l10n.loginCodeExpired,
      LoginCodeStatus.failed => l10n.error_occurred,
      _ => null,
    };

    void verify() {
      if (!busy && !expired && _form.currentState!.validate()) {
        bloc.add(VerifyLoginCode(_code.text));
      }
    }

    return Form(
      key: _form,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            l10n.twoFactorAuth,
            style: Theme.of(context).textTheme.titleLarge,
          ),
          const SizedBox(height: 8),
          Text(l10n.loginCodeInstructions),
          const SizedBox(height: 16),
          TextFormField(
            controller: _code,
            enabled: !busy && !expired,
            autofillHints: const [AutofillHints.oneTimeCode],
            keyboardType: TextInputType.number,
            textInputAction: TextInputAction.done,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            maxLength: 6,
            decoration: InputDecoration(labelText: l10n.loginCodeLabel),
            validator: (value) =>
                value?.length == 6 ? null : l10n.loginCodeLength,
            onFieldSubmitted: (_) => verify(),
          ),
          if (notice != null) Text(notice),
          if (busy) const LinearProgressIndicator(),
          FilledButton(
            onPressed: busy || expired ? null : verify,
            child: Text(l10n.loginCodeVerify),
          ),
          TextButton(
            onPressed: busy || expired
                ? null
                : () => bloc.add(const ResendLoginCode()),
            child: Text(l10n.loginCodeResend),
          ),
          TextButton(
            onPressed: busy
                ? null
                : () => bloc.add(const CancelLoginChallenge()),
            child: Text(l10n.loginCodeBack),
          ),
        ],
      ),
    );
  }
}
