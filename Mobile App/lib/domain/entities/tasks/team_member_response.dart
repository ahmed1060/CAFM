import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';

part 'team_member_response.g.dart';

@JsonSerializable()
class TeamMemberResponse {
  final String? message;
  final List<TeamMember>? data;
  final Pagination? pagination;

  const TeamMemberResponse({
    this.message,
    this.data,
    this.pagination,
  });

  factory TeamMemberResponse.fromJson(Map<String, dynamic> json) =>
      _$TeamMemberResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$TeamMemberResponseToJson(this);
}

@JsonSerializable()
class TeamMember {
  final int? id;
  @JsonKey(name: 'full_name')
  final String? fullName;
  final String? initials;
  @JsonKey(fromJson: Name.fromJsonOrNull)
  final Name? title;
  final Site? site;
  final int? status;
  @JsonKey(name: 'status_label')
  final String? statusLabel;
  @JsonKey(name: 'active_tasks_count')
  final int? activeTasksCount;

  const TeamMember({
    this.id,
    this.fullName,
    this.initials,
    this.title,
    this.site,
    this.status,
    this.statusLabel,
    this.activeTasksCount,
  });

  factory TeamMember.fromJson(Map<String, dynamic> json) =>
      _$TeamMemberFromJson(json);

  Map<String, dynamic> toJson() => _$TeamMemberToJson(this);
}

@JsonSerializable()
class Pagination {
  @JsonKey(name: 'current_page')
  final int? currentPage;
  @JsonKey(name: 'last_page')
  final int? lastPage;
  @JsonKey(name: 'per_page')
  final int? perPage;
  final int? total;

  const Pagination({
    this.currentPage,
    this.lastPage,
    this.perPage,
    this.total,
  });

  factory Pagination.fromJson(Map<String, dynamic> json) =>
      _$PaginationFromJson(json);

  Map<String, dynamic> toJson() => _$PaginationToJson(this);
}
