import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';

part 'technician_stats.g.dart';

@JsonSerializable()
class TechnicianStats {
  @JsonKey(name: 'today_count')
  final int? todayCount;
  @JsonKey(name: 'pending_count')
  final int? pendingCount;
  @JsonKey(name: 'done_count')
  final int? doneCount;
  @JsonKey(name: 'recent_orders')
  final List<Order>? recentOrders;
  @JsonKey(name: 'can_report_incidents')
  final bool? canReportIncidents;

  const TechnicianStats({
    this.recentOrders,
    this.todayCount,
    this.pendingCount,
    this.doneCount,
    this.canReportIncidents,
  });

  factory TechnicianStats.fromJson(Map<String, dynamic> json) =>
      _$TechnicianStatsFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$TechnicianStatsToJson(this);
}
