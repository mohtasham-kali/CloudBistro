// ignore_for_file: empty_catches, unnecessary_new, prefer_const_constructors, no_leading_underscores_for_local_identifiers, depend_on_referenced_packages, unnecessary_null_comparison, avoid_print, unused_local_variable

import 'dart:convert';
import 'dart:io';
import 'dart:math';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:foodking_kiosk/app/features/home/screens/home_screen.dart';
import 'package:get/get.dart';
import 'package:path_provider/path_provider.dart';
import 'package:http/http.dart' as http;
import '../app/data/body/notification_body.dart';
import '../app/data/body/payload_model.dart';
import '../app/features/home/controllers/home_controller.dart';
import '../main.dart';

class NotificationHelper {
  void notificationPermission() async {
    FirebaseMessaging.instance.setForegroundNotificationPresentationOptions(
      alert: true,
      badge: true,
      sound: true,
    );
    NotificationSettings settings = await FirebaseMessaging.instance
        .requestPermission(
          alert: true,
          announcement: false,
          badge: true,
          carPlay: false,
          criticalAlert: false,
          provisional: false,
          sound: true,
        );
    if (settings.authorizationStatus == AuthorizationStatus.authorized) {
      debugPrint("User granted permission");
    } else if (settings.authorizationStatus == AuthorizationStatus.authorized) {
      debugPrint("User granted provisional permission");
    } else {
      debugPrint("User denied permission");
    }
  }

