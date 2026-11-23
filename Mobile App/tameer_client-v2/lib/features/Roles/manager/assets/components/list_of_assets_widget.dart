import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/manager/assets_categories_reponse.dart';

import '../../../../general_components/app_filter_chip.dart';
import '../../bloc/manager_bloc.dart';
import 'asset_card.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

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
                      setState(() {
                        selectedTab = index;
                        context.read<ManagerBloc>().add(
                          GetAssetsEvent(widget.list[selectedTab].id, null, 1, 20),
                        );
                      });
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

  Widget _buildList(BuildContext context) {
    return BlocBuilder<ManagerBloc, ManagerState>(
      builder: (context, state) {
        if (state is AssetsLoadedState) {
          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: state.list.length,
            itemBuilder: (ctx, index) {
              return AsssetCard(
               asset: state.list[index],
              );
            },
          );
        } else {
          return const SizedBox.shrink();
        }
      },
    );
  }

}
