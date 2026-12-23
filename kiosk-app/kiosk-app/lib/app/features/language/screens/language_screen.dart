import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:foodking_kiosk/util/icons.dart';
import 'package:get/get.dart';
import '../../../../theme/colors.dart';
import '../../../../theme/text_styles.dart';
import '../../../../util/images.dart';
import '../controllers/language_controller.dart';
import '../widgets/language_widget.dart';

class LanguageScreen extends StatefulWidget {
  const LanguageScreen({super.key});

  @override
  State<LanguageScreen> createState() => _LanguageScreenState();
}

class _LanguageScreenState extends State<LanguageScreen> {
  LanguageController languageController = Get.put(LanguageController());

  @override
  void initState() {
    languageController.getLanguage();
    super.initState();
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
      child: GetBuilder<LanguageController>(
        builder:
            (languageController) => Scaffold(
              backgroundColor: AppColors.whiteColor,
              body: Padding(
                padding: EdgeInsets.only(top: 80.h, left: 48.w, right: 48.r),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.start,
                      children: [
                        GestureDetector(
                          onTap: () {
                            Get.back();
                          },
                          child: Container(
                            decoration: BoxDecoration(
                              color: AppColors.whiteColor,
                              borderRadius: BorderRadius.circular(40.r),
                              border: Border.all(
                                color: AppColors.primaryColor,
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
                                  SvgPicture.asset(
                                    AppIcons.back,
                                    color: AppColors.primaryColor,
                                    height: 32.h,
                                    width: 32.w,
                                  ),
                                  SizedBox(width: 12.w),
                                  Text('BACK'.tr, style: MediumStyles.s26p),
                                ],
                              ),
                            ),
                          ),
                        ),
                        SizedBox(width: 203.w),
                        Image.asset(AppImages.logo, height: 80.h, width: 238.w),
                      ],
                    ),
                    SizedBox(height: 48.h),
                    Text('SELECT_LANGUAGE'.tr, style: SemiBoldStyles.s42s),
                    SizedBox(height: 48.h),
                    ListView.builder(
                      itemCount: languageController.languageDataList.length,
                      shrinkWrap: true,
                      padding: EdgeInsets.zero,
                      physics: const NeverScrollableScrollPhysics(),
                      itemBuilder: (context, index) {
                        return Padding(
                          padding: EdgeInsets.only(bottom: 32.h),
                          child: GestureDetector(
                            onTap: () {
                              languageController.changeLanguage(
                                languageController.languageDataList[index].code!
                                    .toLowerCase(),
                                languageController
                                    .languageDataList[index]
                                    .name!,
                              );
                            },
                            child: LanguageWidget(
                              title:
                                  languageController
                                      .languageDataList[index]
                                      .name
                                      .toString(),
                              code:
                                  languageController
                                      .languageDataList[index]
                                      .code!
                                      .toLowerCase(),
                            ),
                          ),
                        );
                      },
                    ),
                  ],
                ),
              ),
            ),
      ),
    );
  }
}
