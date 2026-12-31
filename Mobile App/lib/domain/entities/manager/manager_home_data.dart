import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';

part 'manager_home_data.g.dart';

@JsonSerializable()
class ManagerHomeData {
  @JsonKey(name: 'message')
  final String? message;
  @JsonKey(name: 'total_assets')
  final int? totalAssets;
  @JsonKey(name: 'active_ppms')
  final int? activePpms;
  @JsonKey(name: 'this_month')
  final int? thisMonth;
  final int? pending;
  @JsonKey(name: 'recent_activity')
  final List<RecentActivity>? recentActivity;

  const ManagerHomeData({
    this.message,
    this.totalAssets,
    this.activePpms,
    this.thisMonth,
    this.pending,
    this.recentActivity,
  });

  factory ManagerHomeData.fromJson(Map<String, dynamic> json) =>
      _$ManagerHomeDataFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$ManagerHomeDataToJson(this);
}

@JsonSerializable()
class RecentActivity {
  final int? id;
  final String? action;
  final String? title;
  final String? detail;
  @JsonKey(name: 'created_at')
  final String? createdAt;

  const RecentActivity({
    this.id,
    this.action,
    this.title,
    this.detail,
    this.createdAt,
  });

  factory RecentActivity.fromJson(Map<String, dynamic> json) =>
      _$RecentActivityFromJson(json);

  Map<String, dynamic> toJson() => _$RecentActivityToJson(this);
}
