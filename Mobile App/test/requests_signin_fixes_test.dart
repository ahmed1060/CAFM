import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/domain/gateways/local/local_gateway.dart';
import 'package:tameer_client/domain/gateways/remote/location_gateway.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/domain/respositories/supervisor_repo.dart';
import 'package:tameer_client/features/app/bloc/app_bloc.dart';

// P1-20: request and sign-in fixes on the mobile side.
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  Response<dynamic> response(int status, Object? body) => Response(
        requestOptions: RequestOptions(path: '/x'),
        statusCode: status,
        data: body,
      );

  group('server errors (MOB-03, API-02)', () {
    test('a 422 is a validation error with the server message, not a sign-out', () {
      expect(
        () => handleAppException(response(422, {
          'message': 'The current password is incorrect.',
          'errors': {
            'current_password': ['The current password is incorrect.'],
          },
        })),
        throwsA(isA<ValidationException>()
            .having((e) => e.message, 'message', 'The current password is incorrect.')
            .having((e) => e.errors.keys, 'fields', ['current_password'])),
      );
    });

    test('a 422 with a message only keeps the message', () {
      expect(
        () => handleAppException(response(422, {'message': 'Current site not set. Please select a site.'})),
        throwsA(isA<ValidationException>()
            .having((e) => e.message, 'message', 'Current site not set. Please select a site.')
            .having((e) => e.errors, 'errors', isEmpty)),
      );
    });

    test('only a 401 means signed out', () {
      expect(() => handleAppException(response(401, {'message': 'Unauthenticated.'})),
          throwsA(isA<UnauthorizedException>()));
    });

    test('a 403 carries the server message (account or site not active)', () {
      expect(
        () => handleAppException(response(403, {'message': 'Your account is not active. Please contact your administrator.'})),
        throwsA(isA<ForbiddenException>().having(
            (e) => e.message, 'message', 'Your account is not active. Please contact your administrator.')),
      );
    });

    test('a 400 carries the server message', () {
      expect(
        () => handleAppException(response(400, {'message': 'Bad input.'})),
        throwsA(isA<UnKnownException>().having((e) => e.message, 'message', 'Bad input.')),
      );
    });

    test('a body without a message gives no server text', () {
      expect(serverMessage('<html>'), isNull);
      expect(serverMessage({'message': '  '}), isNull);
    });
  });

  group('endpoints', () {
    late _RecordingAdapter adapter;
    late RemoteGateway gateway;

    setUp(() {
      adapter = _RecordingAdapter();
      final dio = Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter;
      gateway = RemoteGateway(dio);
    });

    test('delete account sends DELETE (MOB-04, API-03)', () async {
      await gateway.deleteAccount();

      expect(adapter.requests.single.method, 'DELETE');
      expect(adapter.requests.single.path, endsWith('/auth/delete-account'));
    });

    test('a corrective work order is assigned through the corrective endpoint (API-01)', () async {
      final repository = SupervisorRepositoryImpl(gateway, _NoLocation());

      await repository.assignTask(12, 7, workOrderType: WorkOrderTypeEnum.corrective.id);

      expect(adapter.requests.single.method, 'POST');
      expect(adapter.requests.single.path, endsWith('/corrective-work-orders/12/assign'));
      expect(adapter.requests.single.data, {'assigned_to': 7});
    });

    test('a PPM keeps the work-orders endpoint', () async {
      final repository = SupervisorRepositoryImpl(gateway, _NoLocation());

      await repository.assignTask(13, 7, workOrderType: WorkOrderTypeEnum.ppm.id);

      expect(adapter.requests.single.path, endsWith('/work-orders/13/assign'));
      expect(adapter.requests.single.path, isNot(contains('corrective')));
    });
  });

  test('incident types are sent as the labels the backend reads (API-04)', () {
    // The backend stores incident_type as the title and reads the classification from
    // these words; a numeric id matched none of them.
    expect(IncidentClassificationEnum.nearMiss.name.toLowerCase(), contains('near miss'));
    expect(IncidentClassificationEnum.environment.name.toLowerCase(), contains('environment'));
    expect(IncidentClassificationEnum.propertyDamage.name.toLowerCase(), contains('property'));
    expect(IncidentClassificationEnum.equipmentAsset.name.toLowerCase(), contains('equipment'));
  });

  group('language (MOB-11)', () {
    Future<LocalGatewayImpl> local(Map<String, Object> prefs) async {
      SharedPreferences.setMockInitialValues(prefs);
      return LocalGatewayImpl.withSecureStore(await SharedPreferences.getInstance(), _MemorySecureStore());
    }

    test('the chosen language is saved and used on the next start', () async {
      final gatewayStore = await local({});
      expect(gatewayStore.hasSavedLanguage(), isFalse);

      final bloc = AppBloc(gatewayStore);
      bloc.add(const ChangeLanguageEvent(Locale('ar')));
      await bloc.stream.firstWhere((state) => state.locale.languageCode == 'ar');
      await bloc.close();

      expect(gatewayStore.hasSavedLanguage(), isTrue);
      expect(AppBloc(gatewayStore).state.locale.languageCode, 'ar');
    });

    test('with nothing saved the device language is used', () async {
      final gatewayStore = await local({});

      final languageCode = AppBloc(gatewayStore).state.locale.languageCode;

      expect(['en', 'ar'], contains(languageCode));
    });
  });
}

class _RecordingAdapter implements HttpClientAdapter {
  final requests = <RequestOptions>[];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
    return ResponseBody.fromString(
      '{"message":"ok","success":true}',
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

class _NoLocation implements LocationGateway {
  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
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
