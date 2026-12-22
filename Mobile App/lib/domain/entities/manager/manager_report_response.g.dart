// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'manager_report_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

ManagerReportResponse _$ManagerReportResponseFromJson(
  Map<String, dynamic> json,
) => ManagerReportResponse(
  kpis: json['kpis'] == null
      ? null
      : Kpis.fromJson(json['kpis'] as Map<String, dynamic>),
  monthlyPerformanceTrends:
      (json['monthly_performance_trends'] as List<dynamic>?)
          ?.map(
            (e) => MonthlyPerformanceTrends.fromJson(e as Map<String, dynamic>),
          )
          .toList(),
  siteComparison: (json['site_comparison'] as List<dynamic>?)
      ?.map((e) => SiteComparison.fromJson(e as Map<String, dynamic>))
      .toList(),
  priorityDistribution: (json['priority_distribution'] as List<dynamic>?)
      ?.map((e) => PriorityDistribution.fromJson(e as Map<String, dynamic>))
      .toList(),
  resolutionTimeDistribution:
      (json['resolution_time_distribution'] as List<dynamic>?)
          ?.map(
            (e) =>
                ResolutionTimeDistribution.fromJson(e as Map<String, dynamic>),
          )
          .toList(),
  serviceTypePerformance: (json['service_type_performance'] as List<dynamic>?)
      ?.map((e) => ServiceTypePerformance.fromJson(e as Map<String, dynamic>))
      .toList(),
  departmentPerformance: (json['department_performance'] as List<dynamic>?)
      ?.map((e) => ServiceTypePerformance.fromJson(e as Map<String, dynamic>))
      .toList(),
  topTechnicianPerformance:
      (json['top_technician_performance'] as List<dynamic>?)
          ?.map(
            (e) => TopTechnicianPerformance.fromJson(e as Map<String, dynamic>),
          )
          .toList(),
);

Map<String, dynamic> _$ManagerReportResponseToJson(
  ManagerReportResponse instance,
) => <String, dynamic>{
  'kpis': instance.kpis,
  'monthly_performance_trends': instance.monthlyPerformanceTrends,
  'site_comparison': instance.siteComparison,
  'priority_distribution': instance.priorityDistribution,
  'resolution_time_distribution': instance.resolutionTimeDistribution,
  'service_type_performance': instance.serviceTypePerformance,
  'department_performance': instance.departmentPerformance,
  'top_technician_performance': instance.topTechnicianPerformance,
};

Kpis _$KpisFromJson(Map<String, dynamic> json) => Kpis(
  totalRequests: (json['total_requests'] as num?)?.toInt(),
  completionRate: (json['completion_rate'] as num?)?.toInt(),
  avgResponseTimeMinutes: (json['avg_response_time_minutes'] as num?)?.toInt(),
  slaCompliancePercent: (json['sla_compliance_percent'] as num?)?.toInt(),
  noSlaCount: (json['no_sla_count'] as num?)?.toInt(),
);

Map<String, dynamic> _$KpisToJson(Kpis instance) => <String, dynamic>{
  'total_requests': instance.totalRequests,
  'completion_rate': instance.completionRate,
  'avg_response_time_minutes': instance.avgResponseTimeMinutes,
  'sla_compliance_percent': instance.slaCompliancePercent,
  'no_sla_count': instance.noSlaCount,
};

MonthlyPerformanceTrends _$MonthlyPerformanceTrendsFromJson(
  Map<String, dynamic> json,
) => MonthlyPerformanceTrends(
  month: json['month'] as String?,
  ppmCount: (json['ppm_count'] as num?)?.toInt(),
  cmCount: (json['cm_count'] as num?)?.toInt(),
  completedCount: (json['completed_count'] as num?)?.toInt(),
);

Map<String, dynamic> _$MonthlyPerformanceTrendsToJson(
  MonthlyPerformanceTrends instance,
) => <String, dynamic>{
  'month': instance.month,
  'ppm_count': instance.ppmCount,
  'cm_count': instance.cmCount,
  'completed_count': instance.completedCount,
};

