import 'dart:async';

import 'package:bloc/bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:injectable/injectable.dart';

import '../../../../domain/respositories/request_repo.dart';

part 'request_list_event.dart';

part 'request_list_state.dart';

class RequestListBloc extends Bloc<RequestListEvent, RequestListState> {
  final RequestRepository requestRepo;

  RequestListBloc(this.requestRepo) : super(const RequestListState()) {
    on<FetchItems>(_onFetch);
    on<SearchItems>(_onSearch);
    on<FilterItems>(_onFilter);
    on<LoadMoreItems>(_onLoadMore);
    on<RefreshItems>(_onRefresh);
    on<ClearFilter>((event, emit) {
      emit(state.copyWith(status: null, currentPage: 1));
      add(FetchItems());
    });
  }

  Future<void> _onFetch(
    FetchItems event,
    Emitter<RequestListState> emit,
  ) async {
    emit(state.copyWith(isLoading: true, currentPage: 1));

    try {
      final response = await requestRepo.getRequests(
        1,
        state.status,
        // state.search,
      );

      emit(
        state.copyWith(
          items: response.requests ?? [],
          totalPages: response.metaData?.total,
          isLoading: false,
        ),
      );
    } on Exception catch (e) {
      emit(state.copyWith(isLoading: false, exception: e));
    } catch (e) {
      emit(state.copyWith(isLoading: false, error: e.toString()));
    }
  }

  Future<void> _onSearch(
    SearchItems event,
    Emitter<RequestListState> emit,
  ) async {
    emit(state.copyWith(search: event.query));
    add(FetchItems());
  }

  Future<void> _onFilter(
    FilterItems event,
    Emitter<RequestListState> emit,
  ) async {
    emit(state.copyWith(status: event.status));
    add(FetchItems());
  }

  Future<void> _onLoadMore(
    LoadMoreItems event,
    Emitter<RequestListState> emit,
  ) async {
    if (state.currentPage >= state.totalPages || state.isLoadingMore) return;

    emit(state.copyWith(isLoadingMore: true));

    final nextPage = state.currentPage + 1;

    try {
      final response = await requestRepo.getRequests(
        nextPage,
        //search: state.search,
        state.status,
      );

      emit(
        state.copyWith(
          items: [...state.items, ...response.requests ?? []],
          currentPage: nextPage,
          isLoadingMore: false,
        ),
      );
    } catch (e) {
      emit(state.copyWith(isLoadingMore: false));
    }
  }

  Future<void> _onRefresh(
    RefreshItems event,
    Emitter<RequestListState> emit,
  ) async {
    add(FetchItems());
  }
}
