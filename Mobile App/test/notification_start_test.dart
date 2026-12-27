import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/services/firebase/app_notification.dart';

/// Tapping a notification that starts the app: the list opens after the splash, once.
void main() {
  var opened = 0;

  setUp(() {
    AppNotifications.resetForTesting();
    opened = 0;
    AppNotifications.openList = () => opened++;
  });

  tearDown(AppNotifications.resetForTesting);

  test('a tap during the splash waits for it, and opens the list once', () {
    AppNotifications.openFromNotification();
    expect(opened, 0);

    AppNotifications.splashLeft();
    expect(opened, 1);

    AppNotifications.splashLeft();
    expect(opened, 1);
  });

  test('a normal start opens nothing', () {
    AppNotifications.splashLeft();
    expect(opened, 0);
  });

  test('a tap while the app is open opens the list at once', () {
    AppNotifications.splashLeft();
    AppNotifications.openFromNotification();
    expect(opened, 1);
  });
}
