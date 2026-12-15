import 'package:auto_route/auto_route.dart';
import 'package:flutter/foundation.dart' hide Category;
import 'package:injectable/injectable.dart';
import 'package:tameer_client/features/Roles/technician/home/technician_home_page.dart';
import 'package:tameer_client/features/profile/profile_page.dart';

import '../../domain/entities/auth/login_response.dart';
import '../../domain/entities/auth/signup_dto.dart';
import '../../domain/entities/orders/scan_qrcode_response.dart';
import '../../features/Roles/admin/analytics/admin_analytics_page.dart';
import '../../features/Roles/admin/home/admin_home_page.dart';
import '../../features/Roles/admin/settings/settings_page.dart';
import '../../features/Roles/admin/site_management/site_management_page.dart';
import '../../features/Roles/admin/user_management/user_management_page.dart';
import '../../features/Roles/client/home/home_page.dart';
import '../../features/Roles/manager/analytics/manager_analytics_page.dart';
import '../../features/Roles/manager/assets/assets_page.dart';
import '../../features/Roles/manager/assign_task/assign_task_page.dart';
import '../../features/Roles/manager/home/manager_home_page.dart';
import '../../features/Roles/manager/ppm_plans/ppm_plans_page.dart';
import '../../features/Roles/manager/reports/reports_page.dart';
import '../../features/Roles/supervisor/analytics/supervisro_analytics_page.dart';
import '../../features/Roles/supervisor/home/supervisor_home_page.dart';
import '../../features/Roles/supervisor/tasks/tasks_page.dart';
import '../../features/Roles/supervisor/teams/teams_page.dart';
import '../../features/Roles/technician/incidents/create_incident_page.dart';
import '../../features/Roles/technician/orders/details/order_details_page.dart';
import '../../features/Roles/technician/orders/orders_page.dart';
import '../../features/Roles/technician/scan/scan_qr_page.dart';
import '../../features/Roles/technician/scan/scan_result_page.dart';
import '../../features/Roles/technician/scan/scan_splash_page.dart';
import '../../features/Roles/technician/stats/technician_stats_page.dart';
import '../../features/app/terms_condition_page.dart';
import '../../features/auth/forget_password/forgot_password_page.dart';
import '../../features/auth/login/login_page.dart';
import '../../features/auth/change_password/change_password_page.dart';
import '../../features/auth/request_approval/approval_page.dart';
import '../../features/auth/security_settings/security_settings_page.dart';
import '../../features/auth/sign_up/signup_page.dart';
import '../../features/auth/sign_up/site_page.dart';
import '../../features/dashboard/dashboard_page.dart';
import '../../features/main/main_page.dart';
import '../../features/notifications/notifications_page.dart';
import '../../features/onboarding/client/onboarding_screen.dart';
import '../../features/onboarding/staff/onboarding_screen.dart' show OnboardingStaffPage;
import '../../features/profile/technician_profile_page.dart';
import '../../features/requests/add/add_request_page.dart';
import '../../features/requests/category_page.dart';
import '../../features/requests/details/request_details_page.dart';
import '../../features/requests/requests_page.dart';
import '../../features/splash/pages/splash_page.dart';
import '../../features/support/support_page.dart';

part 'app_router.gr.dart';

@AutoRouterConfig(replaceInRouteName: 'Screen|Page,Route')
// One router for the app, so a notification tap can navigate (P1-21, MOB-09).
@lazySingleton
class AppRouter extends RootStackRouter {
  @override
  RouteType get defaultRouteType => const RouteType.adaptive();

  @override
  List<AutoRoute> get routes => [
    AutoRoute(page: SplashRoute.page, path: '/', initial: true),
    AutoRoute(page: LoginRoute.page, path: '/login'),
    AutoRoute(page: ChangePasswordRoute.page, path: '/change_password'),
    AutoRoute(page: ForgotPasswordRoute.page, path: '/forgot_password'),
    AutoRoute(page: TermsAndConditionsRoute.page, path: '/terms_conditions'),
    AutoRoute(page: SecuritySettingsRoute.page, path: '/security_settings'),
    AutoRoute(page: ScanResultRoute.page, path: '/scan_results'),
    AutoRoute(page: SignupRoute.page, path: '/signup'),
    AutoRoute(page: SiteRoute.page, path: '/site'),
    AutoRoute(page: ApprovalRoute.page, path: '/approval'),
    AutoRoute(
      page: MainRoute.page,
      path: '/main',
      children: [
        // Client
        AutoRoute(path: 'home', page: HomeRoute.page),
        AutoRoute(path: 'requests', page: RequestsRoute.page),
        AutoRoute(path: 'notifications', page: NotificationsRoute.page),
        AutoRoute(path: 'support', page: SupportRoute.page),
        AutoRoute(path: 'profile', page: ProfileRoute.page),

        // Technician
        AutoRoute(path: 'technician_home', page: TechnicianHomeRoute.page),
        AutoRoute(path: 'technician_scan_qr', page: ScanQRRoute.page),
        AutoRoute(path: 'technician_orders', page: OrdersRoute.page),
        AutoRoute(path: 'technician_stats', page: TechnicianStatsRoute.page),
        AutoRoute(
          path: 'technician_profile',
          page: TechnicianProfileRoute.page,
        ),

        // manager
        AutoRoute(path: 'manager_home', page: ManagerHomeRoute.page),
        AutoRoute(path: 'manager_analytics', page: ManagerAnalyticsRoute.page),
        AutoRoute(path: 'manager_assets', page: AssetsRoute.page),

        // supervisor
        AutoRoute(path: 'supervisor_home', page: SupervisorHomeRoute.page),
        AutoRoute(path: 'supervisor_analytics', page: SupervisroAnalyticsRoute.page),
        AutoRoute(path: 'supervisor_reports', page: ReportsRoute.page),
        AutoRoute(path: 'supervisor_teams', page: TeamsRoute.page),
        AutoRoute(path: 'supervisor_tasks', page: TasksRoute.page),

        // admin
        AutoRoute(path: 'admin_home', page: AdminHomeRoute.page),
        AutoRoute(path: 'admin_site', page: SiteManagementRoute.page),
        AutoRoute(path: 'admin_analytics', page: AdminAnalyticsRoute.page),
        AutoRoute(path: 'admin_settings', page: SettingsRoute.page),
      ],
    ),
    AutoRoute(path: '/scan_splash', page: ScanSplashRoute.page),
    AutoRoute(path: '/dashboard', page: DashboardRoute.page),
    AutoRoute(path: '/assign_task', page: AssignTaskRoute.page),
    AutoRoute(path: '/admin_users', page: UserManagementRoute.page),
    AutoRoute(path: '/ppm_plans', page: PpmPlansRoute.page),

    AutoRoute(path: '/requests', page: RequestsRoute.page),
    AutoRoute(path: '/category', page: CategoryRoute.page),
    AutoRoute(path: '/notifications', page: NotificationsRoute.page),
    AutoRoute(path: '/support', page: SupportRoute.page),
    AutoRoute(path: '/addRequest', page: AddRequestRoute.page),
    AutoRoute(path: '/requestDetails', page: RequestDetailsRoute.page),

    // Technician
    AutoRoute(path: '/create_incident', page: CreateIncidentRoute.page),
    AutoRoute(path: '/order_details', page: OrderDetailsRoute.page),
    AutoRoute(path: '/onboarding', page: OnboardingRoute.page),
    AutoRoute(path: '/onboarding_staff', page: OnboardingStaffRoute.page),
  ];
}
