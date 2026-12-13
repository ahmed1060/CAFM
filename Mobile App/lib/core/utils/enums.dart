import 'package:flutter/cupertino.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

enum CompanyTypeEnum {
  corporation(id: 1, name: 'CORPORATION'),
  llc(id: 2, name: 'LLC'),
  partnership(id: 3, name: 'PARTNERSHIP'),
  soleProprietorship(id: 4, name: 'SOLE_PROPRIETORSHIP'),
  nonProfit(id: 5, name: 'NON_PROFIT'),
  government(id: 6, name: 'GOVERNMENT');

  final int id;
  final String name;

  const CompanyTypeEnum({required this.id, required this.name});
}

enum AssetStatusEnum with LocalizedEnumMixin {
  operational(id: 1, name: 'operational', nameAr: "تشغيلي"),
  underMaintenance(id: 2, name: 'underMaintenance', nameAr: "تحت الصيانة"),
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

enum AssetCategoryLevelEnum {
  category(id: 1, name: 'CATEGORY'),
  subCategory(id: 2, name: 'SUB_CATEGORY'),
  type(id: 3, name: 'TYPE');

  final int id;
  final String name;

  const AssetCategoryLevelEnum({required this.id, required this.name});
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

enum OpenPpmStatusEnum {
  pendingAssignment(id: 1, name: 'PENDING_ASSIGNMENT'),
  assigned(id: 2, name: 'ASSIGNED'),
  inProgress(id: 3, name: 'IN_PROGRESS'),
  completed(id: 4, name: 'COMPLETED'),
  overdue(id: 5, name: 'OVERDUE');

  final int id;
  final String name;

  const OpenPpmStatusEnum({required this.id, required this.name});
}

enum IncidentStatusEnum {
  reported(id: 1, name: 'REPORTED'),
  investigating(id: 2, name: 'INVESTIGATING'),
  resolved(id: 3, name: 'RESOLVED'),
  closed(id: 4, name: 'CLOSED');

  final int id;
  final String name;

  const IncidentStatusEnum({required this.id, required this.name});
}

enum IncidentSeverityEnum with LocalizedEnumMixin {
  minor(id: 1, name: 'Minor', nameAr: "طفيف"),
  moderate(id: 2, name: 'Major', nameAr: "متوسط"),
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

enum SafetyCategoryEnum {
  preWork(id: 1, name: 'PRE_WORK'),
  activeWork(id: 2, name: 'ACTIVE_WORK'),
  postWork(id: 3, name: 'POST_WORK'),
  equipmentTools(id: 4, name: 'EQUIPMENT_TOOLS'),
  safetyIsolation(id: 5, name: 'SAFETY_ISOLATION'),
  emergency(id: 6, name: 'EMERGENCY');

  final int id;
  final String name;

  const SafetyCategoryEnum({required this.id, required this.name});
}

mixin LocalizedEnumMixin {
  String get name;

  String get nameAr;

  String getName(BuildContext context) {
    if (AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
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

  static List<UserRoleEnum> signupRoles = [technician, clientUser];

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

enum SiteTypeEnum with LocalizedEnumMixin {
  mall(id: 1, name: 'MALL', nameAr: 'مول تجاري'),
  hospital(id: 2, name: 'HOSPITAL', nameAr: 'مستشفى'),
  residential(id: 3, name: 'RESIDENTIAL', nameAr: 'سكني'),
  commercial(id: 4, name: 'COMMERCIAL', nameAr: 'تجاري'),
  industrial(id: 5, name: 'INDUSTRIAL', nameAr: 'صناعي'),
  educational(id: 6, name: 'EDUCATIONAL', nameAr: 'تعليمي'),
  office(id: 7, name: 'OFFICE', nameAr: 'مكاتب');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const SiteTypeEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });
}

enum SiteStatusEnum with LocalizedEnumMixin {
  active(id: 1, name: 'ACTIVE', nameAr: 'نشط'),
  inactive(id: 2, name: 'INACTIVE', nameAr: 'غير نشط'),
  underMaintenance(id: 3, name: 'UNDER_MAINTENANCE', nameAr: 'تحت الصيانة');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const SiteStatusEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });
}

//
// ================= CONTRACT =================
//

enum ContractTypeEnum with LocalizedEnumMixin {
  standardSupport(id: 1, name: 'STANDARD_SUPPORT', nameAr: 'دعم قياسي'),
  premiumSupport(id: 2, name: 'PREMIUM_SUPPORT', nameAr: 'دعم مميز'),
  basicSupport(id: 3, name: 'BASIC_SUPPORT', nameAr: 'دعم أساسي'),
  custom(id: 4, name: 'CUSTOM', nameAr: 'مخصص');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const ContractTypeEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });
}

enum WorkingHoursTypeEnum with LocalizedEnumMixin {
  hours24(id: 1, name: 'HOURS_24', nameAr: '24 ساعة'),
  shiftBased(id: 2, name: 'SHIFT_BASED', nameAr: 'بنظام الورديات');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const WorkingHoursTypeEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });
}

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
}

enum MediaTypeEnum with LocalizedEnumMixin {
  image(id: 1, name: 'IMAGE', nameAr: 'صورة'),
  document(id: 2, name: 'DOCUMENT', nameAr: 'مستند'),
  video(id: 3, name: 'VIDEO', nameAr: 'فيديو');

  final int id;
  @override
  final String name;
  @override
  final String nameAr;

  const MediaTypeEnum({
    required this.id,
    required this.name,
    required this.nameAr,
  });
}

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
