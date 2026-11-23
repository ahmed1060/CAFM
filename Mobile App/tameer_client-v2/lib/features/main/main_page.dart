import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import '../../l10n/app_localizations.dart';
@RoutePage()
class MainPage extends StatelessWidget {
  const MainPage({super.key});

  @override
  Widget build(BuildContext context) {
    final userRole = context.read<AuthBloc>().user?.role;
    return AutoTabsScaffold(
      backgroundColor: AppColors.backgroundHome,
      routes: _getUsersScreen(context,userRole),
      // ✅ Gradient background bottom bar for better look
      //bottomNavigationBuilder: _buildBottomNav(context),
      bottomNavigationBuilder: (_, tabsRouter) {
        return BottomNavigationBar(
          currentIndex: tabsRouter.activeIndex,
          onTap: (index) {
            tabsRouter.setActiveIndex(index);
          },
          selectedItemColor: Theme.of(context).colorScheme.primary,
          unselectedItemColor: Theme.of(context).colorScheme.onSurfaceVariant,
          showUnselectedLabels: true,
          backgroundColor: AppColors.white,
          unselectedLabelStyle: AppTypography.meta(
            color: Theme.of(context).colorScheme.onSurfaceVariant,
          ),
          selectedLabelStyle: AppTypography.meta(
            color: Theme.of(context).colorScheme.primary,
          ).copyWith(fontWeight: FontWeight.w500),
          type: BottomNavigationBarType.fixed,
          items: _getUsersTabs(context,userRole),
        );
      },
    );
  }

  List<PageRouteInfo<Object?>>? _getUsersScreen(BuildContext context, UserRoleEnum? userRole) {
    if (userRole == UserRoleEnum.clientUser) {
      return const [
        HomeRoute(),
        RequestsRoute(),
        NotificationsRoute(),
        SupportRoute(),
        ProfileRoute(),
      ];
    } else if (userRole == UserRoleEnum.technician) {
      return const [
        TechnicianHomeRoute(),
        ScanQRRoute(),
        OrdersRoute(),
        TechnicianStatsRoute(),
        TechnicianProfileRoute(),
      ];
    }else if (userRole == UserRoleEnum.supervisor) {
      return const [
        SupervisorHomeRoute(),
        TeamsRoute(),
        TasksRoute(),
        SupervisroAnalyticsRoute(),
        TechnicianProfileRoute(),
      ];
    }else if (userRole == UserRoleEnum.siteManager) {
      return const [
        ManagerHomeRoute(),
        ManagerAnalyticsRoute(),
        AssetsRoute(),
        ReportsRoute(),
        TechnicianProfileRoute(),
      ];
    }else if (userRole == UserRoleEnum.admin) {
      return const [
        AdminHomeRoute(),
        RequestsRoute(),
        SiteManagementRoute(),
        AdminAnalyticsRoute(),
        SettingsRoute(),
      ];
    } else {
      return const [NotificationsRoute(), SupportRoute(), ProfileRoute()];
    }
  }

  List<BottomNavigationBarItem> _getUsersTabs(BuildContext context, UserRoleEnum? userRole) {
    if (userRole == UserRoleEnum.clientUser) {
      return [
        BottomNavigationBarItem(
          icon: const Icon(Icons.home_outlined),
          label: AppLocalizations.of(context)!.nav_home,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.list_alt_outlined),
          label: AppLocalizations.of(context)!.nav_requests,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.notifications_outlined),
          label: AppLocalizations.of(context)!.nav_notifications,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.support_agent),
          label: AppLocalizations.of(context)!.nav_support,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.person_outline),
          label: AppLocalizations.of(context)!.nav_profile,
        ),
      ];
    } else if (userRole == UserRoleEnum.technician) {
      return [
        BottomNavigationBarItem(
          icon: const Icon(Icons.home_outlined),
          label: AppLocalizations.of(context)!.nav_home,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.qr_code),
          label: AppLocalizations.of(context)!.nav_scan,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.list_alt_outlined),
          label: AppLocalizations.of(context)!.nav_orders,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.add_chart),
          label: AppLocalizations.of(context)!.nav_stats,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.person_outline),
          label: AppLocalizations.of(context)!.nav_profile,
        ),
      ];
    }  else if (userRole == UserRoleEnum.supervisor) {
      return [
        BottomNavigationBarItem(
          icon: const Icon(Icons.home_outlined),
          label: AppLocalizations.of(context)!.nav_home,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.groups_2_outlined),
          label: AppLocalizations.of(context)!.nav_teams,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.list_alt_outlined),
          label: AppLocalizations.of(context)!.nav_tasks,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.analytics_outlined),
          label: AppLocalizations.of(context)!.nav_analytics,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.person_outline),
          label: AppLocalizations.of(context)!.nav_profile,
        ),
      ];
    }  else if (userRole == UserRoleEnum.siteManager) {
      return [
        BottomNavigationBarItem(
          icon: const Icon(Icons.home_outlined),
          label: AppLocalizations.of(context)!.nav_home,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.analytics_outlined),
          label: AppLocalizations.of(context)!.nav_analytics,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.assessment_outlined),
          label: AppLocalizations.of(context)!.nav_assets,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.dashboard_outlined),
          label: AppLocalizations.of(context)!.nav_reports,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.person_outline),
          label: AppLocalizations.of(context)!.nav_profile,
        ),
      ];
    }  else if (userRole == UserRoleEnum.admin) {
      return [
        BottomNavigationBarItem(
          icon: const Icon(Icons.home_outlined),
          label: AppLocalizations.of(context)!.nav_home,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.list_alt_outlined),
          label: AppLocalizations.of(context)!.nav_requests,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.share_location_sharp),
          label: AppLocalizations.of(context)!.nav_sites,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.analytics_outlined),
          label: AppLocalizations.of(context)!.nav_analytics,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.person_outline),
          label: AppLocalizations.of(context)!.nav_profile,
        ),
      ];
    } else {
      return [
        BottomNavigationBarItem(
          icon: const Icon(Icons.notifications_outlined),
          label: AppLocalizations.of(context)!.nav_notifications,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.support_agent),
          label: AppLocalizations.of(context)!.nav_support,
        ),
        BottomNavigationBarItem(
          icon: const Icon(Icons.person_outline),
          label: AppLocalizations.of(context)!.nav_profile,
        ),
      ];
    }
  }
}
