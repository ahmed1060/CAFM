import 'package:flutter/cupertino.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/l10n/app_localizations.dart';
import '../../l10n/enum_labels.dart';

enum AssetStatusEnum with LocalizedEnumMixin {
  operational(id: 1, name: 'operational', nameAr: "تشغيلي"),
  underMaintenance(id: 2, name: 'under_maintenance', nameAr: "تحت الصيانة"),
  offline(id: 3, name: 'offline', nameAr: "خارج الخدمة"),
  critical(id: 4, name: 'critical', nameAr: "حالة حرجة");

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const AssetStatusEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static AssetStatusEnum fromId(int id) =>
      values.firstWhere((e) => e.id == id, orElse: () => AssetStatusEnum.operational);

  /// Optional: safe version (returns null)
  static AssetStatusEnum? fromIdOrNull(int? id) {
    try {
      return AssetStatusEnum.values.firstWhere((element) => element.id == id);
    } catch (_) {
      return null;
    }
  }
}

enum PpmPlanStatusEnum with LocalizedEnumMixin{
  active(id: 1, name: 'active', nameAr: "نشط"),
  paused(id: 2, name: 'paused', nameAr: "متوقف مؤقتًا"),
  completed(id: 3, name: 'completed', nameAr: "مكتمل"),
  draft(id: 4, name: 'draft', nameAr: "مسودة");

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const PpmPlanStatusEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static PpmPlanStatusEnum fromId(int id) =>
      values.firstWhere((e) => e.id == id, orElse: () => active);

  /// Optional: safe version (returns null)
  static PpmPlanStatusEnum? fromIdOrNull(int? id) {
    try {
      return PpmPlanStatusEnum.values.firstWhere(
            (element) => element.id == id,
      );
    } catch (_) {
      return null;
    }
  }
}

enum IncidentSeverityEnum with LocalizedEnumMixin {
  minor(id: 1, name: 'Minor', nameAr: "طفيف"),
  moderate(id: 2, name: 'Moderate', nameAr: "متوسط"),
  serious(id: 3, name: 'Serious', nameAr: "خطير"),
  critical(id: 4, name: 'Critical', nameAr: "حرج");

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const IncidentSeverityEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static IncidentSeverityEnum fromId(int id) =>
      values.firstWhere((e) => e.id == id, orElse: () => minor);

  /// Optional: safe version (returns null)
  static IncidentSeverityEnum? fromIdOrNull(int? id) {
    try {
      return IncidentSeverityEnum.values.firstWhere(
        (element) => element.id == id,
      );
    } catch (_) {
      return null;
    }
  }
}

enum IncidentClassificationEnum with LocalizedEnumMixin {
  personnel(id: 1, name: 'Personnel', nameAr: 'الأفراد'),
  equipmentAsset(id: 2, name: 'Equipment Asset', nameAr: 'المعدات / الأصول'),
  environment(id: 3, name: 'Environment', nameAr: 'البيئة'),
  processDeviation(
    id: 4,
    name: 'Process Deviation',
    nameAr: 'انحراف في العملية',
  ),
  propertyDamage(id: 5, name: 'Property Damage', nameAr: 'تلف الممتلكات'),
  security(id: 6, name: 'Security', nameAr: 'الأمن'),
  nearMiss(id: 7, name: 'Near Miss', nameAr: 'حادث كاد أن يقع');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const IncidentClassificationEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static IncidentClassificationEnum fromId(int id) =>
      values.firstWhere((e) => e.id == id, orElse: () => personnel);

  /// Optional: safe version (returns null)
  static IncidentClassificationEnum? fromIdOrNull(int? id) {
    try {
      return IncidentClassificationEnum.values.firstWhere(
        (element) => element.id == id,
      );
    } catch (_) {
      return null;
    }
  }
}

