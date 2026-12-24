import 'package:flutter/material.dart';
import 'package:json_annotation/json_annotation.dart';

import '../../../core/utils/app_constants.dart';
import '../../../l10n/app_localizations.dart';

part 'order_check_list.g.dart';

@JsonSerializable(explicitToJson: true)
class OrderCheckList {
  final int? id;
  final Name? name;
  final int? frequency;
  final String? duration;
  @JsonKey(name: 'safety_notes')
  final String? safetyNotes;
  final dynamic description;
  final Category? category;
  @JsonKey(name: 'maintenance_tasks')
  final List<MaintenanceTasks>? maintenanceTasks;
  @JsonKey(name: 'maintenance_tasks_count')
  final int? maintenanceTasksCount;
  @JsonKey(name: 'tasks_count')
  final int? tasksCount;

  const OrderCheckList({
    this.id,
    this.name,
    this.frequency,
    this.duration,
    this.safetyNotes,
    this.description,
    this.category,
    this.maintenanceTasks,
    this.maintenanceTasksCount,
    this.tasksCount,
  });

  factory OrderCheckList.fromJson(Map<String, dynamic> json) =>
      _$OrderCheckListFromJson(json);

  Map<String, dynamic> toJson() => _$OrderCheckListToJson(this);
}

@JsonSerializable()
class Name {
  final String? ar;
  final String? en;

  const Name({this.ar, this.en});

  factory Name.fromJson(Map<String, dynamic> json) => _$NameFromJson(json);

  Map<String, dynamic> toJson() => _$NameToJson(this);

  String getName(BuildContext context) {
    if (AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
      return ar ?? '';
    } else {
      return en ?? '';
    }
  }
}

@JsonSerializable(explicitToJson: true)
class Category {
  final int? id;
  final Name? name;
  final String? code;

  const Category({
    this.id,
    this.name,
    this.code,
  });

  factory Category.fromJson(Map<String, dynamic> json) =>
      _$CategoryFromJson(json);

  Map<String, dynamic> toJson() => _$CategoryToJson(this);
}

@JsonSerializable(explicitToJson: true)
class MaintenanceTasks {
  final int? id;
  @JsonKey(name: 'checklist_id')
  final int? checklistId;
  final Name? name;
  final String? description;
  final bool? required;
  // The server has sent both 0/1 and false/true.
  @JsonKey(fromJson: MaintenanceTasks.flag)
  final int? completed;
  final int? order;

  const MaintenanceTasks({
    this.id,
    this.checklistId,
    this.name,
    this.description,
    this.required,
    this.completed,
    this.order,
  });

  factory MaintenanceTasks.fromJson(Map<String, dynamic> json) =>
      _$MaintenanceTasksFromJson(json);

  static int? flag(Object? value) => switch (value) {
    final bool done => done ? 1 : 0,
    final num done => done.toInt(),
    _ => null,
  };

  Map<String, dynamic> toJson() => _$MaintenanceTasksToJson(this);
}
