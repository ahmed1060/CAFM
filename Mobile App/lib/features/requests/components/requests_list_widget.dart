import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

import '../../../l10n/app_localizations.dart';
import '../bloc/list/request_list_bloc.dart';
import 'request_card.dart';

class RequestsListWidget extends StatefulWidget {
  const RequestsListWidget({super.key});

  @override
  State<RequestsListWidget> createState() => _RequestsListWidgetState();
}

class _RequestsListWidgetState extends State<RequestsListWidget> {
  final _scrollController = ScrollController();

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_loadMore);
  }

  void _loadMore() {
    final position = _scrollController.position;
    if (position.maxScrollExtent > 0 &&
        position.pixels > 0 &&
        position.pixels >= position.maxScrollExtent - 200) {
      context.read<RequestListBloc>().add(LoadMoreItems());
    }
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final bloc = context.read<RequestListBloc>();
    final l10n = AppLocalizations.of(context)!;

    return RefreshIndicator(
      onRefresh: bloc.refresh,
      child: BlocConsumer<RequestListBloc, RequestListState>(
        listenWhen: (previous, current) =>
            current.items.isNotEmpty &&
            ((current.error != null && current.error != previous.error) ||
                (current.exception != null &&
                    current.exception != previous.exception)),
        listener: (context, state) {
          ScaffoldMessenger.of(
            context,
          ).showSnackBar(SnackBar(content: Text(l10n.error_occurred)));
        },
        builder: (context, state) {
          return CustomScrollView(
            controller: _scrollController,
            physics: const AlwaysScrollableScrollPhysics(),
            slivers: [
              if (state.items.isEmpty)
                SliverFillRemaining(
                  hasScrollBody: false,
                  child: Center(child: _emptyContent(context, state)),
                )
              else
                SliverPadding(
                  padding: const EdgeInsets.all(20),
                  sliver: SliverList(
                    delegate: SliverChildBuilderDelegate(
                      (context, index) {
                        if (index < state.items.length) {
                          return RequestCard(
                            requestOrder: state.items[index],
                            onChanged: bloc.refresh,
                          );
                        }
                        return const Padding(
                          padding: EdgeInsets.all(16),
                          child: Center(child: CircularProgressIndicator()),
                        );
                      },
                      childCount:
                          state.items.length + (state.isLoadingMore ? 1 : 0),
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }

  Widget _emptyContent(BuildContext context, RequestListState state) {
    if (state.isLoading) return const CircularProgressIndicator();
    final l10n = AppLocalizations.of(context)!;
    if (state.error == null && state.exception == null) {
      return Text(l10n.no_orders_found);
    }
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          l10n.error_occurred,
          style: const TextStyle(color: AppColors.error),
        ),
        const SizedBox(height: 12),
        ElevatedButton(
          onPressed: () => context.read<RequestListBloc>().add(FetchItems()),
          child: Text(l10n.retry),
        ),
      ],
    );
  }
}
