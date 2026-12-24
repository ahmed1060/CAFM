import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/responsive.dart';
import 'package:tameer_client/domain/gateways/remote/location_gateway.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/Roles/technician/orders/components/on_hold_notice.dart';
import 'package:tameer_client/features/auth/login/password_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// P1-23: the mobile app sends the field names the backend reads and checks passwords the same way.
void main() {
  test('putting a PPM on hold sends `remarks` (FRM-04)', () async {
    final adapter = _RecordingAdapter();
    final dio = Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter;
    final repository = RequestRepositoryImpl(RemoteGateway(dio), _NoLocation());

    await repository.holdPpmOrder(5, 'Waiting for parts', 'Bearing on order');

    final body = adapter.requests.single.data as Map;
    expect(body['remarks'], 'Bearing on order');
    expect(body['reason'], 'Waiting for parts');
    expect(body.containsKey('on_hold_comments'), isFalse);
    // An older call sends no reason code; the backend counts it as "other" (CC-23).
    expect(body.containsKey('reason_code'), isFalse);
  });

  test('a PPM hold sends the reason code and the expected end (CC-23)', () async {
    final adapter = _RecordingAdapter();
    final dio = Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter;
    final repository = RequestRepositoryImpl(RemoteGateway(dio), _NoLocation());

    await repository.holdPpmOrder(
      5,
      'Waiting for a spare part',
      'Bearing on order',
      reasonCode: 'spare_part',
      expectedUntil: DateTime.utc(2026, 12, 30, 9),
    );

    final body = adapter.requests.single.data as Map;
    expect(body['reason_code'], 'spare_part');
    expect(body['expected_until'], '2026-12-30T09:00:00.000Z');
    expect(body['remarks'], 'Bearing on order');
  });

  test('asking for more hold time sends the new end and the note (CC-23)', () async {
    final adapter = _RecordingAdapter();
    final dio = Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter;
    final repository = RequestRepositoryImpl(RemoteGateway(dio), _NoLocation());

    await repository.extendPpmHold(5, DateTime.utc(2026, 12, 31, 9), 'Late delivery');

    final request = adapter.requests.single;
    expect(request.path, endsWith('/open-ppms/5/hold/extend'));
    expect(request.data, {'expected_until': '2026-12-31T09:00:00.000Z', 'note': 'Late delivery'});
  });

  testWidgets('work on hold waits for a supervisor; only a PPM can ask for more time (CC-24)', (tester) async {
    Future<void> show({required bool isPpm}) => tester.pumpWidget(MaterialApp(
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          home: Scaffold(body: OnHoldNotice(isPpm: isPpm, onAskMoreTime: () {})),
        ));

    await show(isPpm: true);
    await tester.pump();
    expect(find.textContaining('A supervisor has to resume it'), findsOneWidget);
    expect(find.text('Ask for more time'), findsOneWidget);

    await show(isPpm: false);
    await tester.pump();
    expect(find.textContaining('A supervisor has to resume it'), findsOneWidget);
    expect(find.text('Ask for more time'), findsNothing);
  });

  group('password length (FRM-07)', () {
    Future<String?> validate(WidgetTester tester, String text, {required bool checkLength}) async {
      final formKey = GlobalKey<FormState>();
      final controller = TextEditingController(text: text);
      await tester.pumpWidget(MaterialApp(
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: ScreenUtilInit(
          designSize: ResponsiveLayout.phoneDesignSize,
          builder: (_, _) => Scaffold(
            body: Form(
              key: formKey,
              child: PasswordWidget(controller: controller, checkLength: checkLength),
            ),
          ),
        ),
      ));
      await tester.pump();
      formKey.currentState!.validate();
      await tester.pump();
      final error = find.text('Password must be at least 8 characters');
      return error.evaluate().isEmpty ? null : 'too short';
    }

    testWidgets('a new password needs 8 characters, like the backend', (tester) async {
      expect(await validate(tester, 'abc1234', checkLength: true), 'too short');
      expect(await validate(tester, 'abcd1234', checkLength: true), isNull);
    });

    testWidgets('sign-in leaves the length to the server', (tester) async {
      expect(await validate(tester, 'abc', checkLength: false), isNull);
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
