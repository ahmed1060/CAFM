part of 'request_list_bloc.dart';

abstract class RequestListEvent extends Equatable {
  const RequestListEvent();
}

class FetchItems extends RequestListEvent {
  @override
  List<Object?> get props => [];
}

class SearchItems extends RequestListEvent {
  final String query;

  const SearchItems(this.query);

  @override
  List<Object?> get props => [query];
}

class FilterItems extends RequestListEvent {
  final int status;

  const FilterItems(this.status);

  @override
  List<Object?> get props => [status];
}

class LoadMoreItems extends RequestListEvent {
  @override
  List<Object?> get props => [];
}

class RefreshItems extends RequestListEvent {
  @override
  List<Object?> get props => [];
}
class ClearFilter extends RequestListEvent {
  @override
  List<Object?> get props => [];
}