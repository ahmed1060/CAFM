import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/theme/app_typography.dart';
import '../../l10n/app_localizations.dart';

/// Permission names the tabs need, as the backend checks them (PermissionEnum.php).
class _Permission {
  static const correctiveList = 'corrective_requests.view_list';
  static const assetsList = 'assets.view_list';
  static const assetsScan = 'assets.scan_qr';
  static const analytics = 'analytics.view';
  static const workOrders = 'work_orders.view';
  static const workOrdersAssign = 'work_orders.assign';
  static const dashboardHome = 'dashboard.home.view';
  static const ppmList = 'ppm.view_list';
  // Owner decision (Dec 22, "صلاحية لكل هوم"): one switch per home, as on the server.
  static const supervisorHomeSwitch = 'mobile.supervisor_home';
  static const managerHomeSwitch = 'mobile.site_manager_home';

  // What the supervisor and site manager home APIs check on the server (Dec 22).
  static const supervisorHome = [supervisorHomeSwitch, workOrdersAssign];
  static const supervisorAnalytics = [
    supervisorHomeSwitch,
    workOrdersAssign,
    analytics,
  ];
  static const managerHome = [
    managerHomeSwitch,
    dashboardHome,
    assetsList,
    ppmList,
  ];
  static const managerAnalytics = [
    managerHomeSwitch,
    analytics,
    workOrdersAssign,
  ];
}

/// One bottom-bar tab. [permissions] are the ones the tab's own data call needs on the server
/// (all of them); a tab without any (notifications, support, profile) is always shown for its
/// layout.
class _Tab {
  final PageRouteInfo<Object?> route;
  final IconData icon;
  final String Function(AppLocalizations l10n) label;
  final List<String> permissions;

  const _Tab(this.route, this.icon, this.label, [this.permissions = const []]);
}

@RoutePage()
class MainPage extends StatefulWidget {
  const MainPage({super.key});

  @override
  State<MainPage> createState() => _MainPageState();

  /// The tabs for [user]: the layout of their role, keeping only the tabs whose data their
  /// permissions allow. Owner decision (Dec 22): any role that may sign in to the app gets
  /// a working app, and nobody sees a tab the server would refuse.
  /// The route names of [user]'s tabs, for tests.
  @visibleForTesting
  static List<String> tabRouteNamesFor(User? user) => [
    for (final tab in _tabsFor(user)) tab.route.routeName,
  ];

  static List<_Tab> _tabsFor(User? user) {
    final layout = _layoutFor(user?.role);
    final allowed = [
      for (final tab in layout)
        if (tab.permissions.every(
          (permission) => user?.can(permission) ?? false,
        ))
          tab,
    ];
    // A bottom bar needs two tabs; notifications and profile are open to every signed-in user.
    return allowed.length >= 2 ? allowed : _fallback;
  }

