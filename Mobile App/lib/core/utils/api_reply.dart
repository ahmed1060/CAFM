/// The standard reply (docs/v2/API-STANDARDS.md): the values are under `data`, and the page of a
/// list under `meta`. An older server sent both outside, so those are read when these are missing.
Map<String, dynamic> valuesOf(Map<String, dynamic> json) {
  final data = json['data'];
  final meta = json['meta'];
  return {
    ...json,
    if (data is Map<String, dynamic>) ...data,
    if (meta is Map<String, dynamic>) 'pagination': meta,
  };
}
