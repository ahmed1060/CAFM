import 'package:json_annotation/json_annotation.dart';

part 'signup_dto.g.dart';

@JsonSerializable()
class SignupDto {
  @JsonKey(name: 'site_id')
  final int? siteId;
  @JsonKey(name: 'first_name')
  final String? firstName;
  @JsonKey(name: 'last_name')
  final String? lastName;
  final String? email;
  final String? phone;
  final String? password;
  @JsonKey(name: 'password_confirmation')
  final String? passwordConfirmation;
  final String? role;

  const SignupDto({
    this.siteId,
    this.firstName,
    this.lastName,
    this.email,
    this.phone,
    this.password,
    this.passwordConfirmation,
    this.role,
  });

  factory SignupDto.fromJson(Map<String, dynamic> json) =>
      _$SignupDtoFromJson(json);

  Map<String, dynamic> toJson() => _$SignupDtoToJson(this);
}
