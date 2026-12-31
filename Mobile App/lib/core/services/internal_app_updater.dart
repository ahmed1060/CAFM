import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:package_info_plus/package_info_plus.dart';

import '../utils/app_constants.dart';

const _updateManifestUrl = String.fromEnvironment('TAMEER_INTERNAL_UPDATE_URL');
const _updateHost = '192.168.220.17';
const _updateTimeout = Duration(seconds: 5);
const _manifestByteLimit = 32 * 1024;

class InternalUpdateManifest {
  const InternalUpdateManifest._(
    this.versionCode,
    this.versionName,
    this.apkUrl,
    this.releaseNotes,
    this.sha256,
  );

  final int versionCode;
  final String versionName;
  final Uri apkUrl;
  final String releaseNotes;
  final String? sha256;

  bool isNewerThan(String installedBuildNumber) {
    final installedVersionCode = int.tryParse(installedBuildNumber);
    return installedVersionCode != null &&
        installedVersionCode > 0 &&
        versionCode > installedVersionCode;
  }

  static InternalUpdateManifest? tryParse(String body, Uri manifestUrl) {
    if (!_isCompanyUpdateUrl(manifestUrl)) return null;

    final Object? json;
    try {
      json = jsonDecode(body);
    } on FormatException {
      return null;
    }
    if (json is! Map<String, dynamic>) return null;

    final versionCode = json['versionCode'];
    final versionName = json['versionName'];
    final apkUrlText = json['apkUrl'];
    final releaseNotes = json['releaseNotes'];
    final sha256 = json['sha256'];
    if (versionCode is! int ||
        versionCode <= 0 ||
        versionCode > 0x7fffffff ||
        versionName is! String ||
        versionName.trim().isEmpty ||
        apkUrlText is! String ||
        releaseNotes is! String ||
        (sha256 != null &&
            (sha256 is! String ||
                !RegExp(r'^[0-9a-fA-F]{64}$').hasMatch(sha256)))) {
      return null;
    }

    final expectedApk = manifestUrl.resolve(
      'tameer-internal-v$versionCode.apk',
    );
    final apkUrl = Uri.tryParse(apkUrlText);
    if (apkUrl == null ||
        !_isCompanyUpdateUrl(apkUrl) ||
        apkUrl != expectedApk) {
      return null;
    }

    return InternalUpdateManifest._(
      versionCode,
      versionName.trim(),
      apkUrl,
      releaseNotes.trim(),
      (sha256 as String?)?.toLowerCase(),
    );
  }
}

class InternalAppUpdater {
  InternalAppUpdater._();

  static bool _started = false;

  static Future<void> maybePrompt(
    GlobalKey<NavigatorState> navigatorKey,
  ) async {
    if (!AppConstants.isInternalBuild || !Platform.isAndroid || _started) return;

    if (_manifestUrl == null) return;
    _started = true;

    final manifest = await available();
    final context = navigatorKey.currentContext;
    if (manifest == null || context == null || !context.mounted) return;
    await showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => InternalUpdateDialog(manifest: manifest),
    );
  }

  /// The update waiting for this phone, or null: up to date, another kind of build, or no answer.
  static Future<InternalUpdateManifest?> available() async {
    final manifestUrl = _manifestUrl;
    if (!AppConstants.isInternalBuild || !Platform.isAndroid || manifestUrl == null) return null;

    try {
      final installed = await PackageInfo.fromPlatform().timeout(
        _updateTimeout,
      );
      final manifest = await _fetchManifest(manifestUrl);
      return manifest != null && manifest.isNewerThan(installed.buildNumber) ? manifest : null;
    } catch (_) {
      // Leave the installed app usable if the update service is unavailable.
      return null;
    }
  }

  static Uri? get _manifestUrl {
    final url = Uri.tryParse(_updateManifestUrl);
    return url != null && _isCompanyUpdateUrl(url) ? url : null;
  }

  static Future<InternalUpdateManifest?> _fetchManifest(Uri manifestUrl) async {
    // Use a dedicated client without the app's global certificate override.
    final client = _PlatformHttpOverrides().createHttpClient(null)
      ..connectionTimeout = _updateTimeout
      ..findProxy = (_) => 'DIRECT';
    try {
      return await _readManifest(client, manifestUrl).timeout(_updateTimeout);
    } finally {
      client.close(force: true);
    }
  }

  static Future<InternalUpdateManifest?> _readManifest(
    HttpClient client,
    Uri manifestUrl,
  ) async {
    final request = await client.getUrl(manifestUrl);
    request.followRedirects = false;
    request.headers.set(HttpHeaders.acceptHeader, 'application/json');
    final response = await request.close();
    if (response.statusCode != HttpStatus.ok ||
        response.contentLength > _manifestByteLimit) {
      return null;
    }

    final body = BytesBuilder(copy: false);
    await for (final chunk in response) {
      if (body.length + chunk.length > _manifestByteLimit) return null;
      body.add(chunk);
    }
    return InternalUpdateManifest.tryParse(
      utf8.decode(body.takeBytes()),
      manifestUrl,
    );
  }
}