  static Future<void> initialize(
    FlutterLocalNotificationsPlugin flutterLocalNotificationsPlugin,
  ) async {
    var androidInitialize = AndroidInitializationSettings(
      '@mipmap/ic_launcher',
    );
    var iOSInitialize = new DarwinInitializationSettings();
    var initializationsSettings = new InitializationSettings(
      android: androidInitialize,
      iOS: iOSInitialize,
    );

    flutterLocalNotificationsPlugin.initialize(
      settings: initializationsSettings,
      onDidReceiveNotificationResponse: (payload) async {
        try {
          if (payload.payload != null && payload.payload != '') {
            PayLoadBody payLoadBody = PayLoadBody.fromJson(
              jsonDecode(payload.payload!),
            );

            if (payLoadBody.topicName == 'Order Notification') {
              Get.to(() => HomeScreen());
            }
          }
        } catch (e) {}
        return;
      },
    );

    FirebaseMessaging.onMessage.listen((RemoteMessage message) {
      HomeController homeController = Get.put(HomeController());
      NotificationHelper.showNotification(
        message,
        flutterLocalNotificationsPlugin,
        false,
      );

      try {
        if (message != null && message.data.isNotEmpty) {
          NotificationBody _notificationBody = convertNotification(
            message.data,
          );

          if (message.data['topicName'].toString() == 'kiosk-status-on') {
            homeController.isStatusEnabled.value = true;
            box.write('status', 5);
          } else {
            homeController.isStatusEnabled.value = false;
            box.write('status', 10);
          }

          if (message.data['topicName'].toString() ==
              'kiosk-logout-notification') {
            homeController.isLogout.value = true;
            box.write('isLogedIn', false);
          } else {
            homeController.isLogout.value = false;
            box.write('isLogedIn', true);
          }

          if (_notificationBody.topic == 'Order Notification') {
            Get.to(() => HomeScreen());
          }
        }
      } catch (e) {
        print(e.toString());
      }
    });

    FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage? message) {
      try {
        if (message != null && message.data.isNotEmpty) {
          NotificationBody _notificationBody = convertNotification(
            message.data,
          );

          if (_notificationBody.topic == 'general') {
            Get.to(() => HomeScreen());
          }
        }
      } catch (e) {
        print(e.toString());
      }
    });
  }

  static Future<void> showNotification(
    RemoteMessage message,
    FlutterLocalNotificationsPlugin fln,
    bool data,
  ) async {
    if (!GetPlatform.isIOS) {
      String? _title;
      String? _body;
      String? _image;
      String playLoad = jsonEncode(message.data);
      if (data) {
        _title = message.data['title'];
        _body = message.data['body'];
        _image =
            (message.data['image'] != null && message.data['image'].isNotEmpty)
                ? message.data['image']
                : null;
      } else {
        _title = message.notification!.title;
        _body = message.notification!.body;
        _image =
            (message.data['image'] != null && message.data['image'].isNotEmpty)
                ? message.data['image']
                : null;
        if (GetPlatform.isAndroid) {
          _image =
              (message.notification!.android!.imageUrl != null &&
                      message.notification!.android!.imageUrl!.isNotEmpty)
                  ? message.notification!.android!.imageUrl!.startsWith('http')
                      ? message.notification!.android!.imageUrl
                      : message.data['image']
                  : null;
        } else if (GetPlatform.isIOS) {
          _image =
              (message.notification!.apple!.imageUrl != null &&
                      message.notification!.apple!.imageUrl!.isNotEmpty)
                  ? message.notification!.apple!.imageUrl!.startsWith('http')
                      ? message.notification!.apple!.imageUrl
                      : message.data['image']
                  : null;
        }
      }

      if (_image != null && _image.isNotEmpty) {
        try {
          await showBigPictureNotificationHiddenLargeIcon(
            _title!,
            _body!,
            playLoad,
            _image,
            fln,
          );
        } catch (e) {
          await showBigTextNotification(_title!, _body!, playLoad, '', fln);
        }
      } else {
        await showBigTextNotification(_title!, _body!, playLoad, '', fln);
      }
    }
  }

  static Future<void> showBigTextNotification(
    String title,
    String body,
    String payload,
    String image,
    FlutterLocalNotificationsPlugin fln,
  ) async {
    BigTextStyleInformation bigTextStyleInformation = BigTextStyleInformation(
      body,
      htmlFormatBigText: true,
      contentTitle: title,
      htmlFormatContentTitle: true,
    );

    AndroidNotificationDetails androidPlatformChannelSpecifics =
        AndroidNotificationDetails(
          Random.secure().nextInt(10000).toString(),
          'High Importance Notifications',
          importance: Importance.max,
          priority: Priority.max,
        );
    NotificationDetails platformChannelSpecifics = NotificationDetails(
      android: androidPlatformChannelSpecifics,
    );
    await fln.show(
      id: 1,
      title: title,
      body: body,
      notificationDetails: platformChannelSpecifics,
      payload: payload,
    );
  }

  static Future<void> showBigPictureNotificationHiddenLargeIcon(
    String title,
    String body,
    String payload,
    String image,
    FlutterLocalNotificationsPlugin fln,
  ) async {
    final String largeIconPath = await _downloadAndSaveFile(image, 'largeIcon');
    final String bigPicturePath = await _downloadAndSaveFile(
      image,
      'bigPicture',
    );
    final BigPictureStyleInformation bigPictureStyleInformation =
        BigPictureStyleInformation(
          FilePathAndroidBitmap(bigPicturePath),
          hideExpandedLargeIcon: true,
          contentTitle: title,
          htmlFormatContentTitle: true,
          summaryText: body,
          htmlFormatSummaryText: true,
        );

    AndroidNotificationDetails androidPlatformChannelSpecifics =
        AndroidNotificationDetails(
          Random.secure().nextInt(10000).toString(),
          'High Importance Notifications',
          importance: Importance.max,
          priority: Priority.max,
          largeIcon: FilePathAndroidBitmap(largeIconPath),
          styleInformation: bigPictureStyleInformation,
        );
    NotificationDetails platformChannelSpecifics = NotificationDetails(
      android: androidPlatformChannelSpecifics,
    );
    await fln.show(
      id: 1,
      title: title,
      body: body,
      notificationDetails: platformChannelSpecifics,
      payload: payload,
    );
  }

  static NotificationBody convertNotification(Map<String, dynamic> data) {
    return NotificationBody.fromJson(data);
  }

  static Future<String> _downloadAndSaveFile(
    String url,
    String fileName,
  ) async {
    final Directory directory = await getApplicationDocumentsDirectory();
    final String filePath = '${directory.path}/$fileName';
    final http.Response response = await http.get(Uri.parse(url));
    final File file = File(filePath);
    await file.writeAsBytes(response.bodyBytes);
    return filePath;
  }
}
