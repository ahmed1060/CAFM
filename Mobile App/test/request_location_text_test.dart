import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/features/requests/details/request_details_page.dart';

void main() {
  test('a request without a location never shows the word null', () {
    expect(locationText(), '-');
    expect(locationText(subLocation: ' ', building: 'Tower A'), 'Tower A');
    expect(locationText(subLocation: 'Room 12', building: 'Tower A', floor: '3'), 'Room 12, Tower A, 3');
  });
}