class InternalUpdateDialog extends StatefulWidget {
  const InternalUpdateDialog({super.key, required this.manifest});

  final InternalUpdateManifest manifest;

  @override
  State<InternalUpdateDialog> createState() => _InternalUpdateDialogState();
}

class _InternalUpdateDialogState extends State<InternalUpdateDialog> {
  static const _installer = MethodChannel('com.tameer.client/internal_update');
  bool _installing = false;
  bool _permissionRequired = false;
  bool _failed = false;

  Future<void> _install() async {
    if (_installing) return;
    setState(() {
      _installing = true;
      _permissionRequired = false;
      _failed = false;
    });

    var opened = false;
    var permissionRequired = false;
    try {
      final manifest = widget.manifest;
      opened =
          await _installer.invokeMethod<bool>('installApk', {
            'url': manifest.apkUrl.toString(),
            'versionCode': manifest.versionCode,
            'sha256': manifest.sha256,
          }) ??
          false;
    } on PlatformException catch (error) {
      permissionRequired = error.code == 'install_permission_required';
    } catch (_) {
      // Keep the dialog actionable if native code cannot start the installer.
    }

    if (!mounted) return;
    setState(() {
      _installing = false;
      _permissionRequired = permissionRequired;
      _failed = !opened && !permissionRequired;
    });
  }

  @override
  Widget build(BuildContext context) {
    final arabic = Localizations.localeOf(context).languageCode == 'ar';
    final manifest = widget.manifest;
    final version = manifest.versionName;

    return PopScope(
      canPop: false,
      child: AlertDialog(
        title: Text(arabic ? 'يتوفر تحديث للتطبيق' : 'App update available'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                [
                  arabic
                      ? 'الإصدار $version متاح.'
                      : 'Version $version is available.',
                  if (manifest.releaseNotes.isNotEmpty) manifest.releaseNotes,
                  if (_permissionRequired)
                    arabic
                        ? 'اسمح لهذا التطبيق بتثبيت التحديثات في إعدادات Android، ثم عُد وحاول مرة أخرى.'
                        : 'Allow this app to install updates in Android settings, then return and retry.'
                  else if (_failed)
                    arabic
                        ? 'تعذّر تنزيل التحديث أو التحقق منه أو بدء تثبيته. تحقّق من اتصالك بشبكة الشركة وحاول مرة أخرى.'
                        : 'Could not download, verify, or open the update. Check your company network connection and retry.'
                  else
                    arabic
                        ? 'سينزّل التطبيق التحديث ويتحقق منه، ثم سيطلب Android تأكيد التثبيت.'
                        : 'The app downloads and verifies the update, then Android asks you to confirm installation.',
                ].join('\n\n'),
              ),
              if (_installing) ...[
                const SizedBox(height: 16),
                const LinearProgressIndicator(),
              ],
            ],
          ),
        ),
        actions: [
          FilledButton(
            onPressed: _installing ? null : _install,
            child: Text(arabic ? 'تحديث' : 'Update'),
          ),
        ],
      ),
    );
  }
}

class _PlatformHttpOverrides extends HttpOverrides {}

bool _isCompanyUpdateUrl(Uri uri) =>
    uri.scheme == 'http' &&
    uri.host == _updateHost &&
    uri.port == 80 &&
    !uri.authority.contains('@') &&
    !uri.hasQuery &&
    !uri.hasFragment;
