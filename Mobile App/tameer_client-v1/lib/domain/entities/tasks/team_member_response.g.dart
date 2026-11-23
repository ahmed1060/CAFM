// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'team_member_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

TeamMemberResponse _$TeamMemberResponseFromJson(Map<String, dynamic> json) =>
    TeamMemberResponse(
      message: json['message'] as String?,
      data: (json['data'] as List<dynamic>?)
          ?.map((e) => TeamMember.fromJson(e as Map<String, dynamic>))
          .toList(),
      pagination: json['pagination'] == null
          ? null
          : Pagination.fromJson(json['pagination'] as Map<String, dynamic>),
    );

Map<String, dynamic> _$TeamMemberResponseToJson(TeamMemberResponse instance) =>
    <String, dynamic>{
      'message': instance.message,
      'data': instance.data,
      'pagination': instance.pagination,
    };

TeamMember _$TeamMemberFromJson(Map<String, dynamic> json) => TeamMember(
  id: (json['id'] as num?)?.toInt(),
  fullName: json['full_name'] as String?,
  initials: json['initials'] as String?,
  title: json['title'] == null
      ? null
      : Name.fromJson(json['title'] as Map<String, dynamic>),
  site: json['site'] == null
      ? null
      : Site.fromJson(json['site'] as Map<String, dynamic>),
  status: (json['status'] as num?)?.toInt(),
  statusLabel: json['status_label'] as String?,
  activeTasksCount: (json['active_tasks_count'] as num?)?.toInt(),
);

Map<String, dynamic> _$TeamMemberToJson(TeamMember instance) =>
    <String, dynamic>{
      'id': instance.id,
      'full_name': instance.fullName,
      'initials': instance.initials,
      'title': instance.title,
      'site': instance.site,
      'status': instance.status,
      'status_label': instance.statusLabel,
      'active_tasks_count': instance.activeTasksCount,
    };

Pagination _$PaginationFromJson(Map<String, dynamic> json) => Pagination(
  currentPage: (json['current_page'] as num?)?.toInt(),
  lastPage: (json['last_page'] as num?)?.toInt(),
  perPage: (json['per_page'] as num?)?.toInt(),
  total: (json['total'] as num?)?.toInt(),
);

Map<String, dynamic> _$PaginationToJson(Pagination instance) =>
    <String, dynamic>{
      'current_page': instance.currentPage,
      'last_page': instance.lastPage,
      'per_page': instance.perPage,
      'total': instance.total,
    };
