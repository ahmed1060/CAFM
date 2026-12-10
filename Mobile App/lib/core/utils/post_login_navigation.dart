import 'package:auto_route/auto_route.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/gateways/local/local_gateway.dart';

/// Routes after authentication: onboarding once per onboarding type on this device,
/// then main.
List<PageRouteInfo<dynamic>> postLoginRoutes(User user, LocalGateway local) {
  final role = user.role;
  if (role == UserRoleEnum.clientUser) {
    if (!local.isClientOnboardingCompleted()) {
      return [const OnboardingRoute()];
    }
  } else if (role != null && !local.isStaffOnboardingCompleted()) {
    return [const OnboardingStaffRoute()];
  }
  return [const MainRoute()];
}
