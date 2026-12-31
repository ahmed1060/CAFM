import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';

part 'manager_analytices_response.g.dart';

@JsonSerializable()
class ManagerAnalyticesResponse {
  @JsonKey(name: 'message')
  final String? message;
  @JsonKey(name: 'total_tasks')
  final int? totalTasks;
  @JsonKey(name: 'completion_rate')
  final int? completionRate;
  @JsonKey(name: 'avg_response')
  final String? avgResponse;
  @JsonKey(name: 'work_distribution')
  final WorkDistribution? workDistribution;

  const ManagerAnalyticesResponse({
    this.message,
    this.totalTasks,
    this.completionRate,
    this.avgResponse,
    this.workDistribution,
  });

  factory ManagerAnalyticesResponse.fromJson(Map<String, dynamic> json) =>
      _$ManagerAnalyticesResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$ManagerAnalyticesResponseToJson(this);
}

@JsonSerializable()
class WorkDistribution {
  final Ppm? ppm;
  @JsonKey(name: 'corrective_maintenance')
  final CorrectiveMaintenance? correctiveMaintenance;

  const WorkDistribution({
    this.ppm,
    this.correctiveMaintenance,
  });

  factory WorkDistribution.fromJson(Map<String, dynamic> json) =>
      _$WorkDistributionFromJson(json);

  Map<String, dynamic> toJson() => _$WorkDistributionToJson(this);
}

@JsonSerializable()
class Ppm {
  final String? label;
  final int? count;
  final int? percentage;

  const Ppm({
    this.label,
    this.count,
    this.percentage,
  });

  factory Ppm.fromJson(Map<String, dynamic> json) =>
      _$PpmFromJson(json);

  Map<String, dynamic> toJson() => _$PpmToJson(this);
}

@JsonSerializable()
class CorrectiveMaintenance {
  final String? label;
  final int? count;
  final int? percentage;

  const CorrectiveMaintenance({
    this.label,
    this.count,
    this.percentage,
  });

  factory CorrectiveMaintenance.fromJson(Map<String, dynamic> json) =>
      _$CorrectiveMaintenanceFromJson(json);

  Map<String, dynamic> toJson() => _$CorrectiveMaintenanceToJson(this);
}