  static List<_Tab> _layoutFor(UserRoleEnum? role) {
    switch (role) {
      case UserRoleEnum.clientUser:
        return const [
          _Tab(HomeRoute(), Icons.home_outlined, _home, [
            _Permission.correctiveList,
          ]),
          _Tab(RequestsRoute(), Icons.list_alt_outlined, _requests, [
            _Permission.correctiveList,
          ]),
          _Tab(
            NotificationsRoute(),
            Icons.notifications_outlined,
            _notifications,
          ),
          _Tab(ProfileRoute(), Icons.person_outline, _profile),
        ];
      case UserRoleEnum.technician:
        return const [
          _Tab(TechnicianHomeRoute(), Icons.home_outlined, _home, [
            _Permission.workOrders,
          ]),
          _Tab(ScanQRRoute(), Icons.qr_code, _scan, [_Permission.assetsScan]),
          _Tab(OrdersRoute(), Icons.list_alt_outlined, _orders, [
            _Permission.workOrders,
          ]),
          _Tab(TechnicianStatsRoute(), Icons.add_chart, _stats, [
            _Permission.workOrders,
          ]),
          _Tab(TechnicianProfileRoute(), Icons.person_outline, _profile),
        ];
      case UserRoleEnum.supervisor:
        // The supervisor home APIs go by permission on the server, not by role name.
        return const [
          _Tab(
            SupervisorHomeRoute(),
            Icons.home_outlined,
            _home,
            _Permission.supervisorHome,
          ),
          _Tab(
            TeamsRoute(),
            Icons.groups_2_outlined,
            _teams,
            _Permission.supervisorHome,
          ),
          _Tab(
            TasksRoute(),
            Icons.list_alt_outlined,
            _tasks,
            _Permission.supervisorHome,
          ),
          _Tab(
            SupervisroAnalyticsRoute(),
            Icons.analytics_outlined,
            _analytics,
            _Permission.supervisorAnalytics,
          ),
          _Tab(TechnicianProfileRoute(), Icons.person_outline, _profile),
        ];
      case UserRoleEnum.siteManager:
        // The site manager home APIs go by permission on the server, not by role name.
        return const [
          _Tab(
            ManagerHomeRoute(),
            Icons.home_outlined,
            _home,
            _Permission.managerHome,
          ),
          _Tab(
            ManagerAnalyticsRoute(),
            Icons.analytics_outlined,
            _analytics,
            _Permission.managerAnalytics,
          ),
          _Tab(AssetsRoute(), Icons.assessment_outlined, _assets, [
            _Permission.assetsList,
          ]),
          _Tab(ReportsRoute(), Icons.dashboard_outlined, _reports, [
            _Permission.analytics,
          ]),
          _Tab(TechnicianProfileRoute(), Icons.person_outline, _profile),
        ];
      case UserRoleEnum.superAdmin:
      case UserRoleEnum.admin:
      case null:
        // Company admin, super admin and any role the app doesn't know: screens that read
        // real data and are checked by permission, not by role name. (The old admin screens
        // showed fixed sample numbers and lists.)
        return const [
          _Tab(RequestsRoute(), Icons.list_alt_outlined, _requests, [
            _Permission.correctiveList,
          ]),
          _Tab(AssetsRoute(), Icons.assessment_outlined, _assets, [
            _Permission.assetsList,
          ]),
          _Tab(ReportsRoute(), Icons.dashboard_outlined, _reports, [
            _Permission.analytics,
          ]),
          _Tab(
            NotificationsRoute(),
            Icons.notifications_outlined,
            _notifications,
          ),
          _Tab(TechnicianProfileRoute(), Icons.person_outline, _profile),
        ];
    }
  }

  static const List<_Tab> _fallback = [
    _Tab(NotificationsRoute(), Icons.notifications_outlined, _notifications),
    _Tab(TechnicianProfileRoute(), Icons.person_outline, _profile),
  ];

  static String _home(AppLocalizations l) => l.nav_home;
  static String _requests(AppLocalizations l) => l.nav_requests;
  static String _notifications(AppLocalizations l) => l.nav_notifications;
  static String _profile(AppLocalizations l) => l.nav_profile;
  static String _scan(AppLocalizations l) => l.nav_scan;
  static String _orders(AppLocalizations l) => l.nav_orders;
  static String _stats(AppLocalizations l) => l.nav_stats;
  static String _teams(AppLocalizations l) => l.nav_teams;
  static String _tasks(AppLocalizations l) => l.nav_tasks;
  static String _analytics(AppLocalizations l) => l.nav_analytics;
  static String _assets(AppLocalizations l) => l.nav_assets;
  static String _reports(AppLocalizations l) => l.nav_reports;
}

class _MainPageState extends State<MainPage> with WidgetsBindingObserver {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _refreshRights();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _refreshRights();
  }

  /// The tabs follow the permissions, so they are asked for each time the app is opened.
  Future<void> _refreshRights() async {
    if (await context.read<AuthBloc>().refreshRights() && mounted) {
      setState(() {});
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = context.read<AuthBloc>().user;
    final tabs = MainPage._tabsFor(user);
    final l10n = AppLocalizations.of(context)!;
    return AutoTabsScaffold(
      backgroundColor: AppColors.backgroundHome,
      routes: [for (final tab in tabs) tab.route],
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
          items: [
            for (final tab in tabs)
              BottomNavigationBarItem(
                icon: Icon(tab.icon),
                label: tab.label(l10n),
              ),
          ],
        );
      },
    );
  }
}
