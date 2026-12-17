import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

// P1-16 (MOB-01, MOB-10): the app checks TLS certificates, and nothing reaches the device log
// through print() in a release build (tokens, passwords, notification payloads were printed).
void main() {
  final appFiles = Directory('lib')
      .listSync(recursive: true)
      .whereType<File>()
      .where((file) => file.path.endsWith('.dart'))
      .toList();

  String relative(File file) => file.path.replaceAll('\\', '/');

  test('the app code is found', () {
    expect(appFiles, isNotEmpty);
  });

  test('no code accepts every TLS certificate', () {
    for (final file in appFiles) {
      final source = file.readAsStringSync();
      expect(source.contains('badCertificateCallback'), isFalse, reason: relative(file));
      expect(source.contains('HttpOverrides.global'), isFalse, reason: relative(file));
    }
  });

  test('no print() in the app code', () {
    final printCall = RegExp(r'(^|[^A-Za-z0-9_.])print\(', multiLine: true);
    final offenders = <String>[];
    for (final file in appFiles) {
      final path = relative(file);
      final lines = file.readAsLinesSync();
      for (var i = 0; i < lines.length; i++) {
        if (printCall.hasMatch(lines[i])) offenders.add('$path:${i + 1}');
      }
    }
    expect(offenders, isEmpty);
  });

  // SEC-15 (owner decision 2026-12-15): accounts are made by admins only. The server dropped
  // POST /auth/register and the public GET /auth/sites, so the app has no sign-up screens and
  // no calls to them.
  test('the app has no sign-up', () {
    final offenders = <String>[];
    for (final file in appFiles) {
      final path = relative(file);
      if (path.contains('/l10n/')) continue;
      final source = file.readAsStringSync();
      for (final word in ['/auth/register', '/auth/sites', 'SignupRoute', 'SignupPage', 'SignupDto']) {
        if (source.contains(word)) offenders.add('$path: $word');
      }
    }
    expect(offenders, isEmpty);
    expect(Directory('lib/features/auth/sign_up').existsSync(), isFalse);
  });
}
