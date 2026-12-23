import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';
import '../../../../main.dart';
import '../../../../theme/colors.dart';
import '../../../../theme/text_styles.dart';
import '../../../../util/images.dart';
import '../../../../util/validator.dart';
import '../../../../widgets/loader.dart';
import '../../../../widgets/textfield_widget.dart';
import '../../language/screens/language_screen.dart';
import '../controllers/auth_controller.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  AuthController authController = Get.put(AuthController());
  final formKey = GlobalKey<FormState>();

  bool obsecure = true;
  bool mark = false;

  String? time;
  String? date;

  @override
  void initState() {
    time = formatTime(DateTime.now());
    date = formatDate(DateTime.now());
    Timer.periodic(Duration(seconds: 1), (Timer t) => getTime());
    super.initState();
  }

  void getTime() {
    final DateTime now = DateTime.now();
    final String formattedTime = formatTime(now);
    final String formattedDate = formatDate(now);
    setState(() {
      time = formattedTime;
      date = formattedDate;
    });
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
      child: GetBuilder<AuthController>(
        builder:
            (authController) => Stack(
              children: [
                Scaffold(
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
                    child: Stack(
                      children: [
                        Padding(
                          padding: EdgeInsets.only(
                            top: 80.h,
                            left: 48.w,
                            right: 48.w,
                          ),
                          child: Column(
                            children: [
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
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
                                        borderRadius: BorderRadius.circular(
                                          40.r,
                                        ),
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
                              SizedBox(height: 24.h),
                              Text(date ?? '---', style: RegularStyles.s48w),
                            ],
                          ),
                        ),
                        Positioned(
                          bottom: 0,
                          left: 0,
                          right: 0,
                          child: Padding(
                            padding: MediaQuery.of(context).viewInsets,
                            child: Stack(
                              children: [
                                Container(
                                  height: 1250.h,
                                  decoration: BoxDecoration(
                                    color: AppColors.whiteColor,
                                    borderRadius: BorderRadius.only(
                                      topLeft: Radius.circular(64.r),
                                      topRight: Radius.circular(64.r),
                                    ),
                                  ),
                                  child: Padding(
                                    padding: EdgeInsets.all(48.r),
                                    child: Form(
                                      key: formKey,
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Center(
                                            child: Image.asset(
                                              AppImages.loginImage,
                                              height: 370.h,
                                            ),
                                          ),
                                          SizedBox(height: 64.h),
                                          Text(
                                            'LOGIN_TEXT'.tr,
                                            style: MediumStyles.s70s,
                                          ),
                                          SizedBox(height: 64.h),
                                          Text(
                                            'USERNAME'.tr,
                                            style: MediumStyles.s32s,
                                          ),
                                          SizedBox(height: 16.h),
                                          TextFieldWidget(
                                            controller:
                                                authController
                                                    .usernameController,
                                            obsecure: false,
                                            keyboardType: TextInputType.text,
                                            validator:
                                                (username) =>
                                                    Validator().form(username),
                                          ),
                                          SizedBox(height: 48.h),
                                          Text(
                                            'PASSWORD'.tr,
                                            style: MediumStyles.s32s,
                                          ),
                                          SizedBox(height: 16.h),
                                          TextFieldWidget(
                                            controller:
                                                authController
                                                    .passwordController,
                                            obsecure: obsecure,
                                            isSuffixIcon: true,
                                            keyboardType: TextInputType.text,
                                            validator:
                                                (password) => Validator()
                                                    .password(password),
                                            suffixIcon: Padding(
                                              padding: EdgeInsets.only(
                                                right: 24.w,
                                                bottom: 7.h,
                                              ),
                                              child: IconButton(
                                                icon: Icon(
                                                  obsecure == true
                                                      ? Icons.visibility
                                                      : Icons.visibility_off,
                                                  color: AppColors.grayColor,
                                                  size: 35.sp,
                                                ),
                                                onPressed: () {
                                                  setState(() {
                                                    obsecure = !obsecure;
                                                  });
                                                },
                                              ),
                                            ),
                                          ),
                                          SizedBox(height: 64.h),
                                        ],
                                      ),
                                    ),
                                  ),
                                ),
                                Positioned(
                                  bottom: 0,
                                  left: 0,
                                  right: 0,
                                  child: GestureDetector(
                                    onTap: () {
                                      setState(() {
                                        if (formKey.currentState!.validate()) {
                                          authController.login(
                                            authController
                                                .usernameController
                                                .text,
                                            authController
                                                .passwordController
                                                .text,
                                          );
                                        }
                                      });
                                    },
                                    child: Container(
                                      height: 178.h,
                                      width: double.infinity,
                                      decoration: BoxDecoration(
                                        gradient: LinearGradient(
                                          begin: Alignment.topCenter,
                                          end: Alignment.bottomCenter,
                                          colors: [
                                            AppColors.whiteColor,
                                            AppColors.buttonShadow,
                                          ],
                                        ),
                                      ),
                                      child: Center(
                                        child: Text(
                                          'LOGIN_TO_KIOSK'.tr,
                                          textAlign: TextAlign.center,
                                          style: MediumStyles.s42p,
                                          maxLines: 1,
                                          overflow: TextOverflow.fade,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                authController.loader
                    ? Positioned(
                      child: Container(
                        height: MediaQuery.of(context).size.height,
                        width: MediaQuery.of(context).size.width,
                        color: Colors.white60,
                        child: const Center(child: LoaderCircle()),
                      ),
                    )
                    : const SizedBox.shrink(),
              ],
            ),
      ),
    );
  }
}
