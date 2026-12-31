import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/services/app_update.dart';
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';
import 'package:tameer_client/domain/entities/notification/notification_count_response.dart';
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';
import 'package:tameer_client/domain/entities/tasks/task_response.dart';
import 'package:tameer_client/domain/entities/tasks/team_member_response.dart';
import 'package:tameer_client/domain/respositories/technician_work_orders_repository.dart';
import 'package:tameer_client/features/app/update_required_page.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// A7 (docs/v2/API-STANDARDS.md): an app too old for the server says so, and the new replies are read.
void main() {
  Response<dynamic> refusal(int status, Object? body) => Response<dynamic>(
    requestOptions: RequestOptions(path: '/api/v1/auth/profile'),
    statusCode: status,
    data: body,
  );
  const tooOld = {'message': 'Please update the app.', 'code': 'app_update_required'};

  test('only the server\'s own answer asks for an update', () {
    expect(AppUpdate.isRefusal(refusal(426, tooOld)), isTrue);
    expect(AppUpdate.isRefusal(refusal(426, 'proxy page')), isFalse);
    expect(AppUpdate.isRefusal(refusal(403, tooOld)), isFalse);
    expect(AppUpdate.isRefusal(null), isFalse);
  });

  test('changes made offline wait for the updated app', () {
    Object? thrown;
    try {
      handleAppException(refusal(426, tooOld));
    } catch (error) {
      thrown = error;
    }
    expect(classifyReplayError(thrown!).result, ReplayResult.retryLater);
  });

  for (final (language, title) in [('en', 'Please update the app'), ('ar', 'يرجى تحديث التطبيق')]) {
    testWidgets('the update screen says it in $language and can try again', (tester) async {
      AppUpdate.required.value = true;
      await tester.pumpWidget(MaterialApp(
        locale: Locale(language),
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: const UpdateRequiredPage(),
      ));
      await tester.pumpAndSettle();

      expect(find.text(title), findsOneWidget);
      await tester.tap(find.byType(FilledButton));
      expect(AppUpdate.required.value, isFalse);
    });
  }

  test('values are read from data, and from the old place when it is missing', () {
    final fresh = TechnicianStats.fromJson({'message': 'ok', 'data': {'today_count': 3, 'done_count': 2}});
    final old = TechnicianStats.fromJson({'message': 'ok', 'today_count': 3, 'done_count': 2});
    expect((fresh.toJson()['today_count'], fresh.toJson()['done_count']), (3, 2));
    expect(old.toJson()['today_count'], 3);

    expect(NotificationCountResponse.fromJson({'data': {'unread_notifications_count': 7}}).count, 7);
    expect(TaskResponse.fromJson({'data': {'task': {'id': 5}}}).toJson()['task'], isNotNull);
  });

  test('the page of a list is read from meta', () {
    final page = TeamMemberResponse.fromJson({
      'data': [],
      'meta': {'current_page': 1, 'last_page': 2, 'per_page': 20, 'total': 21},
    });
    expect(page.pagination, isNotNull);
    expect(page.data, isEmpty);
  });

  test('a day is written in words, and the old words stay', () {
    expect(TimeDateHelper.cardDate('2026-12-30', 'en'), '30 Dec 2026');
    expect(TimeDateHelper.cardDate('December 30, 2026', 'en'), 'December 30, 2026');
    expect(TimeDateHelper.cardDate(null, 'en'), '');
  });
}
