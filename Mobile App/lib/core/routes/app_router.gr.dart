// dart format width=80
// GENERATED CODE - DO NOT MODIFY BY HAND

// **************************************************************************
// AutoRouterGenerator
// **************************************************************************

// ignore_for_file: type=lint
// coverage:ignore-file

part of 'app_router.dart';

/// generated route for
/// [AddRequestPage]
class AddRequestRoute extends PageRouteInfo<AddRequestRouteArgs> {
  AddRequestRoute({
    Key? key,
    Category? category,
    List<PageRouteInfo>? children,
  }) : super(
         AddRequestRoute.name,
         args: AddRequestRouteArgs(key: key, category: category),
         initialChildren: children,
       );

  static const String name = 'AddRequestRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      final args = data.argsAs<AddRequestRouteArgs>(
        orElse: () => const AddRequestRouteArgs(),
      );
      return AddRequestPage(key: args.key, category: args.category);
    },
  );
}

class AddRequestRouteArgs {
  const AddRequestRouteArgs({this.key, this.category});

  final Key? key;

  final Category? category;

  @override
  String toString() {
    return 'AddRequestRouteArgs{key: $key, category: $category}';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    if (other is! AddRequestRouteArgs) return false;
    return key == other.key && category == other.category;
  }

  @override
  int get hashCode => key.hashCode ^ category.hashCode;
}

/// generated route for
/// [AdminAnalyticsPage]
class AdminAnalyticsRoute extends PageRouteInfo<void> {
  const AdminAnalyticsRoute({List<PageRouteInfo>? children})
    : super(AdminAnalyticsRoute.name, initialChildren: children);

  static const String name = 'AdminAnalyticsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const AdminAnalyticsPage();
    },
  );
}

/// generated route for
/// [AdminHomePage]
class AdminHomeRoute extends PageRouteInfo<void> {
  const AdminHomeRoute({List<PageRouteInfo>? children})
    : super(AdminHomeRoute.name, initialChildren: children);

  static const String name = 'AdminHomeRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const AdminHomePage();
    },
  );
}

/// generated route for
/// [ApprovalPage]
class ApprovalRoute extends PageRouteInfo<ApprovalRouteArgs> {
  ApprovalRoute({Key? key, required User user, List<PageRouteInfo>? children})
    : super(
        ApprovalRoute.name,
        args: ApprovalRouteArgs(key: key, user: user),
        initialChildren: children,
      );

  static const String name = 'ApprovalRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      final args = data.argsAs<ApprovalRouteArgs>();
      return ApprovalPage(key: args.key, user: args.user);
    },
  );
}

class ApprovalRouteArgs {
  const ApprovalRouteArgs({this.key, required this.user});

  final Key? key;

  final User user;

  @override
  String toString() {
    return 'ApprovalRouteArgs{key: $key, user: $user}';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    if (other is! ApprovalRouteArgs) return false;
    return key == other.key && user == other.user;
  }

  @override
  int get hashCode => key.hashCode ^ user.hashCode;
}

/// generated route for
/// [AssetsPage]
class AssetsRoute extends PageRouteInfo<void> {
  const AssetsRoute({List<PageRouteInfo>? children})
    : super(AssetsRoute.name, initialChildren: children);

  static const String name = 'AssetsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const AssetsPage();
    },
  );
}

/// generated route for
/// [AssignTaskPage]
class AssignTaskRoute extends PageRouteInfo<AssignTaskRouteArgs> {
  AssignTaskRoute({
    Key? key,
    required int taskId,
    List<PageRouteInfo>? children,
  }) : super(
         AssignTaskRoute.name,
         args: AssignTaskRouteArgs(key: key, taskId: taskId),
         initialChildren: children,
       );

  static const String name = 'AssignTaskRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      final args = data.argsAs<AssignTaskRouteArgs>();
      return AssignTaskPage(key: args.key, taskId: args.taskId);
    },
  );
}

class AssignTaskRouteArgs {
  const AssignTaskRouteArgs({this.key, required this.taskId});

  final Key? key;

  final int taskId;

  @override
  String toString() {
    return 'AssignTaskRouteArgs{key: $key, taskId: $taskId}';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    if (other is! AssignTaskRouteArgs) return false;
    return key == other.key && taskId == other.taskId;
  }

