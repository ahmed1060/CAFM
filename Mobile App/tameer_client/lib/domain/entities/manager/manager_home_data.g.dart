// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'manager_home_data.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

ManagerHomeData _$ManagerHomeDataFromJson(Map<String, dynamic> json) =>
    ManagerHomeData(
      message: json['message'] as String?,
      totalAssets: (json['total_assets'] as num?)?.toInt(),
      activePpms: (json['active_ppms'] as num?)?.toInt(),
      thisMonth: (json['this_month'] as num?)?.toInt(),
      pending: (json['pending'] as num?)?.toInt(),
      recentActivity: (json['recent_activity'] as List<dynamic>?)
          ?.map((e) => RecentActivity.fromJson(e as Map<String, dynamic>))
          .toList(),
    );

Map<String, dynamic> _$ManagerHomeDataToJson(ManagerHomeData instance) =>
    <String, dynamic>{
      'message': instance.message,
      'total_assets': instance.totalAssets,
      'active_ppms': instance.activePpms,
      'this_month': instance.thisMonth,
      'pending': instance.pending,
      'recent_activity': instance.recentActivity,
    };

RecentActivity _$RecentActivityFromJson(Map<String, dynamic> json) =>
    RecentActivity(
      id: (json['id'] as num?)?.toInt(),
      action: json['action'] as String?,
      title: json['title'] as String?,
      detail: json['detail'] as String?,
      createdAt: json['created_at'] as String?,
    );

Map<String, dynamic> _$RecentActivityToJson(RecentActivity instance) =>
    <String, dynamic>{
      'id': instance.id,
      'action': instance.action,
      'title': instance.title,
      'detail': instance.detail,
      'created_at': instance.createdAt,
    };
