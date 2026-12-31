import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/utils/enum_catalog.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/manager/assets_response.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/l10n/app_localizations.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class AsssetCard extends StatelessWidget {
  final Asset asset;

  const AsssetCard({super.key, required this.asset});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 10.0),
      child: CardView(
        onTap: () {
          //context.router.push(AssignTaskRoute(taskId: asset.id ?? 0));
        },
        elevation: 2,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    asset.name?.getName(context) ?? '',
                    style: TextStyle(
                      fontSize: 16.sp,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                _buildStatus(asset.status),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              [
                asset.categoryHierarchy?.category?.name?.getName(context),
                asset.categoryHierarchy?.subCategory?.name?.getName(context),
              ].where((name) => name != null && name.isNotEmpty).join(' - '),
              style: TextStyle(color: AppColors.textSecondary),
            ),
            const SizedBox(height: 8),
            Text(
              asset.site?.name?.getName(context) ?? '',
              style: TextStyle(color: AppColors.textSecondary),
            ),
            // Typed by a person on this version, so an asset may have none.
            if ((asset.lastMaintenanceDate ?? '').isNotEmpty) ...[
              const Divider(),
              Row(
                children: [
                  Text(
                    AppLocalizations.of(context)!.last_maintennace,
                    style: TextStyle(color: AppColors.textSecondary),
                  ),
                  const SizedBox(width: 10),
                  Text(
                    TimeDateHelper.cardDate(asset.lastMaintenanceDate, AppLocalizations.of(context)!.localeName),
                    style: TextStyle(color: AppColors.textSecondary),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }

  /// Green for a working asset, orange under maintenance, red out of service or critical.
  Widget _buildStatus(int? status) {
    final (background, text) = switch (AssetStatusEnum.fromIdOrNull(status)) {
      AssetStatusEnum.operational => (
        AppColors.successLight,
        AppColors.statusCompletedText,
      ),
      AssetStatusEnum.offline || AssetStatusEnum.critical => (
        AppColors.priorityEmergencyBg,
        AppColors.priorityEmergencyText,
      ),
      _ => (AppColors.priorityHighBg, AppColors.priorityHighText),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(8),
      ),
      child: EnumLabel(
        EnumGroup.assetStatus,
        status,
        style: TextStyle(color: text),
      ),
    );
  }
}