  @override
  int get hashCode => key.hashCode ^ taskId.hashCode;
}

/// generated route for
/// [CategoryPage]
class CategoryRoute extends PageRouteInfo<void> {
  const CategoryRoute({List<PageRouteInfo>? children})
    : super(CategoryRoute.name, initialChildren: children);

  static const String name = 'CategoryRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const CategoryPage();
    },
  );
}

/// generated route for
/// [ChangePasswordPage]
class ChangePasswordRoute extends PageRouteInfo<void> {
  const ChangePasswordRoute({List<PageRouteInfo>? children})
    : super(ChangePasswordRoute.name, initialChildren: children);

  static const String name = 'ChangePasswordRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const ChangePasswordPage();
    },
  );
}

/// generated route for
/// [CreateIncidentPage]
class CreateIncidentRoute extends PageRouteInfo<void> {
  const CreateIncidentRoute({List<PageRouteInfo>? children})
    : super(CreateIncidentRoute.name, initialChildren: children);

  static const String name = 'CreateIncidentRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const CreateIncidentPage();
    },
  );
}

/// generated route for
/// [DashboardPage]
class DashboardRoute extends PageRouteInfo<void> {
  const DashboardRoute({List<PageRouteInfo>? children})
    : super(DashboardRoute.name, initialChildren: children);

  static const String name = 'DashboardRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const DashboardPage();
    },
  );
}

/// generated route for
/// [ForgotPasswordPage]
class ForgotPasswordRoute extends PageRouteInfo<void> {
  const ForgotPasswordRoute({List<PageRouteInfo>? children})
    : super(ForgotPasswordRoute.name, initialChildren: children);

  static const String name = 'ForgotPasswordRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const ForgotPasswordPage();
    },
  );
}

/// generated route for
/// [HomePage]
class HomeRoute extends PageRouteInfo<void> {
  const HomeRoute({List<PageRouteInfo>? children})
    : super(HomeRoute.name, initialChildren: children);

  static const String name = 'HomeRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const HomePage();
    },
  );
}

/// generated route for
/// [LoginPage]
class LoginRoute extends PageRouteInfo<void> {
  const LoginRoute({List<PageRouteInfo>? children})
    : super(LoginRoute.name, initialChildren: children);

  static const String name = 'LoginRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const LoginPage();
    },
  );
}

/// generated route for
/// [MainPage]
class MainRoute extends PageRouteInfo<void> {
  const MainRoute({List<PageRouteInfo>? children})
    : super(MainRoute.name, initialChildren: children);

  static const String name = 'MainRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const MainPage();
    },
  );
}

/// generated route for
/// [ManagerAnalyticsPage]
class ManagerAnalyticsRoute extends PageRouteInfo<void> {
  const ManagerAnalyticsRoute({List<PageRouteInfo>? children})
    : super(ManagerAnalyticsRoute.name, initialChildren: children);

  static const String name = 'ManagerAnalyticsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const ManagerAnalyticsPage();
    },
  );
}

/// generated route for
/// [ManagerHomePage]
class ManagerHomeRoute extends PageRouteInfo<void> {
  const ManagerHomeRoute({List<PageRouteInfo>? children})
    : super(ManagerHomeRoute.name, initialChildren: children);

  static const String name = 'ManagerHomeRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const ManagerHomePage();
    },
  );
}

/// generated route for
/// [NotificationsPage]
class NotificationsRoute extends PageRouteInfo<void> {
  const NotificationsRoute({List<PageRouteInfo>? children})
    : super(NotificationsRoute.name, initialChildren: children);

  static const String name = 'NotificationsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const NotificationsPage();
    },
  );
}

/// generated route for
/// [OnboardingPage]
class OnboardingRoute extends PageRouteInfo<void> {
  const OnboardingRoute({List<PageRouteInfo>? children})
    : super(OnboardingRoute.name, initialChildren: children);

  static const String name = 'OnboardingRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const OnboardingPage();
    },
  );
}

/// generated route for
/// [OnboardingStaffPage]
class OnboardingStaffRoute extends PageRouteInfo<void> {
  const OnboardingStaffRoute({List<PageRouteInfo>? children})
    : super(OnboardingStaffRoute.name, initialChildren: children);

