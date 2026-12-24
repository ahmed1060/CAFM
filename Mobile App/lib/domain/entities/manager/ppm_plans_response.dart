import 'package:json_annotation/json_annotation.dart';

import '../orders/order.dart';

part 'ppm_plans_response.g.dart';

@JsonSerializable()
class PpmPlansResponse {
  @JsonKey(name: 'message')
  final String? message;
  final List<PpmPlan>? data;

  const PpmPlansResponse({
    this.message,
    this.data,
  });

  factory PpmPlansResponse.fromJson(Map<String, dynamic> json) =>
      _$PpmPlansResponseFromJson(json);

  Map<String, dynamic> toJson() => _$PpmPlansResponseToJson(this);
}

@JsonSerializable()
class PpmPlan {
  final int? id;
  @JsonKey(name: 'plan_number')
  final String? planNumber;
  final Name? name;
  final int? frequency;
  final int? status;
  @JsonKey(name: 'next_due')
  final String? nextDue;
  final Completion? completion;
  @JsonKey(name: 'estimated_duration')
  final int? estimatedDuration;
  @JsonKey(fromJson: Name.fromJsonOrNull)
  final Name? description;
  @JsonKey(name: 'site_id')
  final int? siteId;
  final Site? site;
  final List<Assets>? assets;
  final WorkOrderDepartment? department;

  const PpmPlan({
    this.id,
    this.planNumber,
    this.name,
    this.frequency,
    this.status,
    this.nextDue,
    this.completion,
    this.estimatedDuration,
    this.description,
    this.siteId,
    this.site,
    this.assets,
    this.department,
  });

  factory PpmPlan.fromJson(Map<String, dynamic> json) =>
      _$PpmPlanFromJson(json);

  Map<String, dynamic> toJson() => _$PpmPlanToJson(this);
}

@JsonSerializable()
class Completion {
  @JsonKey(name: 'completed_tasks')
  final int? completedTasks;
  @JsonKey(name: 'total_tasks')
  final int? totalTasks;
  final int? percentage;

  const Completion({
    this.completedTasks,
    this.totalTasks,
    this.percentage,
  });

  factory Completion.fromJson(Map<String, dynamic> json) =>
      _$CompletionFromJson(json);

  Map<String, dynamic> toJson() => _$CompletionToJson(this);
}


@JsonSerializable()
class Site {
  final int? id;
  @JsonKey(name: 'site_code')
  final String? siteCode;
  @JsonKey(name: 'company_id')
  final int? companyId;
  final Name? name;
  @JsonKey(name: 'client_name', fromJson: Name.fromJsonOrNull)
  final Name? clientName;

  const Site({
    this.id,
    this.siteCode,
    this.companyId,
    this.name,
    this.clientName,
  });

  factory Site.fromJson(Map<String, dynamic> json) =>
      _$SiteFromJson(json);

  Map<String, dynamic> toJson() => _$SiteToJson(this);
}


@JsonSerializable()
class Assets {
  final int? id;
  @JsonKey(name: 'serial_number')
  final String? serialNumber;
  final Name? name;

  const Assets({
    this.id,
    this.serialNumber,
    this.name,
  });

  factory Assets.fromJson(Map<String, dynamic> json) =>
      _$AssetsFromJson(json);

  Map<String, dynamic> toJson() => _$AssetsToJson(this);
}
