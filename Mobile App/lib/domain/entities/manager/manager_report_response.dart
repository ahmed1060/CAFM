import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';

part 'manager_report_response.g.dart';

@JsonSerializable()
class ManagerReportResponse {
  final Kpis? kpis;
  @JsonKey(name: 'monthly_performance_trends')
  final List<MonthlyPerformanceTrends>? monthlyPerformanceTrends;
  @JsonKey(name: 'site_comparison')
  final List<SiteComparison>? siteComparison;
  @JsonKey(name: 'priority_distribution')
  final List<PriorityDistribution>? priorityDistribution;
  @JsonKey(name: 'resolution_time_distribution')
  final List<ResolutionTimeDistribution>? resolutionTimeDistribution;
  @JsonKey(name: 'service_type_performance')
  final List<ServiceTypePerformance>? serviceTypePerformance;
  // One row per department (P1-31). service_type_performance only counts
  // requests made before departments, so the report shows this list.
  @JsonKey(name: 'department_performance')
  final List<ServiceTypePerformance>? departmentPerformance;
  @JsonKey(name: 'top_technician_performance')
  final List<TopTechnicianPerformance>? topTechnicianPerformance;

  const ManagerReportResponse({
    this.kpis,
    this.monthlyPerformanceTrends,
    this.siteComparison,
    this.priorityDistribution,
    this.resolutionTimeDistribution,
    this.serviceTypePerformance,
    this.departmentPerformance,
    this.topTechnicianPerformance,
  });

  factory ManagerReportResponse.fromJson(Map<String, dynamic> json) =>
      _$ManagerReportResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$ManagerReportResponseToJson(this);
}

@JsonSerializable()
class Kpis {
  @JsonKey(name: 'total_requests')
  final int? totalRequests;
  @JsonKey(name: 'completion_rate')
  final int? completionRate;
  @JsonKey(name: 'avg_response_time_minutes')
  final int? avgResponseTimeMinutes;
  @JsonKey(name: 'sla_compliance_percent')
  final int? slaCompliancePercent;
  // P1-29: completed work with no SLA target; it is left out of slaCompliancePercent.
  @JsonKey(name: 'no_sla_count')
  final int? noSlaCount;

  const Kpis({
    this.totalRequests,
    this.completionRate,
    this.avgResponseTimeMinutes,
    this.slaCompliancePercent,
    this.noSlaCount,
  });

  factory Kpis.fromJson(Map<String, dynamic> json) =>
      _$KpisFromJson(json);

  Map<String, dynamic> toJson() => _$KpisToJson(this);
}

@JsonSerializable()
class MonthlyPerformanceTrends {
  final String? month;
  @JsonKey(name: 'ppm_count')
  final int? ppmCount;
  @JsonKey(name: 'cm_count')
  final int? cmCount;
  @JsonKey(name: 'completed_count')
  final int? completedCount;

  const MonthlyPerformanceTrends({
    this.month,
    this.ppmCount,
    this.cmCount,
    this.completedCount,
  });

  factory MonthlyPerformanceTrends.fromJson(Map<String, dynamic> json) =>
      _$MonthlyPerformanceTrendsFromJson(json);

  Map<String, dynamic> toJson() => _$MonthlyPerformanceTrendsToJson(this);
}

@JsonSerializable()
class SiteComparison {
  @JsonKey(name: 'site_id')
  final int? siteId;
  @JsonKey(name: 'site_name', fromJson: SiteName.fromJsonOrNull)
  final SiteName? siteName;
  @JsonKey(name: 'total_requests')
  final int? totalRequests;
  @JsonKey(name: 'completed_count')
  final int? completedCount;

  const SiteComparison({
    this.siteId,
    this.siteName,
    this.totalRequests,
    this.completedCount,
  });

  factory SiteComparison.fromJson(Map<String, dynamic> json) =>
      _$SiteComparisonFromJson(json);

  Map<String, dynamic> toJson() => _$SiteComparisonToJson(this);
}

@JsonSerializable()
class SiteName {
  final String? ar;
  final String? en;

  const SiteName({
    this.ar,
    this.en,
  });

  factory SiteName.fromJson(Map<String, dynamic> json) =>
      _$SiteNameFromJson(json);

  /// An empty translation comes from the server as `[]`, not null.
  static SiteName? fromJsonOrNull(Object? json) =>
      json is Map<String, dynamic> ? SiteName.fromJson(json) : null;

  Map<String, dynamic> toJson() => _$SiteNameToJson(this);
}

@JsonSerializable()
class PriorityDistribution {
  final int? priority;
  final String? label;
  final int? percent;
  final int? count;

  const PriorityDistribution({
    this.priority,
    this.label,
    this.percent,
    this.count,
  });

  factory PriorityDistribution.fromJson(Map<String, dynamic> json) =>
      _$PriorityDistributionFromJson(json);

  Map<String, dynamic> toJson() => _$PriorityDistributionToJson(this);
}

@JsonSerializable()
class ResolutionTimeDistribution {
  final String? bucket;
  @JsonKey(name: 'from_minutes')
  final int? fromMinutes;
  @JsonKey(name: 'to_minutes')
  final int? toMinutes;
  final int? count;

  const ResolutionTimeDistribution({
    this.bucket,
    this.fromMinutes,
    this.toMinutes,
    this.count,
  });

  factory ResolutionTimeDistribution.fromJson(Map<String, dynamic> json) =>
      _$ResolutionTimeDistributionFromJson(json);

  Map<String, dynamic> toJson() => _$ResolutionTimeDistributionToJson(this);
}

@JsonSerializable()
class ServiceTypePerformance {
  @JsonKey(name: 'service_type')
  final int? serviceType;
  final String? label;
  @JsonKey(name: 'total_requests')
  final int? totalRequests;
  @JsonKey(name: 'completed_count')
  final int? completedCount;
  @JsonKey(name: 'avg_resolution_minutes')
  final int? avgResolutionMinutes;
  @JsonKey(name: 'sla_compliance_percent')
  final int? slaCompliancePercent;

  const ServiceTypePerformance({
    this.serviceType,
    this.label,
    this.totalRequests,
    this.completedCount,
    this.avgResolutionMinutes,
    this.slaCompliancePercent,
  });

  factory ServiceTypePerformance.fromJson(Map<String, dynamic> json) =>
      _$ServiceTypePerformanceFromJson(json);

  Map<String, dynamic> toJson() => _$ServiceTypePerformanceToJson(this);
}

@JsonSerializable()
class TopTechnicianPerformance {
  @JsonKey(name: 'technician_id')
  final int? technicianId;
  @JsonKey(name: 'full_name')
  final String? fullName;
  @JsonKey(name: 'completed_count')
  final int? completedCount;
  @JsonKey(name: 'avg_resolution_minutes')
  final int? avgResolutionMinutes;
  @JsonKey(name: 'sla_compliance_percent')
  final int? slaCompliancePercent;

  const TopTechnicianPerformance({
    this.technicianId,
    this.fullName,
    this.completedCount,
    this.avgResolutionMinutes,
    this.slaCompliancePercent,
  });

  factory TopTechnicianPerformance.fromJson(Map<String, dynamic> json) =>
      _$TopTechnicianPerformanceFromJson(json);

  Map<String, dynamic> toJson() => _$TopTechnicianPerformanceToJson(this);
}