  static const String name = 'OnboardingStaffRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const OnboardingStaffPage();
    },
  );
}

/// generated route for
/// [OrderDetailsPage]
class OrderDetailsRoute extends PageRouteInfo<OrderDetailsRouteArgs> {
  OrderDetailsRoute({
    Key? key,
    required int orderId,
    required int workType,
    List<PageRouteInfo>? children,
  }) : super(
         OrderDetailsRoute.name,
         args: OrderDetailsRouteArgs(
           key: key,
           orderId: orderId,
           workType: workType,
         ),
         initialChildren: children,
       );

  static const String name = 'OrderDetailsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      final args = data.argsAs<OrderDetailsRouteArgs>();
      return OrderDetailsPage(
        key: args.key,
        orderId: args.orderId,
        workType: args.workType,
      );
    },
  );
}

class OrderDetailsRouteArgs {
  const OrderDetailsRouteArgs({
    this.key,
    required this.orderId,
    required this.workType,
  });

  final Key? key;

  final int orderId;

  final int workType;

  @override
  String toString() {
    return 'OrderDetailsRouteArgs{key: $key, orderId: $orderId, workType: $workType}';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    if (other is! OrderDetailsRouteArgs) return false;
    return key == other.key &&
        orderId == other.orderId &&
        workType == other.workType;
  }

  @override
  int get hashCode => key.hashCode ^ orderId.hashCode ^ workType.hashCode;
}

/// generated route for
/// [OrdersPage]
class OrdersRoute extends PageRouteInfo<void> {
  const OrdersRoute({List<PageRouteInfo>? children})
    : super(OrdersRoute.name, initialChildren: children);

  static const String name = 'OrdersRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const OrdersPage();
    },
  );
}

/// generated route for
/// [PpmPlansPage]
class PpmPlansRoute extends PageRouteInfo<void> {
  const PpmPlansRoute({List<PageRouteInfo>? children})
    : super(PpmPlansRoute.name, initialChildren: children);

  static const String name = 'PpmPlansRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const PpmPlansPage();
    },
  );
}

/// generated route for
/// [ProfilePage]
class ProfileRoute extends PageRouteInfo<void> {
  const ProfileRoute({List<PageRouteInfo>? children})
    : super(ProfileRoute.name, initialChildren: children);

  static const String name = 'ProfileRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const ProfilePage();
    },
  );
}

/// generated route for
/// [ReportsPage]
class ReportsRoute extends PageRouteInfo<void> {
  const ReportsRoute({List<PageRouteInfo>? children})
    : super(ReportsRoute.name, initialChildren: children);

  static const String name = 'ReportsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const ReportsPage();
    },
  );
}

/// generated route for
/// [RequestDetailsPage]
class RequestDetailsRoute extends PageRouteInfo<RequestDetailsRouteArgs> {
  RequestDetailsRoute({
    Key? key,
    required int requestId,
    List<PageRouteInfo>? children,
  }) : super(
         RequestDetailsRoute.name,
         args: RequestDetailsRouteArgs(key: key, requestId: requestId),
         initialChildren: children,
       );

  static const String name = 'RequestDetailsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      final args = data.argsAs<RequestDetailsRouteArgs>();
      return RequestDetailsPage(key: args.key, requestId: args.requestId);
    },
  );
}

class RequestDetailsRouteArgs {
  const RequestDetailsRouteArgs({this.key, required this.requestId});

  final Key? key;

  final int requestId;

  @override
  String toString() {
    return 'RequestDetailsRouteArgs{key: $key, requestId: $requestId}';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    if (other is! RequestDetailsRouteArgs) return false;
    return key == other.key && requestId == other.requestId;
  }

  @override
  int get hashCode => key.hashCode ^ requestId.hashCode;
}

/// generated route for
/// [RequestsPage]
class RequestsRoute extends PageRouteInfo<void> {
  const RequestsRoute({List<PageRouteInfo>? children})
    : super(RequestsRoute.name, initialChildren: children);

  static const String name = 'RequestsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const RequestsPage();
    },
  );
}

