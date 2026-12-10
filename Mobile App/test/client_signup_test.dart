import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/core/utils/responsive.dart';
import 'package:tameer_client/domain/entities/auth/signup_dto.dart';
import 'package:tameer_client/domain/entities/auth/sites_response.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';
import 'package:tameer_client/features/auth/sign_up/site_page.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

void main() {
  testWidgets('signup submits the selected site without a role', (
    tester,
  ) async {
    final auth = _SignupAuthBloc();
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = ResponsiveLayout.phoneDesignSize;
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);

    await tester.pumpWidget(
      MaterialApp(
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: ScreenUtilInit(
          designSize: ResponsiveLayout.phoneDesignSize,
          builder: (_, _) => BlocProvider<AuthBloc>.value(
            value: auth,
            child: const SitePage(
              signupDto: SignupDto(email: 'signup@example.test'),
            ),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(DropdownMenu<UserRoleEnum>), findsNothing);
    await tester.tap(find.text('Signup Site'));
    await tester.pump();
    await tester.tap(find.byType(RoundedButton));
    await tester.pump();

    expect(auth.registrations, hasLength(1));
    final payload = auth.registrations.single.dto.toJson();
    expect(payload['site_id'], 42);
    expect(payload['email'], 'signup@example.test');
    expect(payload.containsKey('role'), isFalse);
  });
}

class _SignupAuthBloc implements AuthBloc {
  final registrations = <RegisterEvent>[];

  @override
  AuthState get state =>
      const SitesLoadedState([RegisterSite(id: 42, name: 'Signup Site')]);

  @override
  Stream<AuthState> get stream => const Stream.empty();

  @override
  void add(AuthEvent event) {
    if (event is RegisterEvent) {
      registrations.add(event);
    }
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}
