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

  /// 1 Soft, 2 Hard (ServiceClassEnum); null when the department has no class set.
  @JsonKey(name: 'service_class')
  final int? serviceClass;

  const Department({this.id, this.name, this.categories, this.serviceClass});

  /// Hard-service departments work on a machine; a department with no class set may still
  /// pick one, since the machine is optional (as on the web form).
  bool get worksOnAssets => serviceClass != 1;

  bool get isHard => serviceClass == 2;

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
