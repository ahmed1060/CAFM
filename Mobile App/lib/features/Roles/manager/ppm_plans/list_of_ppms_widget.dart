import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/features/Roles/manager/ppm_plans/ppm_plans_card.dart';

import '../../../general_components/app_filter_chip.dart';
import '../bloc/manager_bloc.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

class ListOfPpmsWidget extends StatefulWidget {
  final List<String> tabs;

  const ListOfPpmsWidget({super.key, required this.tabs});

  @override
  State<ListOfPpmsWidget> createState() => _ListOfPpmsWidgetState();
}

class _ListOfPpmsWidgetState extends State<ListOfPpmsWidget> {
  int selectedTab = 0;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        const Divider(color: AppColors.gray200),

        /// Tabs
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: SizedBox(
            height: 40,
            child: ListView.builder(
              itemCount: widget.tabs.length,
              scrollDirection: Axis.horizontal,
              itemBuilder: (context, index) {
                return Padding(
                  padding: const EdgeInsets.only(right: 10),
                  child: AppFilterChip(
                    label: widget.tabs[index],
                    isSelected: selectedTab == index,
                    onTap: () {
                      setState(() {
                        selectedTab = index;
                        if (index == 0) {
                          context.read<ManagerBloc>().add(
                            const GetPpmPlansEvent(null),
                          );
                        } else if (index == 1) {
                          context.read<ManagerBloc>().add(
                            const GetPpmPlansEvent("due_this_week"),
                          );
                        } else {
                          context.read<ManagerBloc>().add(
                            const GetPpmPlansEvent("upcoming"),
                          );
                        }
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
        if (state is PpmPlansLoadedState) {
          return ListView.builder(
            padding: const EdgeInsets.all(16),
            itemCount: state.list.length,
            itemBuilder: (ctx, index) {
              return PPMCard(
                ppmPlan: state.list[index],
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