/// generated route for
/// [ScanQRPage]
class ScanQRRoute extends PageRouteInfo<void> {
  const ScanQRRoute({List<PageRouteInfo>? children})
    : super(ScanQRRoute.name, initialChildren: children);

  static const String name = 'ScanQRRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const ScanQRPage();
    },
  );
}

/// generated route for
/// [ScanResultPage]
class ScanResultRoute extends PageRouteInfo<ScanResultRouteArgs> {
  ScanResultRoute({
    Key? key,
    required AssetInfo assetInfo,
    required MaintenanceSchedule? maintenanceSchedule,
    List<PageRouteInfo>? children,
  }) : super(
         ScanResultRoute.name,
         args: ScanResultRouteArgs(
           key: key,
           assetInfo: assetInfo,
           maintenanceSchedule: maintenanceSchedule,
         ),
         initialChildren: children,
       );

  static const String name = 'ScanResultRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      final args = data.argsAs<ScanResultRouteArgs>();
      return ScanResultPage(
        key: args.key,
        assetInfo: args.assetInfo,
        maintenanceSchedule: args.maintenanceSchedule,
      );
    },
  );
}

class ScanResultRouteArgs {
  const ScanResultRouteArgs({
    this.key,
    required this.assetInfo,
    required this.maintenanceSchedule,
  });

  final Key? key;

  final AssetInfo assetInfo;

  final MaintenanceSchedule? maintenanceSchedule;

  @override
  String toString() {
    return 'ScanResultRouteArgs{key: $key, assetInfo: $assetInfo, maintenanceSchedule: $maintenanceSchedule}';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    if (other is! ScanResultRouteArgs) return false;
    return key == other.key &&
        assetInfo == other.assetInfo &&
        maintenanceSchedule == other.maintenanceSchedule;
  }

  @override
  int get hashCode =>
      key.hashCode ^ assetInfo.hashCode ^ maintenanceSchedule.hashCode;
}

/// generated route for
/// [ScanSplashPage]
class ScanSplashRoute extends PageRouteInfo<void> {
  const ScanSplashRoute({List<PageRouteInfo>? children})
    : super(ScanSplashRoute.name, initialChildren: children);

  static const String name = 'ScanSplashRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const ScanSplashPage();
    },
  );
}

/// generated route for
/// [SecuritySettingsPage]
class SecuritySettingsRoute extends PageRouteInfo<void> {
  const SecuritySettingsRoute({List<PageRouteInfo>? children})
    : super(SecuritySettingsRoute.name, initialChildren: children);

  static const String name = 'SecuritySettingsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const SecuritySettingsPage();
    },
  );
}

/// generated route for
/// [SettingsPage]
class SettingsRoute extends PageRouteInfo<void> {
  const SettingsRoute({List<PageRouteInfo>? children})
    : super(SettingsRoute.name, initialChildren: children);

  static const String name = 'SettingsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const SettingsPage();
    },
  );
}

/// generated route for
/// [SignupPage]
class SignupRoute extends PageRouteInfo<void> {
  const SignupRoute({List<PageRouteInfo>? children})
    : super(SignupRoute.name, initialChildren: children);

  static const String name = 'SignupRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const SignupPage();
    },
  );
}

/// generated route for
/// [SiteManagementPage]
class SiteManagementRoute extends PageRouteInfo<void> {
  const SiteManagementRoute({List<PageRouteInfo>? children})
    : super(SiteManagementRoute.name, initialChildren: children);

  static const String name = 'SiteManagementRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const SiteManagementPage();
    },
  );
}

/// generated route for
/// [SitePage]
class SiteRoute extends PageRouteInfo<SiteRouteArgs> {
  SiteRoute({
    Key? key,
    required SignupDto signupDto,
    List<PageRouteInfo>? children,
  }) : super(
         SiteRoute.name,
         args: SiteRouteArgs(key: key, signupDto: signupDto),
         initialChildren: children,
       );

  static const String name = 'SiteRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      final args = data.argsAs<SiteRouteArgs>();
      return SitePage(key: args.key, signupDto: args.signupDto);
    },
  );
}

class SiteRouteArgs {
  const SiteRouteArgs({this.key, required this.signupDto});

  final Key? key;

  final SignupDto signupDto;