/// The server's one list of incident types (CLS-05, IC-12). Each carries its classification;
/// only [other] says nothing by itself, so its classification is chosen by the reporter.
enum IncidentTypeEnum with LocalizedEnumMixin {
  slip(
    name: 'Slip',
    nameAr: 'انزلاق',
    classification: IncidentClassificationEnum.personnel,
  ),
  leak(
    name: 'Leak',
    nameAr: 'تسرب',
    classification: IncidentClassificationEnum.equipmentAsset,
  ),
  fire(
    name: 'Fire',
    nameAr: 'حريق',
    classification: IncidentClassificationEnum.propertyDamage,
  ),
  theft(
    name: 'Theft',
    nameAr: 'سرقة',
    classification: IncidentClassificationEnum.security,
  ),
  injury(
    name: 'Injury',
    nameAr: 'إصابة',
    classification: IncidentClassificationEnum.personnel,
  ),
  accident(
    name: 'Accident',
    nameAr: 'حادث',
    classification: IncidentClassificationEnum.personnel,
  ),
  nearMiss(
    name: 'Near Miss',
    nameAr: 'وشيك الوقوع',
    classification: IncidentClassificationEnum.nearMiss,
  ),
  hazard(
    name: 'Hazard',
    nameAr: 'خطر',
    classification: IncidentClassificationEnum.personnel,
  ),
  alarm(
    name: 'Alarm',
    nameAr: 'إنذار',
    classification: IncidentClassificationEnum.processDeviation,
  ),
  safetyIncident(
    name: 'Safety Incident',
    nameAr: 'حادث سلامة',
    classification: IncidentClassificationEnum.personnel,
  ),
  environmental(
    name: 'Environmental',
    nameAr: 'بيئي',
    classification: IncidentClassificationEnum.environment,
  ),
  equipmentFailure(
    name: 'Equipment Failure',
    nameAr: 'عطل معدات',
    classification: IncidentClassificationEnum.equipmentAsset,
  ),
  processDeviation(
    name: 'Process Deviation',
    nameAr: 'انحراف العملية',
    classification: IncidentClassificationEnum.processDeviation,
  ),
  propertyDamage(
    name: 'Property Damage',
    nameAr: 'أضرار بالممتلكات',
    classification: IncidentClassificationEnum.propertyDamage,
  ),
  security(
    name: 'Security',
    nameAr: 'أمن',
    classification: IncidentClassificationEnum.security,
  ),
  other(
    name: 'Other',
    nameAr: 'أخرى',
    classification: null,
  );

  /// The English name, which is what the server stores and reads.
  @override
  final String name;
  @override
  final String nameAr;
  final IncidentClassificationEnum? classification;

  const IncidentTypeEnum({required this.name, required this.nameAr, required this.classification});
}

mixin LocalizedEnumMixin {
  String get name;

  String get nameAr;

  String getName(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    // The ARB files hold every label (CLS-11, P1-42); name and nameAr are the fallback.
    final label = enumLabel(l10n, this);
    if (label != null) return label;
    if (l10n.localeName == AppConstants.ARABIC) {
      return nameAr;
    }
    return toNormalCase(name.replaceAll("_", " "));
  }

  String toNormalCase(String input) {
    // Replace underscores with spaces
    String spaced = input.replaceAll('_', ' ');

    // Capitalize the first letter of each word
    return spaced
        .split(' ')
        .map((word) {
          if (word.isEmpty) return word;
          return word[0].toUpperCase() + word.substring(1).toLowerCase();
        })
        .join(' ');
  }
}

//
// ================= USER =================
//

enum UserRoleEnum with LocalizedEnumMixin {
  superAdmin(id: 'super_admin', name: 'Super Admin', nameAr: 'مدير المنصة'),
  admin(id: 'admin', name: 'Admin', nameAr: 'مدير النظام'),
  siteManager(id: 'site_manager', name: 'Site Manager', nameAr: 'مدير الموقع'),
  supervisor(id: 'supervisor', name: 'Supervisor', nameAr: 'مشرف'),
  technician(id: 'technician', name: 'Technician', nameAr: 'فني'),
  clientUser(id: 'client_user', name: 'Client User', nameAr: 'مستخدم عميل');

