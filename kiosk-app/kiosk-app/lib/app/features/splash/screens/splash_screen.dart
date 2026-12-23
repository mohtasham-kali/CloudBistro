import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:foodking_kiosk/app/features/home/screens/out_of_service_screen.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:get/get.dart';

import '../../auth/controllers/auth_controller.dart';
import '../../auth/screens/login_screen.dart';
import '../../home/screens/home_screen.dart';
import '../../../../main.dart';
import '../../../../util/images.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen> {
  final authController = Get.put(AuthController());
  @override
  void initState() {
    Timer(const Duration(seconds: 2), () {
      Get.offAll(
        () =>
            box.read('isLogedIn') != null && box.read('isLogedIn') != false
                ? box.read('status').toString() == '5'
                    ? HomeScreen()
                    : OutOfServiceScreen()
                : LoginScreen(),
      );
    });
    super.initState();
  }

  @override
  Widget build(BuildContext context) {
    return GetBuilder<AuthController>(
      builder: (controller) {
        final logo = controller.configData.themeLogo;
        return Scaffold(
          backgroundColor: AppColors.tenantPrimaryColor,
          body: Center(
            child: logo != null && logo.isNotEmpty
                ? Image.network(
                    logo,
                    height: 200.h,
                    fit: BoxFit.contain,
                    errorBuilder: (_, __, ___) => Image.asset(AppImages.logo, height: 200.h),
                  )
                : Image.asset(AppImages.logo, height: 200.h),
          ),
        );
      },
    );
  }
}
