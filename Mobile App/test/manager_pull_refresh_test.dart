import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/manager/assets_categories_reponse.dart';
import 'package:tameer_client/domain/entities/manager/assets_response.dart';
import 'package:tameer_client/domain/respositories/manager_repo.dart';
import 'package:tameer_client/domain/entities/orders/order.dart' show Name;
import 'package:tameer_client/features/Roles/manager/assets/components/list_of_assets_widget.dart';
import 'package:tameer_client/features/Roles/manager/bloc/manager_bloc.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

void main() {
  late _ManagerRepository repository;
  late ManagerBloc bloc;

  setUp(() {
    repository = _ManagerRepository();
    bloc = ManagerBloc(repository);
  });

  tearDown(() async {
    for (final request in repository.requests) {
      if (!request.result.isCompleted) {
        request.result.complete(const AssetsResponse());
      }
    }
    await bloc.close();
  });

  test(
    'asset refresh waits for the selected category and keeps existing data',
    () async {
      final loaded = bloc.stream
          .where((state) => state is AssetsLoadedState)
          .first;
      bloc.add(const GetAssetsEvent(3, null, 1, 20));
      await Future<void>.delayed(Duration.zero);
      repository.requests.single.result.complete(
        const AssetsResponse(data: [Asset(id: 7)]),
      );
      await loaded;

      var finished = false;
      final refresh = bloc
          .refresh(
            (completion) =>
                GetAssetsEvent(3, null, 1, 20, refreshCompletion: completion),
          )
          .whenComplete(() => finished = true);
      await Future<void>.delayed(Duration.zero);
      expect(repository.requests.length, 2);
      expect(repository.requests.last.category, 3);
      expect(repository.requests.last.page, 1);
      expect(bloc.state, isA<AssetsLoadedState>());
      expect(finished, isFalse);

      repository.requests.last.result.completeError(Exception('offline'));
      await refresh;
      expect(finished, isTrue);
    },
  );

  testWidgets('an empty asset tab can refresh the selected category', (
    tester,
  ) async {
    final repository = _ManagerRepository();
    final bloc = ManagerBloc(repository);
    addTearDown(bloc.close);

    await tester.pumpWidget(
      MaterialApp(
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: ScreenUtilInit(
          builder: (_, _) => Scaffold(
            body: BlocProvider.value(
              value: bloc,
              child: const ListOfAssetsWidget(
                list: [
                  AssetCategory(name: Name(en: 'All')),
                  AssetCategory(id: 3, name: Name(en: 'Electrical')),
                ],
              ),
            ),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Electrical'));
    await tester.pump();
    expect(repository.requests.single.category, 3);
    repository.requests.single.result.complete(const AssetsResponse(data: []));
    await tester.pumpAndSettle();

    final listTop = tester.getTopLeft(find.byType(ListView).last);
    final swipe = await tester.startGesture(listTop + const Offset(20, 20));
    await swipe.moveBy(const Offset(0, 32));
    await tester.pump();
    await swipe.moveBy(const Offset(0, 180));
    await tester.pump();
    await swipe.moveBy(const Offset(0, 160));
    await swipe.up();
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 250));
    await tester.pump();
    expect(repository.requests.length, 2);
    expect(repository.requests.last.category, 3);
    expect(find.byType(RefreshProgressIndicator), findsOneWidget);

    repository.requests.last.result.complete(const AssetsResponse(data: []));
    await tester.pumpAndSettle();
    expect(find.byType(RefreshProgressIndicator), findsNothing);
  });

  test(
    'a slow asset refresh cannot override a newly selected category',
    () async {
      final refresh = bloc.refresh(
        (completion) =>
            GetAssetsEvent(3, null, 1, 20, refreshCompletion: completion),
      );
      await Future<void>.delayed(Duration.zero);
      bloc.add(const GetAssetsEvent(9, null, 1, 20));
      await Future<void>.delayed(Duration.zero);

      final loaded = bloc.stream
          .where((state) => state is AssetsLoadedState)
          .first;
      repository.requests.last.result.complete(
        const AssetsResponse(data: [Asset(id: 21)]),
      );
      final current = await loaded;
      repository.requests.first.result.complete(
        const AssetsResponse(data: [Asset(id: 7)]),
      );
      await refresh;

      expect(bloc.state, current);
      expect((bloc.state as AssetsLoadedState).typeId, 9);
    },
  );
}

class _ManagerRepository implements ManagerRepository {
  final requests = <_AssetRequest>[];

  @override
  Future<AssetsResponse> getAssets(
    int? typeId,
    int? status,
    int? page,
    int? size,
  ) {
    final request = _AssetRequest(typeId, page);
    requests.add(request);
    return request.result.future;
  }

  @override
  dynamic noSuchMethod(Invocation invocation) => super.noSuchMethod(invocation);
}

class _AssetRequest {
  _AssetRequest(this.category, this.page);

  final int? category;
  final int? page;
  final result = Completer<AssetsResponse>();
}
