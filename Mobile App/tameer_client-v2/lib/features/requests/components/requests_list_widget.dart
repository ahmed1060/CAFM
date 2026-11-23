import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../../domain/entities/requests/request_order.dart';
import '../../../l10n/app_localizations.dart';
import '../bloc/list/request_list_bloc.dart';
import 'request_card.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class RequestsListWidget extends StatefulWidget {
  const RequestsListWidget({super.key});

  @override
  State<RequestsListWidget> createState() => _RequestsListWidgetState();
}

class _RequestsListWidgetState extends State<RequestsListWidget> {
  final scrollController = ScrollController();

  @override
  Widget build(BuildContext context) {
    context.read<RequestListBloc>().add(FetchItems());

    final scrollController = ScrollController();

    scrollController.addListener(() {
      if (scrollController.position.pixels >=
          scrollController.position.maxScrollExtent - 200) {
        context.read<RequestListBloc>().add(LoadMoreItems());
      }
    });
    return BlocBuilder<RequestListBloc, RequestListState>(
      builder: (context, state) {
        // 🔄 Loading First Time
        if (state.isLoading && state.items.isEmpty) {
          return const Center(child: CircularProgressIndicator());
        }

        // ❌ Error State
        if (state.error != null && state.items.isEmpty) {
          return Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(state.error!, style: TextStyle(color: AppColors.error)),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () {
                    context.read<RequestListBloc>().add(FetchItems());
                  },
                  child: Text(AppLocalizations.of(context)!.retry),
                ),
              ],
            ),
          );
        }

        // 📭 Empty State
        if (state.items.isEmpty) {
          return Center(child: Text(AppLocalizations.of(context)!.no_orders_found));
        }

        // ✅ Normal List
        return RefreshIndicator(
          onRefresh: () async {
            context.read<RequestListBloc>().add(RefreshItems());
          },
          child: ListView.builder(
            controller: scrollController,
            padding: const EdgeInsets.all(20),
            itemCount: state.items.length + (state.isLoadingMore ? 1 : 0),
            itemBuilder: (context, index) {
              if (index < state.items.length) {
                final item = state.items[index];
                return RequestCard(requestOrder: item);
              } else {
                return const Padding(
                  padding: EdgeInsets.all(16),
                  child: Center(child: CircularProgressIndicator()),
                );
              }
            },
          ),
        );
      },
    );
  }
}
