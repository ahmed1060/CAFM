import 'dart:async';

<<<<<<< Updated upstream
import 'package:flutter_test/flutter_test.dart';
=======
import 'package:flutter/material.dart' hide MetaData;
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_theme.dart';
>>>>>>> Stashed changes
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/entities/requests/requests_response.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/requests/bloc/list/request_list_bloc.dart';
<<<<<<< Updated upstream

void main() {
=======
import 'package:tameer_client/features/requests/requests_page.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

void main() {
  testWidgets('My Requests fits above search at large text size', (
    tester,
  ) async {
    final repository = _RequestRepository();
    getIt.registerSingleton<RequestRepository>(repository);
    addTearDown(() => getIt.unregister<RequestRepository>());
    tester.view.devicePixelRatio = 2.5;
    tester.view.physicalSize = const Size(1080, 2400);
    tester.view.padding = const FakeViewPadding(top: 75);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetPadding);

    await tester.pumpWidget(
      ScreenUtilInit(
        designSize: const Size(375, 812),
        builder: (_, _) => MaterialApp(
          theme: AppTheme.lightTheme,
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          builder: (context, child) => MediaQuery(
            data: MediaQuery.of(
              context,
            ).copyWith(textScaler: TextScaler.linear(2)),
            child: child!,
          ),
          home: const RequestsPage(),
        ),
      ),
    );
    await tester.pump();
    repository.responses.single.complete(const RequestsResponse());
    await tester.pumpAndSettle();

    final title = find.text('My Requests');
    final titleBounds = tester.getRect(title);
    final searchBounds = tester.getRect(find.byType(TextField));
    expect(titleBounds.top, greaterThanOrEqualTo(30));
    expect(titleBounds.bottom, lessThan(searchBounds.top));
    expect(
      searchBounds.bottom,
      lessThan(tester.getTopLeft(find.byType(RefreshIndicator)).dy),
    );
  });

>>>>>>> Stashed changes
  test(
    'refresh waits for its request and joins an in-flight first page',
    () async {
      final repository = _RequestRepository();
      final bloc = RequestListBloc(repository);
      addTearDown(bloc.close);

      var finished = false;
      final first = bloc.refresh().then((_) => finished = true);
      final second = bloc.refresh();
      await Future<void>.delayed(Duration.zero);

      expect(finished, isFalse);
      expect(repository.calls, [(1, null)]);
      repository.responses.single.complete(
        const RequestsResponse(requests: [RequestOrder(id: 1)]),
      );
      await Future.wait([first, second]);

      expect(bloc.state.items, [const RequestOrder(id: 1)]);
    },
  );

  test('failed refresh retains the filter, loaded requests and page', () async {
    final repository = _RequestRepository();
    final bloc = RequestListBloc(repository);
    addTearDown(bloc.close);

    final firstPage = bloc.stream.firstWhere((state) => state.items.isNotEmpty);
    bloc.add(const FilterItems(4));
    await Future<void>.delayed(Duration.zero);
    repository.responses.single.complete(
      const RequestsResponse(
        requests: [RequestOrder(id: 1)],
        metaData: MetaData(lastPage: 3),
      ),
    );
    await firstPage;

    final nextPage = bloc.stream.firstWhere((state) => state.currentPage == 2);
    bloc.add(LoadMoreItems());
    await Future<void>.delayed(Duration.zero);
    repository.responses.last.complete(
      const RequestsResponse(requests: [RequestOrder(id: 2)]),
    );
    await nextPage;

    final refreshed = bloc.refresh();
    await Future<void>.delayed(Duration.zero);
    repository.responses.last.completeError(Exception('Offline'));
    await refreshed;

    expect(repository.calls, [(1, 4), (2, 4), (1, 4)]);
    expect(bloc.state.status, 4);
    expect(bloc.state.currentPage, 2);
    expect(bloc.state.totalPages, 3);
    expect(bloc.state.items, [
      const RequestOrder(id: 1),
      const RequestOrder(id: 2),
    ]);
    expect(bloc.state.isLoading, isFalse);
  });
}

class _RequestRepository implements RequestRepository {
  final calls = <(int, int?)>[];
  final responses = <Completer<RequestsResponse>>[];

  @override
  Future<RequestsResponse> getRequests(int page, int? status) {
    calls.add((page, status));
    final response = Completer<RequestsResponse>();
    responses.add(response);
    return response.future;
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}
