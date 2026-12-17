import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import 'app_notification.dart';

class FcmService {
  FirebaseMessaging get messaging => FirebaseMessaging.instance;

  // init() is called from a build method: listen once, or every rebuild adds a listener and
  // each message is shown again (P1-21, MOB-09).
  static bool _listening = false;

  Future init(context) async {
    if (Firebase.apps.isEmpty) return;
    if (_listening) return;
    _listening = true;
    await _requestNotificationPermission();
    await AppNotifications().init(messaging);
    FirebaseMessaging.onMessage.listen((RemoteMessage message) {
      if (message.data.isNotEmpty) {
        AppNotifications().showNotificationData(message.data, context);
      }else if (message.notification != null) {
        AppNotifications().showNotification(
          message.notification?.title ?? "",
          message.notification?.body ?? "",
        );
      }

    });
    // A tap on a notification shown by the system opens the app on the notifications list.
    FirebaseMessaging.onMessageOpenedApp.listen((_) {
      AppNotifications.openFromNotification();
    });
    final initial = await messaging.getInitialMessage();
    if (initial != null) AppNotifications.openFromNotification();
  }

  Future _requestNotificationPermission() async {
    final settings = await messaging.requestPermission(
      alert: true,
      announcement: false,
      badge: true,
      carPlay: false,
      criticalAlert: false,
      provisional: false,
      sound: true,
    );
    // In the foreground the app shows its own notification (onMessage above); the system's
    // banner on top of it was the duplicate on iOS (P1-21, MOB-09).
    await messaging.setForegroundNotificationPresentationOptions(
          alert: false,
          badge: true,
          sound: false,
        );
  }

  Future<String> getFcmToken() async {
    if (Firebase.apps.isEmpty) return '';
    String? fcmToken;
    try {
      fcmToken = await messaging.getToken();
    } catch (e) {
      if (kDebugMode) {
        debugPrint('FCM token unavailable: $e');
      }
    }
    return fcmToken ?? "";
  }
}
