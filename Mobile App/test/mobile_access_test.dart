import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';

/// Owner decision (Dec 22): a role's mobile.access switch decides whether it may use the app,
/// and the app's tabs go by the permissions the server sends.
void main() {
  Response<dynamic> response(int status, Object? body) => Response<dynamic>(
    requestOptions: RequestOptions(path: '/api/v1/auth/profile'),
    statusCode: status,
    data: body,
  );

  test(
    'a 403 with the mobile access code signs out with the server message',
    () {
      expect(
        () => handleAppException(
          response(403, {
            'message': 'Not for this role',
            'code': 'mobile_access_denied',
          }),
        ),
        throwsA(
          isA<MobileAccessDeniedException>().having(
            (e) => e.message,
            'message',
            'Not for this role',
          ),
        ),
      );
    },
  );

  test('any other 403 stays a plain refusal', () {
    expect(
      () => handleAppException(response(403, {'message': 'Nope'})),
      throwsA(isA<ForbiddenException>()),
    );
  });

  test(
    'changes queued offline wait for the next sign-in when access is turned off',
    () {
      expect(
        classifyReplayError(MobileAccessDeniedException('x')).result,
        ReplayResult.signedOut,
      );
    },
  );

  test('the user keeps the permissions the server sent', () {
    final user = User.fromJson({
      'id': 1,
      'role': 'super_admin',
      'permissions': ['assets.view_list'],
    });

    expect(user.role, UserRoleEnum.superAdmin);
    expect(user.can('assets.view_list'), isTrue);
    expect(user.can('analytics.view'), isFalse);
    expect(User.fromJson(user.toJson()).permissions, ['assets.view_list']);
  });

  test(
    'a user saved by an older app version is not cut off before signing in again',
    () {
      final user = User.fromJson({'id': 1, 'role': 'technician'});

      expect(user.permissions, isNull);
      expect(user.can('work_orders.view'), isTrue);
    },
  );
}