  final String id;
  @override
  final String name;
  @override
  final String nameAr;

  const UserRoleEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  /// Convert id from API to enum
  static UserRoleEnum fromId(String id) {
    return UserRoleEnum.values.firstWhere(
      (element) => element.id == id,
      orElse: () => throw Exception('Invalid id: $id'),
    );
  }

  /// Optional: safe version (returns null)
  static UserRoleEnum? fromIdOrNull(String? id) {
    try {
      return UserRoleEnum.values.firstWhere((element) => element.id == id);
    } catch (_) {
      return null;
    }
  }
}

enum UserStatusEnum with LocalizedEnumMixin {
  active(id: 1, name: 'Active', nameAr: 'نشط'),
  inactive(id: 2, name: 'InActive', nameAr: 'غير نشط'),
  suspended(id: 3, name: 'Suspended', nameAr: 'موقوف');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const UserStatusEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static UserStatusEnum fromId(int id) =>
      values.firstWhere((e) => e.id == id, orElse: () => active);

  /// Optional: safe version (returns null)
  static UserStatusEnum? fromIdOrNull(int? id) {
    try {
      return UserStatusEnum.values.firstWhere((element) => element.id == id);
    } catch (_) {
      return null;
    }
  }
}

//
// ================= SITE =================
//

//
// ================= CONTRACT =================
//

//
// ================= WORK ORDER =================
//

enum WorkOrderStatusEnum with LocalizedEnumMixin {
  submitted(id: 1, name: 'SUBMITTED', nameAr: 'تم الإرسال'),
  assigned(id: 2, name: 'ASSIGNED', nameAr: 'تم التعيين'),
  responding(id: 3, name: 'RESPONDING', nameAr: 'قيد الاستجابة'),
  inProgress(id: 4, name: 'IN_PROGRESS', nameAr: 'قيد التنفيذ'),
  onHold(id: 5, name: 'ON_HOLD', nameAr: 'معلق'),
  pendingReview(id: 6, name: 'PENDING_REVIEW', nameAr: 'قيد المراجعة'),
  reassigned(id: 7, name: 'REASSIGNED', nameAr: 'أعيد التعيين'),
  closed(id: 8, name: 'CLOSED', nameAr: 'مغلق');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const WorkOrderStatusEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static WorkOrderStatusEnum fromId(int id) =>
      values.firstWhere((e) => e.id == id, orElse: () => submitted);

  /// Null for a status this build doesn't know.
  static WorkOrderStatusEnum? fromIdOrNull(int? id) =>
      values.where((e) => e.id == id).firstOrNull;
}

enum WorkOrderPriorityEnum with LocalizedEnumMixin {
  emergency(id: 1, name: 'EMERGENCY', nameAr: 'طارئ'),
  high(id: 2, name: 'HIGH', nameAr: 'عالي'),
  medium(id: 3, name: 'MEDIUM', nameAr: 'متوسط'),
  low(id: 4, name: 'LOW', nameAr: 'منخفض');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const WorkOrderPriorityEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static WorkOrderPriorityEnum? fromIdOrNull(int? id) =>
      values.where((e) => e.id == id).firstOrNull;
}

/// How often a PPM plan runs.
enum FrequencyEnum with LocalizedEnumMixin {
  daily(id: 1, name: 'DAILY', nameAr: 'يومي'),
  weekly(id: 2, name: 'WEEKLY', nameAr: 'أسبوعي'),
  monthly(id: 3, name: 'MONTHLY', nameAr: 'شهري'),
  quarterly(id: 4, name: 'QUARTERLY', nameAr: 'ربع سنوي'),
  yearly(id: 5, name: 'YEARLY', nameAr: 'سنوي');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const FrequencyEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static FrequencyEnum? fromIdOrNull(int? id) =>
      values.where((e) => e.id == id).firstOrNull;
}

