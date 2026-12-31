import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';

import '../orders/order.dart';

part 'manager_dashboard_response.g.dart';

@JsonSerializable()
class ManagerDashboardResponse {
  final Kpis? kpis;
  @JsonKey(name: 'recent_activity')
  final List<RecentActivity>? recentActivity;
  final Charts? charts;

  const ManagerDashboardResponse({
    this.kpis,
    this.recentActivity,
    this.charts,
  });

  factory ManagerDashboardResponse.fromJson(Map<String, dynamic> json) =>
      _$ManagerDashboardResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$ManagerDashboardResponseToJson(this);
}

@JsonSerializable()
class Charts {
  @JsonKey(name: 'sla_compliance_trend')
  final List<SlaComplianceTrend>? trends;
  @JsonKey(name: 'source')
  final Source? source;

  const Charts({
    this.trends,
    this.source,
  });

  factory Charts.fromJson(Map<String, dynamic> json) =>
      _$ChartsFromJson(json);

  Map<String, dynamic> toJson() => _$ChartsToJson(this);
}

@JsonSerializable()
class Kpis {
  @JsonKey(name: 'open_ppms_pending')
  final int? openPpmsPending;
  @JsonKey(name: 'open_corrective_pending')
  final int? openCorrectivePending;
  // The server counts PPM and corrective apart, for this month by default.
  @JsonKey(name: 'completed_ppm')
  final int? completedPpm;
  @JsonKey(name: 'completed_corrective')
  final int? completedCorrective;
  @JsonKey(name: 'ppm_sla_breaches')
  final int? ppmSlaBreaches;
  @JsonKey(name: 'corrective_sla_breaches')
  final int? correctiveSlaBreaches;
  @JsonKey(name: 'active_assets')
  final int? activeAssets;
  @JsonKey(name: 'active_users')
  final int? activeUsers;

  const Kpis({
    this.openPpmsPending,
    this.openCorrectivePending,
    this.completedPpm,
    this.completedCorrective,
    this.ppmSlaBreaches,
    this.correctiveSlaBreaches,
    this.activeAssets,
    this.activeUsers,
  });

  /// Open work: PPMs and corrective requests, the same pair as the web dashboard's open cards.
  int? get pending => _sum(openPpmsPending, openCorrectivePending);

  int? get completedThisMonth => _sum(completedPpm, completedCorrective);

  int? get slaBreaches => _sum(ppmSlaBreaches, correctiveSlaBreaches);

  static int? _sum(int? a, int? b) => a == null && b == null ? null : (a ?? 0) + (b ?? 0);

  factory Kpis.fromJson(Map<String, dynamic> json) =>
      _$KpisFromJson(json);

  Map<String, dynamic> toJson() => _$KpisToJson(this);
}

@JsonSerializable()
class SlaComplianceTrend {
  final String? month;
  final int? percent;
  final int? total;
  final int? compliant;

  const SlaComplianceTrend({
    this.month,
    this.percent,
    this.total,
    this.compliant,
  });

  factory SlaComplianceTrend.fromJson(Map<String, dynamic> json) =>
      _$SlaComplianceTrendFromJson(json);

  Map<String, dynamic> toJson() => _$SlaComplianceTrendToJson(this);
}

@JsonSerializable()
class Source {
  final Ppm? ppm;
  final Cm? cm;

  const Source({
    this.ppm,
    this.cm,
  });

  factory Source.fromJson(Map<String, dynamic> json) =>
      _$SourceFromJson(json);

  Map<String, dynamic> toJson() => _$SourceToJson(this);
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
class Cm {
  final String? label;
  final int? count;
  final int? percentage;

  const Cm({
    this.label,
    this.count,
    this.percentage,
  });

  factory Cm.fromJson(Map<String, dynamic> json) =>
      _$CmFromJson(json);

  Map<String, dynamic> toJson() => _$CmToJson(this);
}


@JsonSerializable()
class RecentActivity {
  final int? id;
  final String? action;
  final String? title;
  @JsonKey(name: 'created_at')
  final String? createdAt;

  const RecentActivity({
    this.id,
    this.action,
    this.title,
    this.createdAt,
  });

  factory RecentActivity.fromJson(Map<String, dynamic> json) =>
      _$RecentActivityFromJson(json);

  Map<String, dynamic> toJson() => _$RecentActivityToJson(this);
}
