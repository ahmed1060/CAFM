import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tameer_client/domain/gateways/local/local_gateway.dart';

// P1-14 (MOB-02): the sign-in tokens live in secure storage, not in plain
// shared preferences.
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  late _MemorySecureStore secure;

  Future<LocalGatewayImpl> gateway(Map<String, Object> prefs) async {
    SharedPreferences.setMockInitialValues(prefs);
    final instance = LocalGatewayImpl.withSecureStore(
      await SharedPreferences.getInstance(),
      secure,
    );
    await instance.loadSecureValues();
    return instance;
  }

  setUp(() => secure = _MemorySecureStore());

  test('a stored token goes to secure storage, not shared preferences',
      () async {
    final local = await gateway({});
    await local.storeToken('session-token');
    await local.storeRefreshToken('refresh-token');

    expect(local.getToken(), 'session-token');
    expect(secure.values[TOKEN_KEY], 'session-token');
    expect(secure.values[REFRESH_TOKEN_KEY], 'refresh-token');
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString(TOKEN_KEY), isNull);
    expect(prefs.getString(REFRESH_TOKEN_KEY), isNull);
  });

  test('the next launch reads the token back from secure storage', () async {
    final first = await gateway({});
    await first.storeToken('session-token');
    final prefs = await SharedPreferences.getInstance();

    final next = LocalGatewayImpl.withSecureStore(prefs, secure);
    await next.loadSecureValues();

    expect(next.getToken(), 'session-token');
  });

  test('a token left in shared preferences by an older version moves once',
      () async {
    final local = await gateway({TOKEN_KEY: 'old-session-token'});

    expect(local.getToken(), 'old-session-token');
    expect(secure.values[TOKEN_KEY], 'old-session-token');
    final prefs = await SharedPreferences.getInstance();
    expect(prefs.getString(TOKEN_KEY), isNull);
  });

  test('a keychain token without app data (reinstall) is dropped', () async {
    secure.values[TOKEN_KEY] = 'token-from-before-reinstall';

    final local = await gateway({});

    expect(local.getToken(), isEmpty);
    expect(secure.values, isEmpty);
  });

  test('signing out clears the token from memory and secure storage',
      () async {
    final local = await gateway({});
    await local.storeToken('session-token');

    await local.clearCache();

    expect(local.getToken(), isEmpty);
    expect(secure.values, isEmpty);
  });
}

class _MemorySecureStore implements SecureValueStore {
  final values = <String, String>{};

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String value) async {
    values[key] = value;
  }

  @override
  Future<void> delete(String key) async {
    values.remove(key);
  }
}
