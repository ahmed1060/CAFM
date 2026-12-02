import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import 'app_notification.dart';

class FcmService {
  FirebaseMessaging get messaging => FirebaseMessaging.instance;

  Future init(context) async {
    if (Firebase.apps.isEmpty) return;
    await _requestNotificationPermission();
    await AppNotifications().init(messaging);
    FirebaseMessaging.onMessage.listen((RemoteMessage message) {
      if (message.data.isNotEmpty) {
        print('Message data : ${message.data}');
        AppNotifications().showNotificationData(message.data, context);
      }else if (message.notification != null) {
        print('Message notification : ${message.notification}');
        AppNotifications().showNotification(
          message.notification?.title ?? "",
          message.notification?.body ?? "",
        );
      }

    });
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
    await messaging.setForegroundNotificationPresentationOptions(
          alert: true, // Required to display a heads up notification
          badge: true,
          sound: true,
        );
    print('User granted permission: ${settings.authorizationStatus}');
  }

  Future<String> getFcmToken() async {
    if (Firebase.apps.isEmpty) return '';
    String? fcmToken;
    try {
      fcmToken = await messaging.getToken();
    } catch (e) {
      if (kDebugMode) {
        print(e);
      }
    }
    return fcmToken ?? "";
  }
}
