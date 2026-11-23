import 'package:json_annotation/json_annotation.dart';

import 'login_response.dart';

part 'profile_response.g.dart';

@JsonSerializable()
class ProfileResponse {
  final User? data;
  @JsonKey(name: 'technician_dashboard')
  final TechnicianDashboard? technicianDashboard;

  const ProfileResponse({
    this.data,
    this.technicianDashboard,
  });

  factory ProfileResponse.fromJson(Map<String, dynamic> json) =>
      _$ProfileResponseFromJson(json);

  Map<String, dynamic> toJson() => _$ProfileResponseToJson(this);
}

@JsonSerializable()
class TechnicianDashboard {
  @JsonKey(name: 'this_month')
  final ThisMonth? thisMonth;

  const TechnicianDashboard({
    this.thisMonth,
  });

  factory TechnicianDashboard.fromJson(Map<String, dynamic> json) =>
      _$TechnicianDashboardFromJson(json);

  Map<String, dynamic> toJson() => _$TechnicianDashboardToJson(this);
}

@JsonSerializable()
class ThisMonth {
  @JsonKey(name: 'total_tasks')
  final int? totalTasks;
  final int? completed;
  @JsonKey(name: 'avg_time_hours')
  final int? avgTimeHours;
  @JsonKey(name: 'in_progress')
  final int? inProgress;

  const ThisMonth({
    this.totalTasks,
    this.completed,
    this.avgTimeHours,
    this.inProgress,
  });

  factory ThisMonth.fromJson(Map<String, dynamic> json) =>
      _$ThisMonthFromJson(json);

  Map<String, dynamic> toJson() => _$ThisMonthToJson(this);
}