  @override
  String toString() {
    return 'SiteRouteArgs{key: $key, signupDto: $signupDto}';
  }

  @override
  bool operator ==(Object other) {
    if (identical(this, other)) return true;
    if (other is! SiteRouteArgs) return false;
    return key == other.key && signupDto == other.signupDto;
  }

  @override
  int get hashCode => key.hashCode ^ signupDto.hashCode;
}

/// generated route for
/// [SplashPage]
class SplashRoute extends PageRouteInfo<void> {
  const SplashRoute({List<PageRouteInfo>? children})
    : super(SplashRoute.name, initialChildren: children);

  static const String name = 'SplashRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const SplashPage();
    },
  );
}

/// generated route for
/// [SupervisorHomePage]
class SupervisorHomeRoute extends PageRouteInfo<void> {
  const SupervisorHomeRoute({List<PageRouteInfo>? children})
    : super(SupervisorHomeRoute.name, initialChildren: children);

  static const String name = 'SupervisorHomeRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const SupervisorHomePage();
    },
  );
}

/// generated route for
/// [SupervisroAnalyticsPage]
class SupervisroAnalyticsRoute extends PageRouteInfo<void> {
  const SupervisroAnalyticsRoute({List<PageRouteInfo>? children})
    : super(SupervisroAnalyticsRoute.name, initialChildren: children);

  static const String name = 'SupervisroAnalyticsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const SupervisroAnalyticsPage();
    },
  );
}

/// generated route for
/// [SupportPage]
class SupportRoute extends PageRouteInfo<void> {
  const SupportRoute({List<PageRouteInfo>? children})
    : super(SupportRoute.name, initialChildren: children);

  static const String name = 'SupportRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const SupportPage();
    },
  );
}

/// generated route for
/// [TasksPage]
class TasksRoute extends PageRouteInfo<void> {
  const TasksRoute({List<PageRouteInfo>? children})
    : super(TasksRoute.name, initialChildren: children);

  static const String name = 'TasksRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const TasksPage();
    },
  );
}

/// generated route for
/// [TeamsPage]
class TeamsRoute extends PageRouteInfo<void> {
  const TeamsRoute({List<PageRouteInfo>? children})
    : super(TeamsRoute.name, initialChildren: children);

  static const String name = 'TeamsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const TeamsPage();
    },
  );
}

/// generated route for
/// [TechnicianHomePage]
class TechnicianHomeRoute extends PageRouteInfo<void> {
  const TechnicianHomeRoute({List<PageRouteInfo>? children})
    : super(TechnicianHomeRoute.name, initialChildren: children);

  static const String name = 'TechnicianHomeRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const TechnicianHomePage();
    },
  );
}

/// generated route for
/// [TechnicianProfilePage]
class TechnicianProfileRoute extends PageRouteInfo<void> {
  const TechnicianProfileRoute({List<PageRouteInfo>? children})
    : super(TechnicianProfileRoute.name, initialChildren: children);

  static const String name = 'TechnicianProfileRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const TechnicianProfilePage();
    },
  );
}

/// generated route for
/// [TechnicianStatsPage]
class TechnicianStatsRoute extends PageRouteInfo<void> {
  const TechnicianStatsRoute({List<PageRouteInfo>? children})
    : super(TechnicianStatsRoute.name, initialChildren: children);

  static const String name = 'TechnicianStatsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const TechnicianStatsPage();
    },
  );
}

/// generated route for
/// [TermsAndConditionsPage]
class TermsAndConditionsRoute extends PageRouteInfo<void> {
  const TermsAndConditionsRoute({List<PageRouteInfo>? children})
    : super(TermsAndConditionsRoute.name, initialChildren: children);

  static const String name = 'TermsAndConditionsRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const TermsAndConditionsPage();
    },
  );
}

/// generated route for
/// [UserManagementPage]
class UserManagementRoute extends PageRouteInfo<void> {
  const UserManagementRoute({List<PageRouteInfo>? children})
    : super(UserManagementRoute.name, initialChildren: children);

  static const String name = 'UserManagementRoute';

  static PageInfo page = PageInfo(
    name,
    builder: (data) {
      return const UserManagementPage();
    },
  );
}
