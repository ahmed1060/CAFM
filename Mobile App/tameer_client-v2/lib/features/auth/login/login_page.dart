import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_spacing.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import '../../../core/utils/app_images.dart';
import '../../../core/utils/responsive.dart';
import '../../../l10n/app_localizations.dart';

import 'login_body.dart';

@RoutePage()
class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.white,
     // backgroundColor: AppColors.scaffoldBackground,
      body: Center(
        child: ResponsiveLayout.constrainMaxWidthCentered(
          maxWidth: 440,
          child: SingleChildScrollView(
            padding: EdgeInsets.symmetric(
              horizontal: AppSpacing.pageHorizontal(context),
            ),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                const SizedBox(height: 60),
                Image.asset(AppImages.loginLogo),
                SizedBox(height: AppSpacing.sectionGap(context)),
                Text(
                  AppLocalizations.of(context)!.welcome_back,
                  textAlign: TextAlign.center,
                  style: AppTypography.h1(),
                ),
                SizedBox(height: AppSpacing.inlineGap(context)),

                Text(
                  AppLocalizations.of(context)!.login_slogo,
                  textAlign: TextAlign.center,
                  style:
                      AppTypography.body(color: AppColors.textSecondary),
                ),
                SizedBox(height: AppSpacing.sectionGap(context)),

                const LoginBody(),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(
                      AppLocalizations.of(context)!.donot_have_account,
                      style:
                          AppTypography.meta(color: AppColors.textSecondary),
                    ),
                    TextButton(
                      onPressed: () {
                        context.router.push(const SignupRoute());
                      },
                      style: TextButton.styleFrom(
                        padding: EdgeInsets.zero,
                        minimumSize: const Size(0, 0),
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      ),
                      child: Text(
                        AppLocalizations.of(context)!.sign_up,
                        style: AppTypography.bodyButton(
                          color: AppColors.primary,
                        ),
                      ),
                    ),
                  ],
                ),
                SizedBox(height: AppSpacing.sectionGap(context)),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
