import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/services/internal_app_updater.dart';

void main() {
  const origin = 'http://192.168.220.17';
  final manifestUrl = Uri.parse('$origin/mobile-updates/latest.json');

  Map<String, Object?> data() => {
    'versionCode': 12,
    'versionName': '1.1.3-test',
    'apkUrl': '$origin/mobile-updates/tameer-internal-v12.apk',
    'releaseNotes': 'Internal fixes.',
  };

  InternalUpdateManifest? parse(Map<String, Object?> json) =>
      InternalUpdateManifest.tryParse(jsonEncode(json), manifestUrl);

  test('compares Android build numbers instead of display versions', () {
    final manifest = parse(data())!;
    expect(manifest.isNewerThan('9'), isTrue);
    expect(manifest.isNewerThan('12'), isFalse);
    expect(manifest.isNewerThan('13'), isFalse);
    expect(manifest.isNewerThan('1.1.2'), isFalse);
  });

  test('rejects an invalid manifest or security-sensitive field', () {
    expect(InternalUpdateManifest.tryParse('invalid', manifestUrl), isNull);
    expect(InternalUpdateManifest.tryParse('[]', manifestUrl), isNull);
    expect(parse(data()..['versionCode'] = '12'), isNull);
    expect(parse(data()..['versionCode'] = 12.0), isNull);
    expect(parse(data()..['versionCode'] = 0), isNull);
    expect(parse(data()..['versionCode'] = 0x80000000), isNull);
    expect(parse(data()..['versionName'] = ''), isNull);
    expect(parse(data()..remove('releaseNotes')), isNull);
    expect(parse(data()..['sha256'] = 'bad-checksum'), isNull);
  });

  test('accepts a missing or well-formed optional checksum', () {
    expect(parse(data())?.sha256, isNull);
    final checksum = List.filled(64, 'A').join();
    expect(
      parse(data()..['sha256'] = checksum)?.sha256,
      checksum.toLowerCase(),
    );
  });

  test('rejects manifests from outside the exact company HTTP origin', () {
    for (final url in [
      'http://updates.example.test/mobile-updates/latest.json',
      'http://192.168.220.18/mobile-updates/latest.json',
      'http://192.168.220.17:8080/mobile-updates/latest.json',
      'http://192.168.220.17.example.test/mobile-updates/latest.json',
      'http://user@192.168.220.17/mobile-updates/latest.json',
      '$origin/mobile-updates/latest.json?x=1',
    ]) {
      final uri = Uri.parse(url);
      final body = jsonEncode(
        data()..['apkUrl'] = uri.resolve('tameer-internal-v12.apk').toString(),
      );
      expect(InternalUpdateManifest.tryParse(body, uri), isNull, reason: url);
    }
  });

  test('accepts only the expected versioned APK beside the manifest', () {
    for (final url in [
      'https://192.168.220.17/mobile-updates/tameer-internal-v12.apk',
      'http://192.168.220.18/mobile-updates/tameer-internal-v12.apk',
      'http://192.168.220.17:81/mobile-updates/tameer-internal-v12.apk',
      '$origin/other/tameer-internal-v12.apk',
      '$origin/mobile-updates/tameer-internal-v13.apk',
      'http://user@192.168.220.17/mobile-updates/tameer-internal-v12.apk',
      '$origin/mobile-updates/tameer-internal-v12.apk?download=1',
      '$origin/mobile-updates/tameer-internal-v12.apk#fragment',
      './tameer-internal-v12.apk',
    ]) {
      expect(parse(data()..['apkUrl'] = url), isNull, reason: url);
    }
    expect(
      parse(data())?.apkUrl,
      manifestUrl.resolve('tameer-internal-v12.apk'),
    );
  });
}
