// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'security_overview_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

SecurityOverviewResponse _$SecurityOverviewResponseFromJson(
  Map<String, dynamic> json,
) => SecurityOverviewResponse(
  twoFactor: json['two_factor'] == null
      ? null
      : TowFactor.fromJson(json['two_factor'] as Map<String, dynamic>),
  accountCredentials: json['account_credentials'] == null
      ? null
      : AccountCredentials.fromJson(
          json['account_credentials'] as Map<String, dynamic>,
        ),
  activeSessions: (json['active_sessions'] as List<dynamic>?)
      ?.map((e) => ActiveSessions.fromJson(e as Map<String, dynamic>))
      .toList(),
  profile: json['profile'] == null
      ? null
      : User.fromJson(json['profile'] as Map<String, dynamic>),
  message: json['message'] as String?,
);

Map<String, dynamic> _$SecurityOverviewResponseToJson(
  SecurityOverviewResponse instance,
) => <String, dynamic>{
  'two_factor': instance.twoFactor,
  'account_credentials': instance.accountCredentials,
  'active_sessions': instance.activeSessions,
  'profile': instance.profile,
  'message': instance.message,
};


TowFactor _$TowFactorFromJson(Map<String, dynamic> json) => TowFactor(
  enabled: json['enabled'] as bool?,
  verified: json['verified'] as bool?,
);

Map<String, dynamic> _$TowFactorToJson(TowFactor instance) => <String, dynamic>{
  'enabled': instance.enabled,
  'verified': instance.verified,
};

AccountCredentials _$AccountCredentialsFromJson(Map<String, dynamic> json) =>
    AccountCredentials(
      email: json['email'] as String?,
      phone: json['phone'] as String?,
    );

Map<String, dynamic> _$AccountCredentialsToJson(AccountCredentials instance) =>
    <String, dynamic>{'email': instance.email, 'phone': instance.phone};

ActiveSessions _$ActiveSessionsFromJson(Map<String, dynamic> json) =>
    ActiveSessions(
      tokenId: (json['token_id'] as num?)?.toInt(),
      deviceName: json['device_name'] as String?,
      lastActiveAt: json['last_active_at'] as String?,
      isCurrent: json['is_current'] as bool?,
    );

Map<String, dynamic> _$ActiveSessionsToJson(ActiveSessions instance) =>
    <String, dynamic>{
      'token_id': instance.tokenId,
      'device_name': instance.deviceName,
      'last_active_at': instance.lastActiveAt,
      'is_current': instance.isCurrent,
    };
