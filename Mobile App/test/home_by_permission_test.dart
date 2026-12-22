import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/features/main/main_page.dart';

// Owner decision (Dec 22): the supervisor and site manager home APIs go by permission on the
// server, so the app shows those tabs by the same permissions.
void main() {
  User user(String role, List<String> permissions) =>
      User.fromJson({'id': 1, 'role': role, 'permissions': permissions});

  test(
    'a supervisor with the right to assign work keeps the home, team and tasks tabs',
    () {
      final tabs = MainPage.tabRouteNamesFor(
        user('supervisor', [
          'mobile.supervisor_home',
          'work_orders.assign',
          'analytics.view',
        ]),
      );

      expect(
        tabs,
        containsAll([
          SupervisorHomeRoute.name,
          TeamsRoute.name,
          TasksRoute.name,
          SupervisroAnalyticsRoute.name,
        ]),
      );
    },
  );

  test('without it those tabs are hidden, not shown broken', () {
    final tabs = MainPage.tabRouteNamesFor(
      user('supervisor', ['analytics.view']),
    );

    expect(tabs, isNot(contains(SupervisorHomeRoute.name)));
    expect(tabs, isNot(contains(SupervisroAnalyticsRoute.name)));
  });

  test(
    'the site manager home needs the dashboard, assets and PPM permissions',
    () {
      final full = MainPage.tabRouteNamesFor(
        user('site_manager', [
          'mobile.site_manager_home',
          'dashboard.home.view',
          'assets.view_list',
          'ppm.view_list',
          'analytics.view',
          'work_orders.assign',
        ]),
      );
      expect(
        full,
        containsAll([ManagerHomeRoute.name, ManagerAnalyticsRoute.name]),
      );

      final noPpm = MainPage.tabRouteNamesFor(
        user('site_manager', [
          'mobile.site_manager_home',
          'dashboard.home.view',
          'assets.view_list',
          'analytics.view',
        ]),
      );
      expect(noPpm, isNot(contains(ManagerHomeRoute.name)));
      expect(noPpm, isNot(contains(ManagerAnalyticsRoute.name)));
    },
  );

  test(
    'each home has its own switch, so the other role\'s home stays hidden',
    () {
      // Same data permissions, but only the supervisor home switch.
      final tabs = MainPage.tabRouteNamesFor(
        user('supervisor', [
          'mobile.supervisor_home',
          'work_orders.assign',
          'analytics.view',
          'dashboard.home.view',
          'assets.view_list',
          'ppm.view_list',
        ]),
      );
      expect(tabs, contains(SupervisorHomeRoute.name));

      final noSwitch = MainPage.tabRouteNamesFor(
        user('supervisor', ['work_orders.assign', 'analytics.view']),
      );
      expect(noSwitch, isNot(contains(SupervisorHomeRoute.name)));
      expect(noSwitch, isNot(contains(SupervisroAnalyticsRoute.name)));
    },
  );
}
