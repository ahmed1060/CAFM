import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';

part 'department_response.g.dart';

@JsonSerializable()
class DepartmentResponse {
  final String? message;
  final List<Department>? data;

  const DepartmentResponse({this.message, this.data});

  factory DepartmentResponse.fromJson(Map<String, dynamic> json) =>
      _$DepartmentResponseFromJson(json);

  Map<String, dynamic> toJson() => _$DepartmentResponseToJson(this);
}

@JsonSerializable()
class Department {
  final int? id;
  final Name? name;

  const Department({this.id, this.name});

  factory Department.fromJson(Map<String, dynamic> json) =>
      _$DepartmentFromJson(json);

  Map<String, dynamic> toJson() => _$DepartmentToJson(this);
}
