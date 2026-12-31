import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:tameer_client/core/utils/time_date_helpers.dart';

// The cards once showed the server's text as it came: "2026-12-30 13:06:01".
void main() {
  setUpAll(initializeDateFormatting);

  test('a card writes the time the way people read it', () {
    expect(
      TimeDateHelper.cardTime('2026-12-30 13:06:01', 'en').replaceAll('\u202f', ' '),
      '30 Dec 2026, 1:06 PM',
    );
    expect(TimeDateHelper.cardTime('2026-12-30 13:06:01', 'ar'), contains('ديسمبر'));
  });

  test('words from the server stay as they are, and nothing stays nothing', () {
    expect(TimeDateHelper.cardTime('2 days ago', 'en'), '2 days ago');
    expect(TimeDateHelper.cardTime(null, 'en'), '');
  });
}
