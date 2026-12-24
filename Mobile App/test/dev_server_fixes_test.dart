import 'dart:io';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/utils/email.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:tameer_client/domain/entities/manager/manager_dashboard_response.dart';
import 'package:tameer_client/domain/entities/manager/manager_report_response.dart';
import 'package:tameer_client/domain/entities/manager/ppm_plans_response.dart';
import 'package:tameer_client/domain/entities/orders/order.dart' show Order;
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_analytics_response.dart';
import 'package:tameer_client/domain/entities/tasks/task_response.dart';
import 'package:tameer_client/domain/entities/tasks/team_member_response.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// The faults found on a phone during the dev-server test of 24 Dec 2026.
void main() {
  group('an empty translation comes from the server as []', () {
    test('a request on a site without an address opens', () {
      final request = RequestOrder.fromJson({
        'id': 5,
        'site': {'id': 4, 'name': {'en': 'Site B', 'ar': 'ب'}, 'address': <dynamic>[]},
      });

      expect(request.id, 5);
      expect(request.site?.address, isNull);
    });

    test('an address that is there is read', () {
      final request = RequestOrder.fromJson({
        'id': 5,
        'site': {'id': 4, 'address': {'en': 'Test Street', 'ar': 'شارع'}},
      });

      expect(request.site?.address?.en, 'Test Street');
    });

    test('the PPM plans page opens for a site without a client name', () {
      final plans = PpmPlansResponse.fromJson({
        'data': [
          {
            'id': 66,
            'description': <dynamic>[],
            'site': {'id': 3, 'client_name': <dynamic>[]},
          },
        ],
      });

      expect(plans.data?.single.id, 66);
      expect(plans.data?.single.description, isNull);
      expect(plans.data?.single.site?.clientName, isNull);
    });

    test("the manager's report opens for a site without a name", () {
      final site = SiteComparison.fromJson({'site_id': 2, 'site_name': <dynamic>[]});
      final named = SiteComparison.fromJson({'site_id': 2, 'site_name': {'en': 'Site A', 'ar': 'أ'}});

      expect(site.siteId, 2);
      expect(site.siteName, isNull);
      expect(named.siteName?.en, 'Site A');
    });

    test('a technician without a specialty can be assigned', () {
      final technician = AvailableTechnicians.fromJson({'id': 7, 'specialty': <dynamic>[]});
      final named = AvailableTechnicians.fromJson({'id': 7, 'specialty': {'en': 'HVAC', 'ar': 'تكييف'}});

      expect(technician.id, 7);
      expect(technician.specialty, isNull);
      expect(named.specialty?.en, 'HVAC');
    });

    test("the supervisor's analytics open for a team member without a specialty", () {
      final member = Team.fromJson({'user_id': 7, 'specialty': <dynamic>[]});

      expect(member.userId, 7);
      expect(member.specialty, isNull);
      expect(Team.fromJson({'user_id': 7, 'specialty': {'en': 'HVAC'}}).specialty?.en, 'HVAC');
    });

    test('the team page opens for a member without a title', () {
      final member = TeamMember.fromJson({'id': 7, 'title': <dynamic>[]});

      expect(member.id, 7);
      expect(member.title, isNull);
      expect(TeamMember.fromJson({'id': 7, 'title': {'en': 'Technician'}}).title?.en, 'Technician');
    });
  });

  group('times', () {
    test("the server's local time is not moved", () {
      expect(TimeDateHelper.safeParseDate('2026-12-24 16:23:18', true), DateTime(2026, 12, 24, 16, 23, 18));
    });

    test('a time with a zone becomes the phone time', () {
      expect(TimeDateHelper.safeParseDate('2026-12-24T14:23:18Z', true), DateTime.utc(2026, 12, 24, 14, 23, 18).toLocal());
      expect(TimeDateHelper.safeParseDate('2026-12-24T16:23:18+02:00', true), DateTime.utc(2026, 12, 24, 14, 23, 18).toLocal());
    });
  });

  group('the type line of a request', () {
    Future<String> textOf(WidgetTester tester, Map<String, dynamic> json) async {
      late String text;
      await tester.pumpWidget(MaterialApp(
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        locale: const Locale('en'),
        home: Builder(builder: (context) {
          text = RequestOrder.fromJson(json).categoryText(context);
          return const SizedBox();
        }),
      ));
      await tester.pumpAndSettle();
      return text;
    }

    testWidgets('shows the department and its category', (tester) async {
      final category = {'id': 21, 'name': {'en': 'HVAC', 'ar': 'تكييف'}};
      expect(
        await textOf(tester, {'department_name': {'en': 'Maintenance', 'ar': 'الصيانة'}, 'department_category': category}),
        'Maintenance • HVAC',
      );
      expect(
        await textOf(tester, {'department': {'id': 17, 'name': {'en': 'Maintenance', 'ar': 'الصيانة'}}, 'department_category': null}),
        'Maintenance',
      );
    });

    testWidgets('is empty, never "null", when there is nothing', (tester) async {
      expect(await textOf(tester, {'id': 1}), '');
    });
  });

  test('email endings of any length are accepted', () {
    for (final email in ['a.b@hemaya.com', 'tech+1@site.technology', 'x@mail.example.co.uk']) {
      expect(isValidEmail(email), isTrue, reason: email);
    }
    for (final email in ['', 'a@b', 'a b@c.com', '@c.com']) {
      expect(isValidEmail(email), isFalse, reason: email);
    }
  });

  test('a PPM opens whether its tasks say false/true or 0/1', () {
    Order order(Object? completed) => Order.fromJson({
      'id': 184,
      'tasks': [
        {'id': 545, 'required': true, 'completed': completed},
      ],
    });

    expect(order(false).canCompleteOrder(), isFalse);
    expect(order(0).canCompleteOrder(), isFalse);
    expect(order(true).canCompleteOrder(), isTrue);
    expect(order(1).canCompleteOrder(), isTrue);
  });

  test("the technician's order carries where the work is", () {
    expect(Order.fromJson({'id': 1, 'sub_location': 'Room 101'}).subLocation, 'Room 101');
  });

  test("the manager's asset filter asks for the real categories and everything under one", () async {
    final adapter = _RecordingAdapter();
    final gateway = RemoteGateway(Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter);

    await gateway.getAssetsCategories();
    await gateway.getAssets(null, 7, 1, 20);

    expect(adapter.requests.first.uri.queryParameters, {'level': 'category'});
    expect(adapter.requests.last.uri.queryParameters['category_id'], '7');
  });

  test('every page that shows the loading removes it when it closes', () {
    final dispose = RegExp(r'void dispose\(\) \{(.*?)\n  \}', dotAll: true);
    final pages = Directory('lib')
        .listSync(recursive: true)
        .whereType<File>()
        .where((file) => file.path.endsWith('.dart'))
        .where((file) => file.readAsStringSync().contains('= LoadingOverlay()'));

    expect(pages, isNotEmpty);
    for (final page in pages) {
      final source = page.readAsStringSync().replaceAll('\r\n', '\n');
      expect(dispose.firstMatch(source)?.group(1) ?? '', contains('.hide()'), reason: page.path);
    }
  });

  test("the dashboard's completed and SLA counts are read from the names the server sends", () {
    final kpis = ManagerDashboardResponse.fromJson({
      'kpis': {
        'completed_ppm': 3,
        'completed_corrective': 4,
        'ppm_sla_breaches': 1,
        'corrective_sla_breaches': 2,
      },
    }).kpis;

    expect(kpis?.completedThisMonth, 7);
    expect(kpis?.slaBreaches, 3);
    expect(ManagerDashboardResponse.fromJson({'kpis': <String, dynamic>{}}).kpis?.completedThisMonth, isNull);
  });

  test("the dashboard's pending count is open PPMs and open requests, not users", () {
    final kpis = ManagerDashboardResponse.fromJson({
      'kpis': {'open_ppms_pending': 5, 'open_corrective_pending': 2, 'active_users': 40},
    }).kpis;

    expect(kpis?.pending, 7);
    expect(ManagerDashboardResponse.fromJson({'kpis': <String, dynamic>{}}).kpis?.pending, isNull);
    final page = File('lib/features/dashboard/dashboard_page.dart').readAsStringSync();
    expect(page, contains('kpis.pending'));
    expect(page, isNot(contains('activeUsers ?? 0) +')));
  });

  test('the incident card needs the permission to report one', () {
    TechnicianStats stats(Object? allowed) =>
        TechnicianStats.fromJson({'today_count': 1, 'can_report_incidents': allowed});

    expect(stats(true).canReportIncidents, isTrue);
    expect(stats(false).canReportIncidents, isFalse);
    expect(stats(null).canReportIncidents, isNull);
  });

  test('no main tab leads to a page of made-up numbers (MOB-15)', () {
    final source = File('lib/features/main/main_page.dart').readAsStringSync();
    for (final route in ['AdminHomeRoute', 'SiteManagementRoute', 'AdminAnalyticsRoute', 'SettingsRoute', 'SupportRoute']) {
      expect(source.contains(route), isFalse, reason: route);
    }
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
      '{"message":"ok","data":[]}',
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}
