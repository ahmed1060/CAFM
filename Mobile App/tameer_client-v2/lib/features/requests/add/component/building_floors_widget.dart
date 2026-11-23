import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';

import '../../../../l10n/app_localizations.dart';
import '../../bloc/request_bloc.dart';

class BuildingFloorsWidget extends StatefulWidget {
  final Function(Building, Floor) onSelect;
  final List<Building> buildingList;

  const BuildingFloorsWidget({
    super.key,
    required this.buildingList,
    required this.onSelect,
  });

  @override
  State<BuildingFloorsWidget> createState() => _BuildingFloorsWidgetState();
}

class _BuildingFloorsWidgetState extends State<BuildingFloorsWidget> {
  Building? selectedBuilding;
  Floor? selectedFloor;
  List<Floor> floorsList = [];

  final TextEditingController _buildingController = TextEditingController();
  final TextEditingController _floorController = TextEditingController();

  @override
  void dispose() {
    _buildingController.dispose();
    _floorController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return BlocListener<RequestBloc, RequestState>(
      listener: _listToRequestState,
      child: Row(
        children: [
          /// Buildings Dropdown
          Expanded(
            child: LayoutBuilder(
              builder: (context, constraints) {
                return DropdownMenu<Building>(
                  controller: _buildingController,
                  width: constraints.maxWidth,
                  enableFilter: true,
                  requestFocusOnTap: true,
                  initialSelection: selectedBuilding,
                  hintText: AppLocalizations.of(context)!.building,
                  dropdownMenuEntries: widget.buildingList
                      .map<DropdownMenuEntry<Building>>((building) {
                    return DropdownMenuEntry(
                      value: building,
                      label: building.name?.getName(context) ?? '',
                    );
                  }).toList(),
                  onSelected: (value) {
                    if (value == null) return;
                    setState(() {
                      selectedBuilding = value;
                      selectedFloor = null;
                      floorsList.clear();
                      _floorController.clear();
                    });
                    context.read<RequestBloc>().add(
                      GetFloorsEvent(value.id ?? 0),
                    );
                  },
                );
              },
            ),
          ),

          const SizedBox(width: 16),

          /// Floors Dropdown
          Expanded(
            child: LayoutBuilder(
              builder: (context, constraints) {
                return DropdownMenu<Floor>(
                  controller: _floorController,
                  width: constraints.maxWidth,
                  enableFilter: true,
                  requestFocusOnTap: true,
                  initialSelection: selectedFloor,
                  hintText: AppLocalizations.of(context)!.floor,
                  dropdownMenuEntries: floorsList
                      .map<DropdownMenuEntry<Floor>>((floor) {
                    return DropdownMenuEntry(
                      value: floor,
                      label: floor.name?.getName(context) ?? '',
                    );
                  }).toList(),
                  onSelected: (value) {
                    if (value == null || selectedBuilding == null) return;
                    setState(() {
                      selectedFloor = value;
                      widget.onSelect(selectedBuilding!, selectedFloor!);
                    });
                  },
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  void _listToRequestState(BuildContext context, RequestState state) {
    if (state is FloorsLoaded) {
      setState(() {
        floorsList = state.list;
      });
    }
  }
}
