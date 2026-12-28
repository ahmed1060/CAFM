import 'package:tameer_client/domain/entities/orders/order.dart';

/// A site to put a request at, for an admin, who isn't bound to one (CC-34).
/// Written by hand (not generated): only the two fields the form needs.
class SiteOption {
  final int id;
  final Name? name;

  const SiteOption({required this.id, this.name});

  static SiteOption? fromJsonOrNull(Object? json) {
    if (json is! Map<String, dynamic> || json['id'] is! int) return null;
    return SiteOption(id: json['id'] as int, name: Name.fromJsonOrNull(json['name']));
  }
}

class SiteOptionsResponse {
  final List<SiteOption> data;

  const SiteOptionsResponse({this.data = const []});

  factory SiteOptionsResponse.fromJson(Map<String, dynamic> json) {
    final rows = json['data'];
    return SiteOptionsResponse(
      data: [
        if (rows is List)
          for (final row in rows) ?SiteOption.fromJsonOrNull(row),
      ],
    );
  }
}
