import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:foodking_kiosk/app/features/home/controllers/home_controller.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:foodking_kiosk/util/images.dart';
import 'package:get/get.dart';

import '../../auth/screens/login_screen.dart';
import 'home_screen.dart';

class OutOfServiceScreen extends StatefulWidget {
  const OutOfServiceScreen({super.key});

  @override
  State<OutOfServiceScreen> createState() => _OutOfServiceScreenState();
}

class _OutOfServiceScreenState extends State<OutOfServiceScreen> {
  final homeController = Get.put(HomeController());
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
        backgroundColor: AppColors.whiteColor,
        body: Padding(
          padding: EdgeInsets.symmetric(horizontal: 215.w),
          child: Obx(() {
            if (homeController.isStatusEnabled.value == true) {
              WidgetsBinding.instance.addPostFrameCallback((_) {
                Get.offAll(() => HomeScreen());
              });
            }
            if (homeController.isLogout.value == true) {
              WidgetsBinding.instance.addPostFrameCallback((_) {
                homeController.logout();
                Get.offAll(() => LoginScreen());
              });
            }
            return Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Image.asset(
                    AppImages.outOfService,
                    height: 600.h,
                    width: 650.w,
                  ),
                  SizedBox(height: 65.h),
                  Text('OUT_OF_SERVICE'.tr, style: RegularStyles.s42s),
                  SizedBox(height: 32.h),
                  Text(
                    'SORRY'.tr,
                    textAlign: TextAlign.center,
                    style: RegularStyles.s32s,
                  ),
                ],
              ),
            );
          }),
        ),
      ),
    );
  }
}
