import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:foodking_kiosk/app/features/auth/screens/login_screen.dart';
import 'package:foodking_kiosk/app/features/cart/controllers/cart_controller.dart';
import 'package:foodking_kiosk/app/features/home/controllers/home_controller.dart';
import 'package:foodking_kiosk/app/features/home/screens/out_of_service_screen.dart';
import 'package:foodking_kiosk/app/features/language/controllers/language_controller.dart';
import 'package:foodking_kiosk/app/features/language/screens/language_screen.dart';
import 'package:foodking_kiosk/main.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';
import '../../../../helper/device_token.dart';
import '../../../../helper/notification_helper.dart';
import '../../../../theme/text_styles.dart';
import '../../../../util/images.dart';
import '../../auth/controllers/auth_controller.dart';
import '../../menu/controllers/menu_controller.dart';
import '../../menu/screens/menu_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final authController = Get.put(AuthController());
  final menuController = Get.put(MenuuController());
  final cartController = Get.put(CartController());
  final languageController = Get.put(LanguageController());
  final homeController = Get.put(HomeController());
  final formKey = GlobalKey<FormState>();

  NotificationHelper notificationHelper = NotificationHelper();

  DeviceToken deviceToken = DeviceToken();

  bool obsecure = true;
  bool mark = false;

  String? time;
  String? date;

  @override
  void initState() {
    notificationHelper.notificationPermission();
    deviceToken.getDeviceToken();
    time = formatTime(DateTime.now());
    date = formatDate(DateTime.now());
    Timer.periodic(Duration(seconds: 1), (Timer t) => getTime());
    authController.getConfiguration();
    cartController.getTableList();
    super.initState();
  }

  void getTime() {
    final DateTime now = DateTime.now();
    final String formattedTime = formatTime(now);
    final String formattedDate = formatDate(now);
    if (mounted) {
      setState(() {
        time = formattedTime;
        date = formattedDate;
      });
    }

    menuController.getCategoryList();
    languageController.getLanguage();
  }

  String formatTime(DateTime time) {
    return DateFormat('hh:mm a').format(time);
  }

  String formatDate(DateTime date) {
    return DateFormat('EEE, dd MMM yyyy').format(date);
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        systemNavigationBarColor: Colors.white,
        systemNavigationBarIconBrightness: Brightness.dark,
        statusBarIconBrightness: Brightness.dark,
        statusBarColor: Colors.transparent,
        statusBarBrightness: Brightness.dark,
      ),
      child: Scaffold(
        resizeToAvoidBottomInset: false,
        body: Container(
          height: double.infinity,
          width: double.infinity,
          decoration: BoxDecoration(
            image: DecorationImage(
              image: AssetImage(AppImages.loginBg),
              fit: BoxFit.fill,
            ),
          ),
          child: Obx(() {
            if (homeController.isStatusEnabled.value == false) {
              WidgetsBinding.instance.addPostFrameCallback((_) {
                Get.offAll(() => OutOfServiceScreen());
              });
            }
            if (homeController.isLogout.value == true) {
              WidgetsBinding.instance.addPostFrameCallback((_) {
                homeController.logout();
                Get.offAll(() => LoginScreen());
              });
            }
            return Stack(
              alignment: Alignment.bottomCenter,
              children: [
                Padding(
                  padding: EdgeInsets.only(top: 80.h, left: 48.w, right: 48.w),
                  child: Column(
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Image.asset(
                            AppImages.logoWhite,
                            height: 80.h,
                            width: 238.w,
                          ),
                          GestureDetector(
                            onTap: () {
                              Get.to(() => LanguageScreen());
                            },
                            child: Container(
                              decoration: BoxDecoration(
                                color: AppColors.whiteColor,
                                borderRadius: BorderRadius.circular(40.r),
                                border: Border.all(
                                  color: AppColors.borderColor,
                                  width: 1.w,
                                ),
                              ),
                              child: Padding(
                                padding: EdgeInsets.symmetric(
                                  horizontal: 36.w,
                                  vertical: 24.h,
                                ),
                                child: Row(
                                  children: [
                                    Image.asset(
                                      box
                                                  .read('languageCode')
                                                  .toString()
                                                  .toLowerCase() ==
                                              'bn'
                                          ? AppImages.bd
                                          : box
                                                  .read('languageCode')
                                                  .toString()
                                                  .toLowerCase() ==
                                              'en'
                                          ? AppImages.en
                                          : box
                                                  .read('languageCode')
                                                  .toString()
                                                  .toLowerCase() ==
                                              'ar'
                                          ? AppImages.ar
                                          : AppImages.en,
                                      height: 32.h,
                                      width: 32.w,
                                    ),
                                    SizedBox(width: 12.w),
                                    Text(
                                      box.read('selectedLanguageValue'),
                                      style: MediumStyles.s26s,
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                      SizedBox(height: 64.h),
                      Text(time ?? '---', style: SemiBoldStyles.s60w),
                      SizedBox(height: 24),
                      Text(date ?? '---', style: RegularStyles.s48w),
                    ],
                  ),
                ),
                Positioned(
                  // left: 80.w,
                  right: -306.w,
                  bottom: 304.h,
                  child: Image.asset(AppImages.homeImage, width: 1306.w),
                ),
                Positioned(
                  left: 48.w,
                  bottom: 1092.h,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('START_YOUR_ORDER'.tr, style: SemiBoldStyles.s100y),
                      Text('HERE'.tr, style: SemiBoldStyles.s100y),
                    ],
                  ),
                ),
                Positioned(
                  left: 0,
                  right: 0,
                  bottom: 0,
                  child: GestureDetector(
                    onTap: () {
                      Get.to(() => MenuScreen());
                    },
                    child: Container(
                      height: 224.h,
                      decoration: BoxDecoration(
                        image: DecorationImage(
                          image: AssetImage(AppImages.homeShadow),
                          colorFilter: ColorFilter.mode(
                            AppColors.primaryColor,
                            BlendMode.srcIn,
                          ),
                          fit: BoxFit.fill,
                        ),
                      ),
                      child: Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text('TAP_TO_EXPLORE'.tr, style: MediumStyles.s48w),
                            SizedBox(height: 8.h),
                            Text(
                              'TO_GET_DELICIOUSNESS'.tr,
                              style: MediumStyles.s32w,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            );
          }),
        ),
      ),
    );
  }
}
