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
      // The sign-up screens are removed by Track A after the Phase 1 merge, and Track B doesn't
      // change them (decision of 2026-12-15, docs/v2/PHASE-1-LOG-B.md).
      if (path.contains('/features/auth/sign_up/')) continue;
      final lines = file.readAsLinesSync();
      for (var i = 0; i < lines.length; i++) {
        if (printCall.hasMatch(lines[i])) offenders.add('$path:${i + 1}');
      }
    }
    expect(offenders, isEmpty);
  });
}
