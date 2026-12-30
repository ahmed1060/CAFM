import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/enum_catalog_response.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// Names of the lists in GET /meta/enums, as the server writes them (EnumCatalog.php).
abstract final class EnumGroup {
  static const assetStatus = 'asset_status';
  static const frequency = 'frequency';
  static const maintenanceCategory = 'maintenance_category';
  static const ppmPlanStatus = 'ppm_plan_status';
  static const serviceType = 'service_type';
  static const workOrderPriority = 'work_order_priority';
  static const workOrderStatus = 'work_order_status';
}

/// The server's fixed lists (CLS-12, IC-15). The app's own enums keep their translation, colour
/// and behaviour; this fills in the values that were added on the server after this build.
class EnumCatalog extends ChangeNotifier {
  EnumCatalog();

  static final EnumCatalog instance = EnumCatalog();

  Map<String, List<EnumCatalogValue>> _groups = const {};

  /// An empty answer is ignored: the lists already here are better than none.
  void update(EnumCatalogResponse response) {
    if (response.groups.isEmpty) return;
    _groups = response.groups;
    notifyListeners();
  }

  @visibleForTesting
  void reset() => _groups = const {};

  List<EnumCatalogValue> values(String group) => _groups[group] ?? const [];

  EnumCatalogValue? find(String group, Object? id) {
    for (final value in values(group)) {
      if ('${value.id}' == '$id') return value;
    }
    return null;
  }
}

LocalizedEnumMixin? _knownValue(String group, Object? id) {
  final number = id is int ? id : int.tryParse('$id');
  return switch (group) {
    EnumGroup.assetStatus => AssetStatusEnum.fromIdOrNull(number),
    EnumGroup.frequency => FrequencyEnum.fromIdOrNull(number),
    EnumGroup.maintenanceCategory => MaintenanceCategoryEnum.fromIdOrNull(number),
    EnumGroup.ppmPlanStatus => PpmPlanStatusEnum.fromIdOrNull(number),
    EnumGroup.serviceType => ServiceTypeEnum.fromIdOrNull(number),
    EnumGroup.workOrderPriority => WorkOrderPriorityEnum.fromIdOrNull(number),
    EnumGroup.workOrderStatus => WorkOrderStatusEnum.fromIdOrNull(number),
    _ => null,
  };
}

/// The label of a value by its id: the app's translation, then the server's label for a value
/// this build doesn't know. Null when neither has it, never another value's label.
String? enumLabelById(BuildContext context, String group, Object? id) {
  if (id == null) return null;
  final known = _knownValue(group, id);
  if (known != null) return known.getName(context);
  final value = EnumCatalog.instance.find(group, id);
  if (value == null) return null;
  final arabic = AppLocalizations.of(context)!.localeName == AppConstants.ARABIC;
  return arabic ? value.ar : value.en;
}

/// The ids to offer in a list: the app's own first, then the ones only the server has.
List<int> enumIds(String group, Iterable<int> known) => {
  ...known,
  for (final value in EnumCatalog.instance.values(group))
    if (value.id case final int id) id,
}.toList();

/// [enumLabelById] as text, drawn again when the server's lists arrive.
class EnumLabel extends StatelessWidget {
  final String group;
  final Object? id;
  final TextStyle? style;

  const EnumLabel(this.group, this.id, {super.key, this.style});

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: EnumCatalog.instance,
      builder: (context, _) =>
          Text(enumLabelById(context, group, id) ?? '—', style: style),
    );
  }
}
