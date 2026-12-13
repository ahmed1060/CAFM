import 'dart:async';

import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';

import '../../../../domain/respositories/request_repo.dart';

part 'request_list_event.dart';
part 'request_list_state.dart';

class RequestListBloc extends Bloc<RequestListEvent, RequestListState> {
  final RequestRepository requestRepo;
  Future<void>? _firstPageRead;
  int? _firstPageStatus;
  int _listGeneration = 0;

  RequestListBloc(this.requestRepo) : super(const RequestListState()) {
    on<FetchItems>((event, emit) => _loadFirstPage(emit));
    on<SearchItems>((event, emit) {
      emit(state.copyWith(search: event.query));
      return _loadFirstPage(emit);
    });
    on<FilterItems>((event, emit) {
      emit(state.copyWith(status: event.status));
      return _loadFirstPage(emit);
    });
    on<ClearFilter>((event, emit) {
      emit(state.copyWith(clearStatus: true));
      return _loadFirstPage(emit);
    });
    on<RefreshItems>((event, emit) async {
      try {
        await _loadFirstPage(emit);
      } finally {
        event.completion?.complete();
      }
    });
    on<LoadMoreItems>(_onLoadMore);
  }

  Future<void> refresh() {
    if (isClosed) return Future.value();
    final completion = Completer<void>();
    add(RefreshItems(completion: completion));
    return completion.future;
  }

  Future<void> _loadFirstPage(Emitter<RequestListState> emit) {
    final status = state.status;
    final pending = _firstPageRead;
    if (pending != null && _firstPageStatus == status) return pending;

    _firstPageStatus = status;
    final generation = ++_listGeneration;
    return _firstPageRead = _fetchFirstPage(emit, status, generation)
        .whenComplete(() {
          if (generation == _listGeneration) _firstPageRead = null;
        });
  }

  Future<void> _fetchFirstPage(
    Emitter<RequestListState> emit,
    int? status,
    int generation,
  ) async {
    // Retain the displayed list and its page until the replacement arrives.
    emit(
      state.copyWith(isLoading: true, isLoadingMore: false, clearErrors: true),
    );
    try {
      final response = await requestRepo.getRequests(1, status);
      if (generation != _listGeneration || emit.isDone) return;

      emit(
        state.copyWith(
          items: response.requests ?? [],
          currentPage: 1,
          totalPages: response.metaData?.lastPage ?? 1,
          isLoading: false,
        ),
      );
    } on Exception catch (error) {
      if (generation == _listGeneration && !emit.isDone) {
        emit(state.copyWith(isLoading: false, exception: error));
      }
    } catch (error) {
      if (generation == _listGeneration && !emit.isDone) {
        emit(state.copyWith(isLoading: false, error: error.toString()));
      }
    }
  }

  Future<void> _onLoadMore(
    LoadMoreItems event,
    Emitter<RequestListState> emit,
  ) async {
    if (state.isLoading ||
        state.isLoadingMore ||
        state.currentPage >= state.totalPages) {
      return;
    }

    final generation = _listGeneration;
    final nextPage = state.currentPage + 1;
    final status = state.status;
    emit(state.copyWith(isLoadingMore: true));

    try {
      final response = await requestRepo.getRequests(nextPage, status);
      if (generation != _listGeneration || emit.isDone) return;
      emit(
        state.copyWith(
          items: [...state.items, ...response.requests ?? []],
          currentPage: nextPage,
          isLoadingMore: false,
        ),
      );
    } catch (_) {
      if (generation == _listGeneration && !emit.isDone) {
        emit(state.copyWith(isLoadingMore: false));
      }
    }
  }
}
