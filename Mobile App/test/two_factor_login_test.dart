import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/respositories/auth_repo.dart';
import 'package:tameer_client/domain/respositories/location_repository.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('sign-in stores only the token issued after verification', () async {
    final repository = _AuthRepository();
    final bloc = AuthBloc(repository, _LocationRepository());
    addTearDown(bloc.close);
    final challenge = bloc.stream.firstWhere(
      (state) => state is LoginCodeRequired,
    );

    bloc.add(const LoginUserEvent('supervisor@example.test', 'test password'));
    await challenge;
    expect(bloc.isLoggedIn(), isFalse);
    expect(repository.storedTokens, isEmpty);

    final signedIn = bloc.stream.firstWhere(
      (state) => state is LoginSuccessState,
    );
    bloc.add(const VerifyLoginCode('123456'));
    await signedIn;
    expect(repository.verifiedChallenges, [('pending-token', '123456')]);
    expect(repository.storedTokens, ['verified-token']);
    expect(bloc.isLoggedIn(), isTrue);
    expect(repository.rememberChoices, [false]);
  });

  test('remember me is sent with the sign-in request', () async {
    final repository = _AuthRepository();
    final bloc = AuthBloc(repository, _LocationRepository());
    addTearDown(bloc.close);
    final challenge = bloc.stream.firstWhere(
      (state) => state is LoginCodeRequired,
    );

    bloc.add(
      const LoginUserEvent(
        'supervisor@example.test',
        'test password',
        remember: true,
      ),
    );
    await challenge;
    expect(repository.rememberChoices, [true]);
  });
}

class _AuthRepository implements AuthRepository {
  final storedTokens = <String>[];
  int registeredDeviceTokens = 0;

  @override
  Future<void> registerDeviceToken() async {
    registeredDeviceTokens++;
  }

  @override
  Future<void> removeDeviceToken() async {}

  final verifiedChallenges = <(String, String)>[];
  final rememberChoices = <bool>[];
  final _user = User(id: 42, statusId: UserStatusEnum.active.id);
  User? _storedUser;

  @override
  Future<LoginResponse> loginUser(
    String key,
    String value, {
    bool remember = false,
  }) async {
    rememberChoices.add(remember);
    return LoginResponse(
        user: _user,
        token: 'pending-token',
        twoFactorRequired: true,
      );
  }

  @override
  Future<LoginResponse> verifyLoginCode(
    String pendingToken,
    String code,
  ) async {
    verifiedChallenges.add((pendingToken, code));
    return LoginResponse(user: _user, token: 'verified-token');
  }

  @override
  Future<void> saveFCMToken(String fcmToken) async {}

  @override
  String getToken() => storedTokens.lastOrNull ?? '';

  @override
  User? getUser() => _storedUser;

  @override
  Future<void> storeUser(User loginData) async {
    _storedUser = loginData;
  }

  @override
  Future<void> storeToken(String token) async {
    storedTokens.add(token);
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _LocationRepository implements LocationRepository {
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}
