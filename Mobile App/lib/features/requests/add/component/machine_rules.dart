import 'package:tameer_client/core/utils/enums.dart';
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

  /// IC-22: an admin isn't bound to one site and picks the request's; the server takes a
  /// site from nobody else.
  static bool choosesSite(UserRoleEnum? role) =>
      role == UserRoleEnum.superAdmin || role == UserRoleEnum.admin;

  static bool isStaff(String? roleId) => roleId != null && staffRoles.contains(roleId);

  /// The machine field shows for every department that works on assets (not Soft), as on the web.
  /// IC-11 (owner, 24 Dec): a client user's list holds Industrial machines only
  /// ([industrialOnly] from /assets/options), so on a Facility site the client gets no field.
  static bool showsPicker(Department? department, {int? siteDomain, bool industrialOnly = false}) =>
      department?.worksOnAssets == true && !(industrialOnly && siteDomain == siteFacility);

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

  // Site domain (Dec 22), as on the server's SiteDomainEnum.
  static const int siteFacility = 1;
  static const int siteIndustrial = 2;
  static const int siteBoth = 3;

  /// Request domain values, as the server's AssetDomainEnum.
  static const int domainFacility = 1;
  static const int domainIndustrial = 2;

  /// Decision #11: only a Both site with no machine asks which kind of work this is.
  static bool asksDomain({required int? siteDomain, required AssetOption? asset}) =>
      siteDomain == siteBoth && asset == null;

  /// The request is Industrial: its machine is, or with no machine the site is Industrial, or
  /// the user chose Industrial on a Both site.
  static bool isIndustrialRequest({
    required int? siteDomain,
    required int? chosenDomain,
    required AssetOption? asset,
  }) {
    if (asset != null) return asset.isIndustrial;
    if (siteDomain == siteIndustrial) return true;
    return siteDomain == siteBoth && chosenDomain == domainIndustrial;
  }

  /// An Industrial request on a Hard department needs its machine; Facility stays as in v2.
  static bool needsMachine({
    required int? siteDomain,
    required int? chosenDomain,
    required Department? department,
    required AssetOption? asset,
  }) =>
      asset == null &&
      department?.isHard == true &&
      isIndustrialRequest(siteDomain: siteDomain, chosenDomain: chosenDomain, asset: asset);

  /// The QR sticker holds the asset id as plain digits (AssetService::generateAndSaveQrCode).
  static int? parseAssetId(String? raw) {
    final value = raw?.trim() ?? '';
    if (!RegExp(r'^\d{1,18}$').hasMatch(value)) return null;
    final id = int.tryParse(value);
    return (id == null || id <= 0) ? null : id;
  }
}
