// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'login_response.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

LoginResponse _$LoginResponseFromJson(Map<String, dynamic> json) =>
    LoginResponse(
      user: json['user'] == null
          ? null
          : User.fromJson(json['user'] as Map<String, dynamic>),
      token: json['token'] as String?,
      message: json['message'] as String?,
      twoFactorRequired: json['two_factor_required'] as bool? ?? false,
    );

Map<String, dynamic> _$LoginResponseToJson(LoginResponse instance) =>
    <String, dynamic>{
      'user': instance.user,
      'token': instance.token,
      'message': instance.message,
      'two_factor_required': instance.twoFactorRequired,
    };

User _$UserFromJson(Map<String, dynamic> json) => User(
  id: (json['id'] as num?)?.toInt(),
  firstName: json['first_name'] as String?,
  lastName: json['last_name'] as String?,
  fullName: json['full_name'] as String?,
  email: json['email'] as String?,
  phone: json['phone'] as String?,
  roleId: json['role'] as String?,
  currentSite: json['current_site'] == null
      ? null
      : Site.fromJson(json['current_site'] as Map<String, dynamic>),
  currentSiteId: (json['current_site_id'] as num?)?.toInt(),
  statusId: (json['status'] as num?)?.toInt(),
  permissions: (json['permissions'] as List<dynamic>?)
      ?.map((e) => e as String)
      .toList(),
);

Map<String, dynamic> _$UserToJson(User instance) => <String, dynamic>{
  'id': instance.id,
  'first_name': instance.firstName,
  'last_name': instance.lastName,
  'full_name': instance.fullName,
  'email': instance.email,
  'phone': instance.phone,
  'role': instance.roleId,
  'current_site_id': instance.currentSiteId,
  'current_site': instance.currentSite,
  'status': instance.statusId,
  'permissions': instance.permissions,
};

Site _$SiteFromJson(Map<String, dynamic> json) =>
    Site(id: (json['id'] as num?)?.toInt(), name: json['name'] as String?);

Map<String, dynamic> _$SiteToJson(Site instance) => <String, dynamic>{
  'id': instance.id,
  'name': instance.name,
};
