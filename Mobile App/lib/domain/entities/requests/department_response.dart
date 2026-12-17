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
  // The department's categories, from departments/options (P1-31, contract C3).
  final List<DepartmentCategory>? categories;

  const Department({this.id, this.name, this.categories});

  factory Department.fromJson(Map<String, dynamic> json) =>
      _$DepartmentFromJson(json);

  Map<String, dynamic> toJson() => _$DepartmentToJson(this);
}

@JsonSerializable()
class DepartmentCategory {
  final int? id;
  final Name? name;

  const DepartmentCategory({this.id, this.name});

  factory DepartmentCategory.fromJson(Map<String, dynamic> json) =>
      _$DepartmentCategoryFromJson(json);

  Map<String, dynamic> toJson() => _$DepartmentCategoryToJson(this);
}
