import 'package:json_annotation/json_annotation.dart';

part 'sites_response.g.dart';

@JsonSerializable()
class SitesResponse {
  final List<RegisterSite>? data;

  const SitesResponse({this.data});

  factory SitesResponse.fromJson(Map<String, dynamic> json) =>
      _$SitesResponseFromJson(json);

  Map<String, dynamic> toJson() => _$SitesResponseToJson(this);
}

@JsonSerializable()
class RegisterSite {
  final int? id;
  final String? name;
  final String? city;
  final String? address;
  @JsonKey(name: 'admin_name')
  final String? adminName;

  const RegisterSite({
    this.id,
    this.name,
    this.city,
    this.address,
    this.adminName,
  });

  factory RegisterSite.fromJson(Map<String, dynamic> json) =>
      _$RegisterSiteFromJson(json);

  Map<String, dynamic> toJson() => _$RegisterSiteToJson(this);
}
