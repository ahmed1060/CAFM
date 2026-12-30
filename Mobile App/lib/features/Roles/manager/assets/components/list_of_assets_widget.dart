import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/domain/entities/manager/assets_categories_reponse.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../general_components/app_filter_chip.dart';
import '../../bloc/manager_bloc.dart';
import 'asset_card.dart';

class ListOfAssetsWidget extends StatefulWidget {
  final List<AssetCategory> list;
  const ListOfAssetsWidget({super.key, required this.list});

  @override
  State<ListOfAssetsWidget> createState() => _ListOfAssetsWidgetState();
}

class _ListOfAssetsWidgetState extends State<ListOfAssetsWidget> {
  int selectedTab = 0;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        // const Divider(color: AppColors.gray200),
        /// Tabs
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: SizedBox(
            height: 40,
            child: ListView.builder(
              itemCount: widget.list.length,
              scrollDirection: Axis.horizontal,
              itemBuilder: (context, index) {
                return Padding(
                  padding: const EdgeInsets.only(right: 10),
                  child: AppFilterChip(
                    label: widget.list[index].name?.getName(context) ?? '',
                    isSelected: selectedTab == index,
                    onTap: () {
                      if (index == selectedTab) return;
                      setState(() => selectedTab = index);
                      context.read<ManagerBloc>().add(_assetsEvent());
                    },
                  ),
                );
              },
            ),
          ),
        ),

        /// Orders List
        Expanded(child: _buildList(context)),
      ],
    );
  }

  GetAssetsEvent _assetsEvent({Completer<void>? completion}) => GetAssetsEvent(
    widget.list[selectedTab].id,
    null,
    1,
    20,
    refreshCompletion: completion,
  );

  Widget _buildList(BuildContext context) {
    return RefreshIndicator(
      onRefresh: () => context.read<ManagerBloc>().refresh(
        (completion) => _assetsEvent(completion: completion),
      ),
      child: BlocBuilder<ManagerBloc, ManagerState>(
        buildWhen: (_, current) => current is AssetsLoadedState,
        builder: (context, state) {
          if (state is! AssetsLoadedState ||
              state.typeId != widget.list[selectedTab].id) {
            return ListView(physics: const AlwaysScrollableScrollPhysics());
          }
          if (state.list.isEmpty) {
            // Still a list, so it can be pulled to refresh.
            return ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(16, 80, 16, 16),
              children: [
                Text(
                  AppLocalizations.of(context)!.noAssetsInCategory,
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: AppColors.textSecondary),
                ),
              ],
            );
          }
          return ListView.builder(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            itemCount: state.list.length,
            itemBuilder: (_, index) => AsssetCard(asset: state.list[index]),
          );
        },
      ),
    );
  }
}
