import 'package:tameer_client/core/utils/api_reply.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/core/utils/enums.dart';

import 'login_response.dart';

part 'security_overview_response.g.dart';

@JsonSerializable()
class SecurityOverviewResponse {
  @JsonKey(name: 'two_factor')
  final TowFactor? twoFactor;
  @JsonKey(name: 'account_credentials')
  final AccountCredentials? accountCredentials;
  @JsonKey(name: 'active_sessions')
  final List<ActiveSessions>? activeSessions;
  final User? profile;
  final String? message;

  const SecurityOverviewResponse({this.twoFactor, this.accountCredentials, this.activeSessions, this.profile, this.message});

  factory SecurityOverviewResponse.fromJson(Map<String, dynamic> json) =>
      _$SecurityOverviewResponseFromJson(valuesOf(json));

  Map<String, dynamic> toJson() => _$SecurityOverviewResponseToJson(this);
}

@JsonSerializable()
class TowFactor {
  final bool? enabled;
  final bool? verified;

  const TowFactor({this.enabled, this.verified});

  factory TowFactor.fromJson(Map<String, dynamic> json) => _$TowFactorFromJson(json);

  Map<String, dynamic> toJson() => _$TowFactorToJson(this);
}

@JsonSerializable()
class AccountCredentials {
  final String? email;
  final String? phone;

  const AccountCredentials({this.email, this.phone});

  factory AccountCredentials.fromJson(Map<String, dynamic> json) => _$AccountCredentialsFromJson(json);

  Map<String, dynamic> toJson() => _$AccountCredentialsToJson(this);
}

@JsonSerializable()
class ActiveSessions {
  @JsonKey(name: 'token_id')
  final int? tokenId;
  @JsonKey(name: 'device_name')
  final String? deviceName;
  @JsonKey(name: 'last_active_at')
  final String? lastActiveAt;
  @JsonKey(name: 'is_current')
  final bool? isCurrent;

  const ActiveSessions({this.tokenId, this.deviceName,this.lastActiveAt,this.isCurrent});

  factory ActiveSessions.fromJson(Map<String, dynamic> json) => _$ActiveSessionsFromJson(json);

  Map<String, dynamic> toJson() => _$ActiveSessionsToJson(this);
}
