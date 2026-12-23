// ignore_for_file: unused_local_variable

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import 'app/data/model/body/notification_body.dart';
import 'app/modules/auth/bindings/auth_binding.dart';
import 'app/routes/app_pages.dart';
import 'helper/notification_helper.dart';
import 'helper/version_policy_helper.dart';
import 'localization/language.dart';

final FlutterLocalNotificationsPlugin flutterLocalNotificationsPlugin =
    FlutterLocalNotificationsPlugin();


final Color _tenantPrimaryColor = Color(int.parse(
  const String.fromEnvironment('CLOUDBISTRO_PRIMARY_COLOR', defaultValue: 'FF2563EB'),
  radix: 16,
));

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  if (bool.fromEnvironment('CLOUDBISTRO_FIREBASE_ENABLED', defaultValue: true)) {
    await Firebase.initializeApp();
  }
  await GetStorage.init();
  final box = GetStorage();
  SystemChrome.setEnabledSystemUIMode(
    SystemUiMode.manual,
    overlays: [SystemUiOverlay.top, SystemUiOverlay.bottom],
  );
  SystemChrome.setPreferredOrientations([
    DeviceOrientation.portraitUp,
    DeviceOrientation.portraitDown,
  ]);
  NotificationBody? body;
  try {
    final RemoteMessage? remoteMessage = await FirebaseMessaging.instance
        .getInitialMessage();
    if (remoteMessage != null) {
      body = NotificationHelper.convertNotification(remoteMessage.data);
    }
    await NotificationHelper.initialize(flutterLocalNotificationsPlugin);
  } catch (e) {
    debugPrint(e.toString());
  }
  dynamic langValue = const Locale('en', null);
  if (box.read('languageCode') != null) {
    langValue = Locale(box.read('languageCode'), null);
  } else {
    langValue = const Locale('en', null);
  }
  runApp(
    ScreenUtilInit(
      designSize: const Size(360, 800),
      builder: ((context, child) => GetMaterialApp(
        debugShowCheckedModeBanner: false,
        title: const String.fromEnvironment('CLOUDBISTRO_APP_NAME', defaultValue: 'FoodKing - Delivery Boy'),
        translations: Languages(),
        theme: ThemeData(useMaterial3: false, primaryColor: _tenantPrimaryColor, colorScheme: ColorScheme.fromSeed(seedColor: _tenantPrimaryColor)),
        locale: langValue,
        initialRoute: AppPages.INITIAL,
        getPages: AppPages.routes,
        initialBinding: AuthBinding(),
      )),
    ),
  );
  WidgetsBinding.instance.addPostFrameCallback((_) {
    VersionPolicyHelper.check();
  });
}
