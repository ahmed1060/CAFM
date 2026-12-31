import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:flutter/material.dart';
import 'package:json_annotation/json_annotation.dart';

import '../../../core/utils/app_constants.dart';
import '../../../l10n/app_localizations.dart';
import '../orders/order.dart' show WorkOrderDepartment;
import '../requests/request_order.dart' show RequestMedia;

part 'tasks_response.g.dart';

@JsonSerializable()
class TasksResponse {
  final String? message;
  final String? filter;
  final List<Task>? data;
  final Pagination? pagination;

  const TasksResponse({
    this.message,
    this.filter,
    this.data,
    this.pagination,
  });

  factory TasksResponse.fromJson(Map<String, dynamic> json) =>
      _$TasksResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$TasksResponseToJson(this);
}

@JsonSerializable()
class Task {
  final int? id;
  final String? code;
  final String? title;
  final String? description;
  @JsonKey(name: 'work_order_type')
  final int? workOrderType;
  final Site? site;
  final Priority? priority;
  final int? status;
  @JsonKey(name: 'status_label')
  final String? statusLabel;
  @JsonKey(name: 'assigned_to_name')
  final String? assignToName;
  final WorkOrderDepartment? department;
  final List<RequestMedia>? media;

  const Task({
    this.id,
    this.code,
    this.title,
    this.description,
    this.workOrderType,
    this.site,
    this.priority,
    this.status,
    this.statusLabel,
    this.assignToName,
    this.department,
    this.media,
  });

  factory Task.fromJson(Map<String, dynamic> json) =>
      _$TaskFromJson(json);

  Map<String, dynamic> toJson() => _$TaskToJson(this);
}

@JsonSerializable()
class Site {
  final Name? name;

  const Site({
    this.name,
  });

  factory Site.fromJson(Map<String, dynamic> json) =>
      _$SiteFromJson(json);

  Map<String, dynamic> toJson() => _$SiteToJson(this);
}

@JsonSerializable()
class Name {
  final String? ar;
  final String? en;

  const Name({
    this.ar,
    this.en,
  });

  factory Name.fromJson(Map<String, dynamic> json) =>
      _$NameFromJson(json);

  /// An empty translation comes from the server as `[]`, not null.
  static Name? fromJsonOrNull(Object? json) =>
      json is Map<String, dynamic> ? Name.fromJson(json) : null;

  Map<String, dynamic> toJson() => _$NameToJson(this);

  String getName(BuildContext context) {
    if (AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
      return ar ?? '';
    } else {
      return en ?? '';
    }
  }
}

@JsonSerializable()
class Priority {
  final int? value;
  final String? label;

  const Priority({
    this.value,
    this.label,
  });

  factory Priority.fromJson(Map<String, dynamic> json) =>
      _$PriorityFromJson(json);

  Map<String, dynamic> toJson() => _$PriorityToJson(this);
}

@JsonSerializable()
class Pagination {
  @JsonKey(name: 'current_page')
  final int? currentPage;
  @JsonKey(name: 'last_page')
  final int? lastPage;
  @JsonKey(name: 'per_page')
  final int? perPage;
  final int? total;

  const Pagination({
    this.currentPage,
    this.lastPage,
    this.perPage,
    this.total,
  });

  factory Pagination.fromJson(Map<String, dynamic> json) =>
      _$PaginationFromJson(json);

  Map<String, dynamic> toJson() => _$PaginationToJson(this);
}
