import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/entities/auth/profile_response.dart';
import 'package:tameer_client/domain/respositories/auth_repo.dart';
import 'package:tameer_client/domain/respositories/location_repository.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

// A change on the Roles screen reaches the app when it is opened, without a new sign-in.
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  User user(List<String>? permissions, {int id = 1, String role = 'supervisor'}) =>
      User(
        id: id,
        roleId: role,
        permissions: permissions,
        currentSite: const Site(id: 3, name: 'Site A'),
      );

  (AuthBloc, _Repository) open(User saved, Future<User> Function() server) {
    final repository = _Repository(saved, server);
    final bloc = AuthBloc(repository, _Location());
    addTearDown(bloc.close);
    return (bloc, repository);
  }

  test('a permission given on the server is kept, and the rest of the user stays', () async {
    final (bloc, repository) = open(
      user(['analytics.view']),
      () async => User(id: 1, roleId: 'supervisor', permissions: const ['analytics.view', 'mobile.supervisor_home']),
    );
    expect(bloc.user!.can('mobile.supervisor_home'), isFalse);

    expect(await bloc.refreshRights(), isTrue);
    expect(bloc.user!.can('mobile.supervisor_home'), isTrue);
    expect(bloc.user!.currentSite?.name, 'Site A');
    expect(repository.saved!.permissions, contains('mobile.supervisor_home'));
  });

  test('a permission taken away on the server leaves the app', () async {
    final (bloc, _) = open(user(['a', 'b']), () async => user(['a']));
    expect(await bloc.refreshRights(), isTrue);
    expect(bloc.user!.can('b'), isFalse);
  });

  test('the same permissions in another order change nothing', () async {
    final (bloc, _) = open(user(['a', 'b']), () async => user(['b', 'a']));
    expect(await bloc.refreshRights(), isFalse);
  });

  test('without a connection the saved permissions stay', () async {
    final (bloc, _) = open(user(['a']), () async => throw Exception('offline'));
    expect(await bloc.refreshRights(), isFalse);
    expect(bloc.user!.can('a'), isTrue);
  });

  test('an answer for someone who has signed out is dropped', () async {
    late _Repository repository;
    final (bloc, opened) = open(user(['a']), () async {
      repository.token = 'another session';
      return user(['a', 'b']);
    });
    repository = opened;
    expect(await bloc.refreshRights(), isFalse);
    expect(repository.saved!.permissions, ['a']);
  });
}

class _Repository implements AuthRepository {
  _Repository(this.saved, this.server);

  User? saved;
  final Future<User> Function() server;
  String token = 'token';

  @override
  User? getUser() => saved;

  @override
  String getToken() => token;

  @override
  Future<void> storeUser(User loginData) async => saved = loginData;

  @override
  Future<ProfileResponse> getMyProfile() async => ProfileResponse(data: await server());

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _Location implements LocationRepository {
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}
