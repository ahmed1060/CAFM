import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/entities/requests/requests_response.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/requests/bloc/list/request_list_bloc.dart';

void main() {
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