SiteComparison _$SiteComparisonFromJson(Map<String, dynamic> json) =>
    SiteComparison(
      siteId: (json['site_id'] as num?)?.toInt(),
      siteName: json['site_name'] == null
          ? null
          : SiteName.fromJson(json['site_name'] as Map<String, dynamic>),
      totalRequests: (json['total_requests'] as num?)?.toInt(),
      completedCount: (json['completed_count'] as num?)?.toInt(),
    );

Map<String, dynamic> _$SiteComparisonToJson(SiteComparison instance) =>
    <String, dynamic>{
      'site_id': instance.siteId,
      'site_name': instance.siteName,
      'total_requests': instance.totalRequests,
      'completed_count': instance.completedCount,
    };

SiteName _$SiteNameFromJson(Map<String, dynamic> json) =>
    SiteName(ar: json['ar'] as String?, en: json['en'] as String?);

Map<String, dynamic> _$SiteNameToJson(SiteName instance) => <String, dynamic>{
  'ar': instance.ar,
  'en': instance.en,
};

PriorityDistribution _$PriorityDistributionFromJson(
  Map<String, dynamic> json,
) => PriorityDistribution(
  priority: (json['priority'] as num?)?.toInt(),
  label: json['label'] as String?,
  percent: (json['percent'] as num?)?.toInt(),
  count: (json['count'] as num?)?.toInt(),
);

Map<String, dynamic> _$PriorityDistributionToJson(
  PriorityDistribution instance,
) => <String, dynamic>{
  'priority': instance.priority,
  'label': instance.label,
  'percent': instance.percent,
  'count': instance.count,
};

ResolutionTimeDistribution _$ResolutionTimeDistributionFromJson(
  Map<String, dynamic> json,
) => ResolutionTimeDistribution(
  bucket: json['bucket'] as String?,
  fromMinutes: (json['from_minutes'] as num?)?.toInt(),
  toMinutes: (json['to_minutes'] as num?)?.toInt(),
  count: (json['count'] as num?)?.toInt(),
);

Map<String, dynamic> _$ResolutionTimeDistributionToJson(
  ResolutionTimeDistribution instance,
) => <String, dynamic>{
  'bucket': instance.bucket,
  'from_minutes': instance.fromMinutes,
  'to_minutes': instance.toMinutes,
  'count': instance.count,
};

ServiceTypePerformance _$ServiceTypePerformanceFromJson(
  Map<String, dynamic> json,
) => ServiceTypePerformance(
  serviceType: (json['service_type'] as num?)?.toInt(),
  label: json['label'] as String?,
  totalRequests: (json['total_requests'] as num?)?.toInt(),
  completedCount: (json['completed_count'] as num?)?.toInt(),
  avgResolutionMinutes: (json['avg_resolution_minutes'] as num?)?.toInt(),
  slaCompliancePercent: (json['sla_compliance_percent'] as num?)?.toInt(),
);

Map<String, dynamic> _$ServiceTypePerformanceToJson(
  ServiceTypePerformance instance,
) => <String, dynamic>{
  'service_type': instance.serviceType,
  'label': instance.label,
  'total_requests': instance.totalRequests,
  'completed_count': instance.completedCount,
  'avg_resolution_minutes': instance.avgResolutionMinutes,
  'sla_compliance_percent': instance.slaCompliancePercent,
};

TopTechnicianPerformance _$TopTechnicianPerformanceFromJson(
  Map<String, dynamic> json,
) => TopTechnicianPerformance(
  technicianId: (json['technician_id'] as num?)?.toInt(),
  fullName: json['full_name'] as String?,
  completedCount: (json['completed_count'] as num?)?.toInt(),
  avgResolutionMinutes: (json['avg_resolution_minutes'] as num?)?.toInt(),
  slaCompliancePercent: (json['sla_compliance_percent'] as num?)?.toInt(),
);

Map<String, dynamic> _$TopTechnicianPerformanceToJson(
  TopTechnicianPerformance instance,
) => <String, dynamic>{
  'technician_id': instance.technicianId,
  'full_name': instance.fullName,
  'completed_count': instance.completedCount,
  'avg_resolution_minutes': instance.avgResolutionMinutes,
  'sla_compliance_percent': instance.slaCompliancePercent,
};
