import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/login_response.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/requests/site_option.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/features/general_components/new_request_card.dart';
import 'package:tameer_client/features/requests/add/component/site_widget.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// CC-34: a new request from the app, for every role with corrective_requests.create.
void main() {
  User user(UserRoleEnum role, List<String>? permissions) =>
      User(id: 1, roleId: role.id, permissions: permissions);

  test('the card goes by the permission, whatever the role', () {
    for (final role in UserRoleEnum.values) {
      expect(NewRequestSection.isShown(user(role, ['corrective_requests.create'])), isTrue);
      expect(NewRequestSection.isShown(user(role, ['corrective_requests.view_list'])), isFalse);
    }
    expect(NewRequestSection.isShown(null), isFalse);
  });

  test('a user saved without permissions keeps what the app showed: the client only', () {
    expect(NewRequestSection.isShown(user(UserRoleEnum.clientUser, null)), isTrue);
    expect(NewRequestSection.isShown(user(UserRoleEnum.technician, null)), isFalse);
  });

  test('the permissions of the sign-in are kept with the saved user', () {
    final saved = User.fromJson({
      'id': 1,
      'role': 'supervisor',
      'permissions': ['corrective_requests.create'],
    }).toJson();
    expect(NewRequestSection.isShown(User.fromJson(saved)), isTrue);
  });

  test('on the requests page the card is for a role with no home page', () {
    bool shown(UserRoleEnum role) => NewRequestSection.isShown(
      user(role, ['corrective_requests.create']),
      onlyWithoutHome: true,
    );
    expect(shown(UserRoleEnum.admin), isTrue);
    expect(shown(UserRoleEnum.clientUser), isFalse);
    expect(shown(UserRoleEnum.supervisor), isFalse);
    expect(shown(UserRoleEnum.siteManager), isFalse);
  });

  test('only an admin picks the site of the request', () {
    expect(SiteWidget.isFor(user(UserRoleEnum.admin, null)), isTrue);
    expect(SiteWidget.isFor(const User(id: 1, roleId: 'super_admin')), isTrue);
    expect(SiteWidget.isFor(user(UserRoleEnum.supervisor, null)), isFalse);
    expect(SiteWidget.isFor(user(UserRoleEnum.clientUser, null)), isFalse);
    expect(SiteWidget.isFor(null), isFalse);
  });

  test('the lists of the form are read for the chosen site', () async {
    final adapter = _JsonAdapter('{"data":[]}');
    final gateway = RemoteGateway(
      Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter,
    );

    await gateway.getBuildings(5);
    await gateway.getDepartments(5);
    await gateway.getDepartments();

    expect(adapter.requests[0].path, endsWith('/buildings'));
    expect(adapter.requests[0].queryParameters, {'site_id': 5});
    expect(adapter.requests[1].path, endsWith('/departments/options'));
    expect(adapter.requests[1].queryParameters, {'site_id': 5});
    expect(adapter.requests[2].queryParameters, isEmpty);
  });

  test('sites come from /sites and parse, an empty name included', () async {
    final adapter = _JsonAdapter(
      '{"data":[{"id":5,"name":{"en":"North","ar":"الشمال"}},{"id":6,"name":[]}]}',
    );
    final response = await RemoteGateway(
      Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter,
    ).getSiteOptions();

    expect(adapter.requests.single.path, endsWith('/sites'));
    expect(adapter.requests.single.queryParameters, {'per_page': 100});
    expect(response.data.data.map((site) => site.id), [5, 6]);
    expect(response.data.data.first.name?.ar, 'الشمال');
    expect(response.data.data.last.name, isNull);
  });

  testWidgets('the site field: pick from many, a single one is already set', (tester) async {
    int? chosen;
    Widget field(List<SiteOption> sites, int? selected) => ScreenUtilInit(
      designSize: const Size(375, 812),
      builder: (_, _) => MaterialApp(
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: Scaffold(
          body: SiteWidget(
            key: ValueKey(sites.length),
            sites: sites,
            selectedId: selected,
            onSelect: (id) => chosen = id,
          ),
        ),
      ),
    );
    const north = SiteOption(id: 5, name: Name(en: 'North'));
    const south = SiteOption(id: 6, name: Name(en: 'South'));

    await tester.pumpWidget(field(const [north, south], null));
    await tester.pumpAndSettle();
    await tester.tap(find.byType(TextField));
    await tester.pumpAndSettle();
    await tester.tap(find.text('South').last);
    await tester.pumpAndSettle();
    expect(chosen, 6);

    await tester.pumpWidget(field(const [north], 5));
    await tester.pumpAndSettle();
    expect(tester.widget<DropdownMenu<int>>(find.byType(DropdownMenu<int>)).enabled, isFalse);
    expect(tester.widget<TextField>(find.byType(TextField)).controller?.text, 'North');
  });
}

class _JsonAdapter implements HttpClientAdapter {
  _JsonAdapter(this.body);

  final String body;
  final requests = <RequestOptions>[];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
    return ResponseBody.fromString(
      body,
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}
