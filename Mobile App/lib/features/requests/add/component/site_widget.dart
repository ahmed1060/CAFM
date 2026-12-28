import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/entities/requests/site_option.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// The request's site, for an admin (CC-34). A single site is already chosen.
class SiteWidget extends StatelessWidget {
  final List<SiteOption> sites;
  final int? selectedId;
  final ValueChanged<int> onSelect;

  const SiteWidget({
    super.key,
    required this.sites,
    required this.selectedId,
    required this.onSelect,
  });

  /// Only an admin picks the site; the server puts everyone else's request at their current one.
  static bool isFor(User? user) =>
      user?.role == UserRoleEnum.admin || user?.roleId == 'super_admin';

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          strings.site,
          style: TextStyle(
            fontSize: 15.sp,
            fontWeight: FontWeight.w600,
            color: AppColors.textLabel,
          ),
        ),
        const SizedBox(height: 8),
        LayoutBuilder(
          builder: (context, constraints) => DropdownMenu<int>(
            width: constraints.maxWidth,
            enabled: sites.length > 1,
            enableFilter: true,
            requestFocusOnTap: true,
            initialSelection: selectedId,
            hintText: strings.selectSite,
            dropdownMenuEntries: [
              for (final site in sites)
                DropdownMenuEntry(
                  value: site.id,
                  label: site.name?.getName(context) ?? '',
                ),
            ],
            onSelected: (id) {
              if (id != null && id != selectedId) onSelect(id);
            },
          ),
        ),
        const SizedBox(height: 16),
      ],
    );
  }
}
