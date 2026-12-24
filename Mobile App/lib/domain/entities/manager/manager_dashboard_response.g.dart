// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'manager_dashboard_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

ManagerDashboardResponse _$ManagerDashboardResponseFromJson(
  Map<String, dynamic> json,
) => ManagerDashboardResponse(
  kpis: json['kpis'] == null
      ? null
      : Kpis.fromJson(json['kpis'] as Map<String, dynamic>),
  recentActivity: (json['recent_activity'] as List<dynamic>?)
      ?.map((e) => RecentActivity.fromJson(e as Map<String, dynamic>))
      .toList(),
  charts: json['charts'] == null
      ? null
      : Charts.fromJson(json['charts'] as Map<String, dynamic>),
);

Map<String, dynamic> _$ManagerDashboardResponseToJson(
  ManagerDashboardResponse instance,
) => <String, dynamic>{
  'kpis': instance.kpis,
  'recent_activity': instance.recentActivity,
  'charts': instance.charts,
};

Charts _$ChartsFromJson(Map<String, dynamic> json) => Charts(
  trends: (json['sla_compliance_trend'] as List<dynamic>?)
      ?.map((e) => SlaComplianceTrend.fromJson(e as Map<String, dynamic>))
      .toList(),
  source: json['source'] == null
      ? null
      : Source.fromJson(json['source'] as Map<String, dynamic>),
);

Map<String, dynamic> _$ChartsToJson(Charts instance) => <String, dynamic>{
  'sla_compliance_trend': instance.trends,
  'source': instance.source,
};

Kpis _$KpisFromJson(Map<String, dynamic> json) => Kpis(
  openPpmsPending: (json['open_ppms_pending'] as num?)?.toInt(),
  openCorrectivePending: (json['open_corrective_pending'] as num?)?.toInt(),
  completedPpm: (json['completed_ppm'] as num?)?.toInt(),
  completedCorrective: (json['completed_corrective'] as num?)?.toInt(),
  ppmSlaBreaches: (json['ppm_sla_breaches'] as num?)?.toInt(),
  correctiveSlaBreaches: (json['corrective_sla_breaches'] as num?)?.toInt(),
  activeAssets: (json['active_assets'] as num?)?.toInt(),
  activeUsers: (json['active_users'] as num?)?.toInt(),
);

Map<String, dynamic> _$KpisToJson(Kpis instance) => <String, dynamic>{
  'open_ppms_pending': instance.openPpmsPending,
  'open_corrective_pending': instance.openCorrectivePending,
  'completed_ppm': instance.completedPpm,
  'completed_corrective': instance.completedCorrective,
  'ppm_sla_breaches': instance.ppmSlaBreaches,
  'corrective_sla_breaches': instance.correctiveSlaBreaches,
  'active_assets': instance.activeAssets,
  'active_users': instance.activeUsers,
};

SlaComplianceTrend _$SlaComplianceTrendFromJson(Map<String, dynamic> json) =>
    SlaComplianceTrend(
      month: json['month'] as String?,
      percent: (json['percent'] as num?)?.toInt(),
      total: (json['total'] as num?)?.toInt(),
      compliant: (json['compliant'] as num?)?.toInt(),
    );

Map<String, dynamic> _$SlaComplianceTrendToJson(SlaComplianceTrend instance) =>
    <String, dynamic>{
      'month': instance.month,
      'percent': instance.percent,
      'total': instance.total,
      'compliant': instance.compliant,
    };

Source _$SourceFromJson(Map<String, dynamic> json) => Source(
  ppm: json['ppm'] == null
      ? null
      : Ppm.fromJson(json['ppm'] as Map<String, dynamic>),
  cm: json['cm'] == null
      ? null
      : Cm.fromJson(json['cm'] as Map<String, dynamic>),
);

Map<String, dynamic> _$SourceToJson(Source instance) => <String, dynamic>{
  'ppm': instance.ppm,
  'cm': instance.cm,
};

Ppm _$PpmFromJson(Map<String, dynamic> json) => Ppm(
  label: json['label'] as String?,
  count: (json['count'] as num?)?.toInt(),
  percentage: (json['percentage'] as num?)?.toInt(),
);

Map<String, dynamic> _$PpmToJson(Ppm instance) => <String, dynamic>{
  'label': instance.label,
  'count': instance.count,
  'percentage': instance.percentage,
};

Cm _$CmFromJson(Map<String, dynamic> json) => Cm(
  label: json['label'] as String?,
  count: (json['count'] as num?)?.toInt(),
  percentage: (json['percentage'] as num?)?.toInt(),
);

Map<String, dynamic> _$CmToJson(Cm instance) => <String, dynamic>{
  'label': instance.label,
  'count': instance.count,
  'percentage': instance.percentage,
};

RecentActivity _$RecentActivityFromJson(Map<String, dynamic> json) =>
    RecentActivity(
      id: (json['id'] as num?)?.toInt(),
      action: json['action'] as String?,
      title: json['title'] as String?,
      createdAt: json['created_at'] as String?,
    );

Map<String, dynamic> _$RecentActivityToJson(RecentActivity instance) =>
    <String, dynamic>{
      'id': instance.id,
      'action': instance.action,
      'title': instance.title,
      'created_at': instance.createdAt,
    };
