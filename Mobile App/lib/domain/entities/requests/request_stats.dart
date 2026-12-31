import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';

part 'request_stats.g.dart';

@JsonSerializable()
class RequestStats {
  final int? total;
  final int? submitted;
  final int? assigned;
  @JsonKey(name: 'in_progress')
  final int? inProgress;
  @JsonKey(name: 'on_hold')
  final int? onHold;
  @JsonKey(name: 'pending_review')
  final int? pendingReview;
  final int? closed;
  final int? completed;
  final int? overdue;
  @JsonKey(name: "latest_work_orders")
  final List<RequestOrder>? list;

  const RequestStats({
    this.total,
    this.submitted,
    this.assigned,
    this.inProgress,
    this.onHold,
    this.pendingReview,
    this.closed,
    this.completed,
    this.overdue,
    this.list,
  });

  factory RequestStats.fromJson(Map<String, dynamic> json) =>
      _$RequestStatsFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$RequestStatsToJson(this);
}
