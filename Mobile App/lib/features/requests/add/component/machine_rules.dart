import 'package:tameer_client/domain/entities/requests/asset_option.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';

/// The machine rules on a corrective request, as the server applies them
/// (MachineOnRequestGuard::applyScanRule). The server stays the judge; these
/// only decide what the form shows before it is sent.
class MachineRules {
  MachineRules._();

  /// Roles that may pick a machine from the list on a scan-only site, with a note.
  static const Set<String> staffRoles = {
    'super_admin',
    'admin',
    'site_manager',
    'supervisor',
  };

  static bool isStaff(String? roleId) => roleId != null && staffRoles.contains(roleId);

  /// The machine field shows for every department that works on assets (not Soft), as on the web.
  static bool showsPicker(Department? department) => department?.worksOnAssets == true;

  /// The site needs the machine scanned for this request: the site's toggle is on, the
  /// department is Hard and the machine is Industrial. Facility machines are never held to it.
  static bool scanRequired({
    required bool siteRequiresScan,
    required Department? department,
    required AssetOption? asset,
  }) =>
      siteRequiresScan && department?.isHard == true && asset?.isIndustrial == true;

  /// The machine was picked from the list where a scan is required.
  static bool pickedWhereScanRequired({
    required bool siteRequiresScan,
    required Department? department,
    required AssetOption? asset,
    required String? scanToken,
  }) =>
      scanRequired(siteRequiresScan: siteRequiresScan, department: department, asset: asset) &&
      (scanToken == null || scanToken.isEmpty);

  /// The QR sticker holds the asset id as plain digits (AssetService::generateAndSaveQrCode).
  static int? parseAssetId(String? raw) {
    final value = raw?.trim() ?? '';
    if (!RegExp(r'^\d{1,18}$').hasMatch(value)) return null;
    final id = int.tryParse(value);
    return (id == null || id <= 0) ? null : id;
  }
}
