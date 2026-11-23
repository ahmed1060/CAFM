import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../requests/components/status_widget.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

@RoutePage()
class ApprovalPage extends StatefulWidget {
  final User user;

  const ApprovalPage({super.key, required this.user});

  @override
  State<ApprovalPage> createState() => _ApprovalPageState();
}

class _ApprovalPageState extends State<ApprovalPage> {
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray100,
      bottomNavigationBar:    // 🔘 Back to Login Button
      Padding(
        padding: const EdgeInsets.all(20.0),
        child: OutlinedButton(
          style: OutlinedButton.styleFrom(
            padding: const EdgeInsets.symmetric(vertical: 16),
            side: const BorderSide(
              color: AppColors.primary,
              width: 2,
            ),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
          onPressed: () {
            context.router.replaceAll([LoginRoute()]);
          },
          child: Text(
            AppLocalizations.of(context)!.back_to_login,
            style: TextStyle(
              fontSize: 16.sp,
              color: AppColors.primary,
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
      ),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 20),
          child: SingleChildScrollView(
            child: Column(
              children: [
                const SizedBox(height: 40),

                // 🔶 Circle Icon
                Container(
                  width: 130,
                  height: 130,
                  decoration: const BoxDecoration(
                    color: AppColors.priorityMediumBg,
                    shape: BoxShape.circle,
                  ),
                  child: Center(
                    child: Container(
                      width: 70,
                      height: 70,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: AppColors.warning,
                          width: 4,
                        ),
                      ),
                      child: const Icon(
                        Icons.access_time,
                        color: AppColors.warning,
                        size: 36,
                      ),
                    ),
                  ),
                ),

                const SizedBox(height: 30),

                // 📝 Title
                Text(
                  AppLocalizations.of(context)!.pending_approval,
                  style: TextStyle(
                    fontSize: 22.sp,
                    fontWeight: FontWeight.bold,
                    color: AppColors.textPrimary,
                  ),
                ),

                const SizedBox(height: 12),

                Text(
                  AppLocalizations.of(context)!.account_under_review,
                  style: TextStyle(fontSize: 17.sp, color: AppColors.textSecondary),
                ),

                const SizedBox(height: 8),

                Text(
                  AppLocalizations.of(context)!.approval_message,
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 17.sp, color: AppColors.textSecondary),
                ),

                const SizedBox(height: 30),

                // 📦 Account Details Card
                Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    color: AppColors.white,
                    borderRadius: BorderRadius.circular(20),
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.textPrimary.withOpacity(0.05),
                        blurRadius: 10,
                        offset: const Offset(0, 4),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Center(
                        child: Text(
                          AppLocalizations.of(context)!.account_details,
                          style: TextStyle(
                            fontSize: 18.sp,
                            fontWeight: FontWeight.bold,
                            color: AppColors.textPrimary,
                          ),
                        ),
                      ),
                      const SizedBox(height: 20),

                      _buildRow(
                        AppLocalizations.of(context)!.site,
                        widget.user.currentSite?.name ?? "",
                      ),
                      const Divider(),

                      _buildRow(
                        AppLocalizations.of(context)!.requested_role,
                        widget.user.role?.getName(context) ?? "",
                      ),
                      const Divider(),

                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            AppLocalizations.of(context)!.status,
                            style: TextStyle(color: AppColors.textSecondary),
                          ),
                          Container(
                            padding: EdgeInsets.symmetric(
                              horizontal: 10.w,
                              vertical: 6.h,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.successLight,
                              borderRadius: BorderRadius.circular(20.r),
                            ),
                            child: Text(
                              AppLocalizations.of(context)!.pending,
                              style: TextStyle(
                                color: AppColors.error,
                                fontSize: 11.sp,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),



                const SizedBox(height: 30),
              ],
            ),
          ),
        ),
      ),
    );
  }

  static Widget _buildRow(String title, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(title, style: TextStyle(fontSize: 15.sp, color: AppColors.textSecondary)),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.end,
              softWrap: true,
              style: TextStyle(
                fontSize: 15.sp,
                fontWeight: FontWeight.w500,
                color: AppColors.textPrimary,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
