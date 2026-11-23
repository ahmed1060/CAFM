import 'package:json_annotation/json_annotation.dart';

part 'complete_order_dto.g.dart';

@JsonSerializable()
class CompleteOrderDto {
  final String? notes;
  final List<String>? photos;

  const CompleteOrderDto({
    this.notes,
    this.photos,
  });

  factory CompleteOrderDto.fromJson(Map<String, dynamic> json) =>
      _$CompleteOrderDtoFromJson(json);

  Map<String, dynamic> toJson() => _$CompleteOrderDtoToJson(this);
}
