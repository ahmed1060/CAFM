part of 'request_list_bloc.dart';

class RequestListState extends Equatable {
  final List items;
  final bool isLoading;
  final bool isLoadingMore;
  final String? search;
  final int? status;
  final int currentPage;
  final int totalPages;
  final String? error;
  final Exception? exception;

  const RequestListState({
    this.items = const [],
    this.isLoading = false,
    this.isLoadingMore = false,
    this.search,
    this.status,
    this.currentPage = 1,
    this.totalPages = 1,
    this.error,
    this.exception,
  });

  RequestListState copyWith({
    List? items,
    bool? isLoading,
    bool? isLoadingMore,
    String? search,
    int? status,
    int? currentPage,
    int? totalPages,
    String? error,
    Exception? exception,
    bool clearStatus = false,
    bool clearErrors = false,
  }) {
    return RequestListState(
      items: items ?? this.items,
      isLoading: isLoading ?? this.isLoading,
      isLoadingMore: isLoadingMore ?? this.isLoadingMore,
      search: search ?? this.search,
      status: clearStatus ? null : status ?? this.status,
      currentPage: currentPage ?? this.currentPage,
      totalPages: totalPages ?? this.totalPages,
      error: error,
      exception: exception,
    );
  }

  @override
  List<Object?> get props => [
    items,
    isLoading,
    isLoadingMore,
    search,
    status,
    currentPage,
    totalPages,
    error,
    exception,
  ];
}
