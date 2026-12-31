import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/core/utils/enums.dart';

part 'login_response.g.dart';

@JsonSerializable()
class LoginResponse {
  final User? user;
  final String? token;
  final String? message;
  @JsonKey(name: 'two_factor_required')
  final bool twoFactorRequired;

  const LoginResponse({
    this.user,
    this.token,
    this.message,
    this.twoFactorRequired = false,
  });

  factory LoginResponse.fromJson(Map<String, dynamic> json) =>
      _$LoginResponseFromJson(json);

  Map<String, dynamic> toJson() => _$LoginResponseToJson(this);
}

@JsonSerializable()
class User {
  final int? id;
  @JsonKey(name: 'first_name')
  final String? firstName;
  @JsonKey(name: 'last_name')
  final String? lastName;
  @JsonKey(name: 'full_name')
  final String? fullName;
  final String? email;
  final String? phone;
  @JsonKey(name: "role")
  final String? roleId;
  @JsonKey(name: "current_site_id")
  final int? currentSiteId;
  @JsonKey(name: "current_site")
  final Site? currentSite;
  @JsonKey(name: "status")
  final int? statusId;

  /// The role's permission names as the server sends them at sign-in (super admin: all of
  /// them). Null for a user saved by an older app version, before it kept them.
  final List<String>? permissions;

  const User({
    this.id,
    this.firstName,
    this.lastName,
    this.fullName,
    this.email,
    this.phone,
    this.roleId,
    this.currentSite,
    this.currentSiteId,
    this.statusId,
    this.permissions,
  });

  factory User.fromJson(Map<String, dynamic> json) => _$UserFromJson(json);

  Map<String, dynamic> toJson() => _$UserToJson(this);

  UserStatusEnum? get status => UserStatusEnum.fromIdOrNull(statusId);
  UserRoleEnum? get role => UserRoleEnum.fromIdOrNull(roleId);

  /// Whether the server gave this user [permission]. A user saved before permissions were
  /// kept counts as having it, so an app update never hides a tab until the next sign-in.
  bool can(String permission) => permissions?.contains(permission) ?? true;

  /// This user with the role and the permissions that [current] holds.
  User withRightsOf(User current) => User(
    id: id,
    firstName: firstName,
    lastName: lastName,
    fullName: fullName,
    email: email,
    phone: phone,
    roleId: current.roleId,
    currentSite: currentSite,
    currentSiteId: currentSiteId,
    statusId: statusId,
    permissions: current.permissions,
  );
}

@JsonSerializable()
class Site {
  final int? id;
  final String? name;

  const Site({this.id, this.name});

  factory Site.fromJson(Map<String, dynamic> json) => _$SiteFromJson(json);

  Map<String, dynamic> toJson() => _$SiteToJson(this);
}
