import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:foodking_kiosk/util/images.dart';
import 'package:get/get.dart';

class EmptyCartView extends GetView {
  const EmptyCartView({super.key});

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Padding(
        padding: EdgeInsets.all(16.r),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.center,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Image.asset(AppImages.emptyCart, height: 180.h, width: 180.w),
            SizedBox(height: 32.h),
            Text("YOUR_CART_IS_EMPTY".tr, style: MediumStyles.s38s),
            SizedBox(height: 16.h),
            SizedBox(height: 8.h),
            Text(
              'LOOKS_LIKE_YOU_HAVENT_ADDED_ANYTHING'.tr,
              textAlign: TextAlign.center,
              maxLines: 2,
              style: MediumStyles.s38s,
            ),
            SizedBox(height: 24.h),
          ],
        ),
      ),
    );
  }
}
