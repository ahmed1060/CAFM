/// The fixed lists from GET /meta/enums (CLS-12, IC-15): `{group: [{id, name: {en, ar}}]}`.
/// Written by hand (not generated), like WorkOrderDepartment.

class EnumCatalogValue {
  /// A number for most lists, text for the few that are keyed by a word.
  final Object id;
  final String en;
  final String ar;

  const EnumCatalogValue({required this.id, required this.en, required this.ar});

  static EnumCatalogValue? fromJsonOrNull(Object? json) {
    if (json is! Map) return null;
    final id = json['id'];
    final name = json['name'];
    if ((id is! int && id is! String) || name is! Map) return null;
    final en = name['en'];
    final ar = name['ar'];
    if (en is! String || en.isEmpty) return null;
    return EnumCatalogValue(
      id: id as Object,
      en: en,
      ar: ar is String && ar.isNotEmpty ? ar : en,
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
    'id': id,
    'name': {'en': en, 'ar': ar},
  };
}

class EnumCatalogResponse {
  final Map<String, List<EnumCatalogValue>> groups;

  const EnumCatalogResponse({this.groups = const {}});

  /// Anything that isn't a list of values is left out, so a server change can't break the app.
  factory EnumCatalogResponse.fromJson(Map<String, dynamic> json) {
    final data = json['data'];
    if (data is! Map) return const EnumCatalogResponse();
    return EnumCatalogResponse(
      groups: {
        for (final entry in data.entries)
          if (entry.value case final List<dynamic> values)
            '${entry.key}': values
                .map(EnumCatalogValue.fromJsonOrNull)
                .whereType<EnumCatalogValue>()
                .toList(),
      },
    );
  }

  Map<String, dynamic> toJson() => <String, dynamic>{
    'data': {
      for (final entry in groups.entries)
        entry.key: [for (final value in entry.value) value.toJson()],
    },
  };
}
