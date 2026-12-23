import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import 'app/data/body/notification_body.dart';
import 'helper/notification_helper.dart';
import 'helper/version_policy_helper.dart';
import 'language/language.dart';
import 'app/features/splash/screens/splash_screen.dart';
import 'util/constants.dart';

final FlutterLocalNotificationsPlugin flutterLocalNotificationsPlugin =
    FlutterLocalNotificationsPlugin();
dynamic langValue;
final box = GetStorage();


final Color _tenantPrimaryColor = Color(int.parse(
  const String.fromEnvironment('CLOUDBISTRO_PRIMARY_COLOR', defaultValue: 'FF2563EB'),
  radix: 16,
));

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await GetStorage.init();
  if (bool.fromEnvironment('CLOUDBISTRO_FIREBASE_ENABLED', defaultValue: true)) {
    await Firebase.initializeApp();
  }

  SystemChrome.setPreferredOrientations([
    DeviceOrientation.portraitUp,
    DeviceOrientation.portraitDown,
  ]);

  langValue = const Locale('en', null);

  if (box.read('languageCode') != null) {
    langValue = Locale(box.read('languageCode'), null);
  } else {
    langValue = const Locale('en', null);
    box.write('languageCode', 'en');
    box.write('selectedLanguageValue', 'English');
  }

  // ignore: unused_local_variable
  NotificationBody? body;
  try {
    final RemoteMessage? remoteMessage =
        await FirebaseMessaging.instance.getInitialMessage();
    if (remoteMessage != null) {
      body = NotificationHelper.convertNotification(remoteMessage.data);
    }
    await NotificationHelper.initialize(flutterLocalNotificationsPlugin);
  } catch (e) {
    debugPrint(e.toString());
  }

  runApp(const MyApp());
  WidgetsBinding.instance.addPostFrameCallback((_) {
    VersionPolicyHelper.check();
  });
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return ScreenUtilInit(
      designSize: const Size(1080, 1920),
      builder:
          ((context, child) => GetMaterialApp(
            title: const String.fromEnvironment('CLOUDBISTRO_APP_NAME', defaultValue: 'FoodKing Kiosk'),
            debugShowCheckedModeBanner: false,
            translations: Languages(),
            locale: langValue,
            theme: ThemeData(useMaterial3: false, primaryColor: _tenantPrimaryColor, colorScheme: ColorScheme.fromSeed(seedColor: _tenantPrimaryColor)),
            home: SplashScreen(),
          )),
    );
  }
}
