// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'signup_dto.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

SignupDto _$SignupDtoFromJson(Map<String, dynamic> json) => SignupDto(
  siteId: (json['site_id'] as num?)?.toInt(),
  firstName: json['first_name'] as String?,
  lastName: json['last_name'] as String?,
  email: json['email'] as String?,
  phone: json['phone'] as String?,
  password: json['password'] as String?,
  passwordConfirmation: json['password_confirmation'] as String?,
  role: json['role'] as String?,
);

Map<String, dynamic> _$SignupDtoToJson(SignupDto instance) => <String, dynamic>{
  'site_id': instance.siteId,
  'first_name': instance.firstName,
  'last_name': instance.lastName,
  'email': instance.email,
  'phone': instance.phone,
  'password': instance.password,
  'password_confirmation': instance.passwordConfirmation,
  'role': instance.role,
};
