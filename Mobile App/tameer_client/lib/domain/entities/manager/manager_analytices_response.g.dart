// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'manager_analytices_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

ManagerAnalyticesResponse _$ManagerAnalyticesResponseFromJson(
  Map<String, dynamic> json,
) => ManagerAnalyticesResponse(
  message: json['message'] as String?,
  totalTasks: (json['total_tasks'] as num?)?.toInt(),
  completionRate: (json['completion_rate'] as num?)?.toInt(),
  avgResponse: json['avg_response'] as String?,
  workDistribution: json['work_distribution'] == null
      ? null
      : WorkDistribution.fromJson(
          json['work_distribution'] as Map<String, dynamic>,
        ),
);

Map<String, dynamic> _$ManagerAnalyticesResponseToJson(
  ManagerAnalyticesResponse instance,
) => <String, dynamic>{
  'message': instance.message,
  'total_tasks': instance.totalTasks,
  'completion_rate': instance.completionRate,
  'avg_response': instance.avgResponse,
  'work_distribution': instance.workDistribution,
};

WorkDistribution _$WorkDistributionFromJson(Map<String, dynamic> json) =>
    WorkDistribution(
      ppm: json['ppm'] == null
          ? null
          : Ppm.fromJson(json['ppm'] as Map<String, dynamic>),
      correctiveMaintenance: json['corrective_maintenance'] == null
          ? null
          : CorrectiveMaintenance.fromJson(
              json['corrective_maintenance'] as Map<String, dynamic>,
            ),
    );

Map<String, dynamic> _$WorkDistributionToJson(WorkDistribution instance) =>
    <String, dynamic>{
      'ppm': instance.ppm,
      'corrective_maintenance': instance.correctiveMaintenance,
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

CorrectiveMaintenance _$CorrectiveMaintenanceFromJson(
  Map<String, dynamic> json,
) => CorrectiveMaintenance(
  label: json['label'] as String?,
  count: (json['count'] as num?)?.toInt(),
  percentage: (json['percentage'] as num?)?.toInt(),
);

Map<String, dynamic> _$CorrectiveMaintenanceToJson(
  CorrectiveMaintenance instance,
) => <String, dynamic>{
  'label': instance.label,
  'count': instance.count,
  'percentage': instance.percentage,
};