enum WorkOrderTypeEnum with LocalizedEnumMixin {
  ppm(id: 1, name: 'PPM', nameAr: 'صيانة دورية'),
  corrective(id: 2, name: 'CORRECTIVE', nameAr: 'صيانة تصحيحية');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const WorkOrderTypeEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static WorkOrderTypeEnum fromId(int id) =>
      values.firstWhere((e) => e.id == id, orElse: () => ppm);

  /// Optional: safe version (returns null)
  static WorkOrderTypeEnum? fromIdOrNull(int? id) {
    try {
      return WorkOrderTypeEnum.values.firstWhere((element) => element.id == id);
    } catch (_) {
      return null;
    }
  }
}

//
// ================= REMAINING ENUMS =================
//

enum ServiceTypeEnum with LocalizedEnumMixin {
  maintenance(id: 1, name: 'MAINTENANCE', nameAr: 'صيانة'),
  cleaning(id: 2, name: 'CLEANING', nameAr: 'نظافة'),
  pestControl(id: 3, name: 'PEST_CONTROL', nameAr: 'مكافحة آفات'),
  landscape(id: 4, name: 'LANDSCAPE', nameAr: 'تنسيق حدائق'),
  security(id: 5, name: 'SECURITY', nameAr: 'أمن'),
  transportation(id: 6, name: 'TRANSPORTATION', nameAr: 'نقل');

  final int id;
  final String name;
  final String nameAr;

  const ServiceTypeEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static List<ServiceTypeEnum> list = [
    maintenance,
    cleaning,
    pestControl,
    landscape,
    security,
    transportation,
  ];

  /// Convert id from API to enum
  static ServiceTypeEnum fromId(int id) {
    return ServiceTypeEnum.values.firstWhere(
      (element) => element.id == id,
      orElse: () => throw Exception('Invalid ServiceType id: $id'),
    );
  }

  /// Optional: safe version (returns null)
  static ServiceTypeEnum? fromIdOrNull(int? id) {
    try {
      return ServiceTypeEnum.values.firstWhere((element) => element.id == id);
    } catch (_) {
      return null;
    }
  }
}

enum MaintenanceCategoryEnum with LocalizedEnumMixin {
  civil(id: 1, name: 'CIVIL', nameAr: 'مدني'),
  electrical(id: 2, name: 'ELECTRICAL', nameAr: 'كهرباء'),
  mechanical(id: 3, name: 'MECHANICAL', nameAr: 'ميكانيكا'),
  plumbing(id: 4, name: 'PLUMBING', nameAr: 'سباكة'),
  fireFighting(id: 5, name: 'FIRE_FIGHTING', nameAr: 'مكافحة الحرائق'),
  fireAlarm(id: 6, name: 'FIRE_ALARM', nameAr: 'إنذار الحريق'),
  hvac(id: 7, name: 'HVAC', nameAr: 'تكييف وتهوية');

  final int id;
  final String name;
  final String nameAr;

  const MaintenanceCategoryEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });

  static List<MaintenanceCategoryEnum> list = [
    civil,
    electrical,
    mechanical,
    plumbing,
    fireFighting,
    fireAlarm,
    hvac,
  ];

  /// Convert id from API to enum
  static MaintenanceCategoryEnum fromId(int id) {
    return MaintenanceCategoryEnum.values.firstWhere(
      (element) => element.id == id,
      orElse: () => throw Exception('Invalid Maintenance Category id: $id'),
    );
  }

  /// Optional: safe version (returns null)
  static MaintenanceCategoryEnum? fromIdOrNull(int? id) {
    try {
      return MaintenanceCategoryEnum.values.firstWhere(
        (element) => element.id == id,
      );
    } catch (_) {
      return null;
    }
  }
}
