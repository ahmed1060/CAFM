import 'dart:async';
import 'dart:math';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart' hide ModalBottomSheetRoute;
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import '../../../domain/entities/notification/notification_content.dart';
import '../../di/injection_container.dart';
import '../../routes/app_router.dart';
import '../../../domain/gateways/local/local_gateway.dart';
import '../../utils/app_constants.dart';

class AppNotifications {
  final PRIMARY_CHANNEL_ID = "high_importance_channel";
  final notificationId = Random().nextInt(10000);
  final _GENERAL = "general";
  final flutterLocalNotificationsPlugin = FlutterLocalNotificationsPlugin();

  init(FirebaseMessaging messaging) async {
    if (!(AppConstants.isInternalBuild &&
        defaultTargetPlatform == TargetPlatform.android)) {
      await messaging.subscribeToTopic(_GENERAL);
    }

    const initializationSettingsAndroid =
        AndroidInitializationSettings('@mipmap/launcher_icon');

    const initializationSettingsIOS = DarwinInitializationSettings(
      requestSoundPermission: true,
      requestBadgePermission: true,
      requestAlertPermission: true,
    );

    const initializationSettings = InitializationSettings(
        android: initializationSettingsAndroid, iOS: initializationSettingsIOS);
    await flutterLocalNotificationsPlugin.initialize(settings: initializationSettings,
        onDidReceiveNotificationResponse: notificationTap,
        onDidReceiveBackgroundNotificationResponse: notificationTapBackground);
    flutterLocalNotificationsPlugin
        .resolvePlatformSpecificImplementation<
            IOSFlutterLocalNotificationsPlugin>()
        ?.requestPermissions(
          alert: true,
          badge: true,
          sound: true,
        );
    AndroidNotificationChannel channel = AndroidNotificationChannel(
      PRIMARY_CHANNEL_ID, // id
      'High Importance Notifications', // title
      importance: Importance.max,
    );
    await flutterLocalNotificationsPlugin
        .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>()
        ?.createNotificationChannel(channel);
  }

  showNotification(String title, String body) async {
    final androidNotificationDetails = AndroidNotificationDetails(
      PRIMARY_CHANNEL_ID,
      'Messages',
      channelDescription: "Messages Notification",
      playSound: true,
      priority: Priority.high,
      importance: Importance.high,
    );

    const iOSNotificationDetails = DarwinNotificationDetails(
        presentAlert: true,
        presentBadge: true,
        presentSound: true,
        badgeNumber: 0);

    final platformChannelSpecifics = NotificationDetails(
        android: androidNotificationDetails, iOS: iOSNotificationDetails);

    await flutterLocalNotificationsPlugin.show(
      id: notificationId,
      title: title,
      body: body,
      notificationDetails: platformChannelSpecifics,
    );
  }

  showNotificationData(Map<String, dynamic> data, BuildContext? context) async {
    final content = getNotificationContent(data);
    if (content != null) {
      StyleInformation? styleInformation;
      if (content.image.isNotEmpty) {
        styleInformation = BigPictureStyleInformation(
            FilePathAndroidBitmap(content.image),
            contentTitle: content.title);
      } else {
        styleInformation =
            BigTextStyleInformation(content.body, contentTitle: content.title);
      }

      final androidNotificationDetails = AndroidNotificationDetails(
          PRIMARY_CHANNEL_ID, 'Messages',
          channelDescription: "Messages Notification",
          playSound: true,
          priority: Priority.high,
          importance: Importance.high,
          styleInformation: styleInformation);

      const iOSNotificationDetails = DarwinNotificationDetails(
        presentAlert: true,
        presentBadge: true,
        presentSound: true,
        badgeNumber: 0,
      );

      final platformChannelSpecifics = NotificationDetails(
          android: androidNotificationDetails, iOS: iOSNotificationDetails);
      await flutterLocalNotificationsPlugin.show(
          id: notificationId,title:  content.title,body:  content.body, notificationDetails: platformChannelSpecifics,
          payload: content.deepLink);

    }
  }

  cancelAll() async{
    await flutterLocalNotificationsPlugin.cancelAll();
  }

  /// At sign-out: stop the "general" topic and remove the notifications already shown
  /// (P1-21, MOB-07).
  Future<void> signOut() async {
    await flutterLocalNotificationsPlugin.cancelAll();
    if (Firebase.apps.isNotEmpty) {
      // Not waited for: with no network Firebase answers only when it is back, and sign-out
      // stayed on its loading ring until the app was reopened.
      unawaited(
        FirebaseMessaging.instance
            .unsubscribeFromTopic(_GENERAL)
            .catchError((Object _) {}),
      );
    }
  }

  /// A tapped notification opens the notifications list, when someone is signed in
  /// (P1-21, MOB-09). The backend's push carries only a title and a body, no record to
  /// open; P1-35 adds per-kind screens.
  ///
  /// A tap that starts the app arrives while the splash is up, and leaving the splash replaces
  /// every page: the list opened then was lost. It waits for [splashLeft].
  static void openFromNotification() {
    if (!_splashLeft) {
      _openAfterSplash = true;
      return;
    }
    openList();
  }

  static bool _splashLeft = false;
  static bool _openAfterSplash = false;

  /// The splash has put its next page in place; opens the list if a tap was waiting.
  static void splashLeft() {
    _splashLeft = true;
    if (!_openAfterSplash) return;
    _openAfterSplash = false;
    openList();
  }

  @visibleForTesting
  static void Function() openList = _openNotificationsList;

  @visibleForTesting
  static void resetForTesting() {
    _splashLeft = false;
    _openAfterSplash = false;
    openList = _openNotificationsList;
  }

  static void _openNotificationsList() {
    try {
      if (getIt<LocalGateway>().getToken().isEmpty) return;
      getIt<AppRouter>().push(const NotificationsRoute());
    } catch (_) {}
  }

  AppNotificationContent? getNotificationContent(Map<String, dynamic> data) {
    try {
      // The title is the title (it used to be `type`, which the backend never sends, so
      // every notification shown by the app had an empty title: P1-21, MOB-09).
      final title = data["title"]?.toString() ?? "";
      final body = data["body"]?.toString() ?? "";
      final deepLink = (data["deepLink"] ?? data["type"])?.toString() ?? "";
      final image = data["image"]?.toString() ?? "";

      return AppNotificationContent(title, body, deepLink, image);
    } on Exception catch (e) {
      if (kDebugMode) {
        debugPrint('Notification failed: $e');
      }
      return null;
    }
  }

  void notificationTap(NotificationResponse notificationResponse) async {
    openFromNotification();
    try {
      // final context = AppState.mainAppKey.currentContext;
      // if (context != null) {
      //   if (notificationResponse.payload?.isNotEmpty == true) {
      //     // NavigaitonExtension.goToTargetRequest(
      //     //     context, notificationResponse.payload!, "");
      //   } else {
      //     context.ro
      //   }
      // }
    } catch (e) {}
  }
}

@pragma('vm:entry-point')
void notificationTapBackground(NotificationResponse notificationResponse) {
  try {
    // final context = AppState.mainAppKey.currentContext;
    // if (context != null) {
    //   if (notificationResponse.payload?.isNotEmpty == true) {
    //     // NavigaitonExtension.goToTargetRequest(
    //     //     context, notificationResponse.payload!, "");
    //   } else {
    //     NavigaitonExtension.pushToPage(context, SplashScreen.routeName);
    //   }
    // }
  } catch (e) {}
}
