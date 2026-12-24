/// V7 / CAFM Industrial (S4): a machine's running-hours counter on the phone.
/// Written by hand (not generated), like WorkOrderDepartment.

double? _toDouble(Object? value) => switch (value) {
  num n => n.toDouble(),
  String s => double.tryParse(s),
  _ => null,
};

/// The plan behind a PPM. [hoursInterval] is set only on a plan counted by running hours
/// (Industrial machines); finishing such a PPM needs the counter reading (decision Q4).
class OrderPpmPlan {
  final int? id;
  final int? hoursInterval;

  const OrderPpmPlan({this.id, this.hoursInterval});

  static OrderPpmPlan? fromJsonOrNull(Object? json) => json is Map
      ? OrderPpmPlan(
          id: _toDouble(json['id'])?.toInt(),
          hoursInterval: _toDouble(json['hours_interval'])?.toInt(),
        )
      : null;

  Map<String, dynamic> toJson() => <String, dynamic>{
    'id': id,
    'hours_interval': hoursInterval,
  };
}

/// The counter reading given when a PPM is finished.
class MeterReadingDto {
  final int assetId;
  final double reading;

  /// When the technician read the counter. Sent only for a finish made offline; online the
  /// server uses its own clock.
  final DateTime? readAt;

  const MeterReadingDto({required this.assetId, required this.reading, this.readAt});

  Map<String, dynamic> toBody({required int workOrderId}) => <String, dynamic>{
    'reading': reading,
    'work_order_id': workOrderId,
    if (readAt != null) 'read_at': readAt!.toUtc().toIso8601String(),
  };
}

/// GET /assets/{id}/meter-readings: only what the phone uses.
class MeterReadingsResponse {
  /// The last reading on record; null when the machine has none yet.
  final double? currentHours;

  const MeterReadingsResponse({this.currentHours});

  factory MeterReadingsResponse.fromJson(Map<String, dynamic> json) {
    final data = json['data'];
    return MeterReadingsResponse(
      currentHours: data is Map ? _toDouble(data['current_hours']) : null,
    );
  }
}

/// A counter value typed by hand, in English or Arabic digits; null when it is not a number.
double? parseCounter(String text) {
  const arabic = '٠١٢٣٤٥٦٧٨٩';
  final normalized = text
      .trim()
      .split('')
      .map((c) => arabic.contains(c) ? '${arabic.indexOf(c)}' : (c == '٫' ? '.' : c))
      .join();
  return RegExp(r'^\d+(\.\d+)?$').hasMatch(normalized) ? double.parse(normalized) : null;
}

/// 1234.0 as "1234", 1234.5 as "1234.5".
String formatHours(double hours) =>
    hours == hours.roundToDouble() ? hours.toInt().toString() : hours.toString();
