// ignore_for_file: must_be_immutable

import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:foodking_kiosk/util/icons.dart';
import 'package:get/get.dart';

class ItemCautionWidget extends StatefulWidget {
  String? itemName;
  String? itemCaution;
  ItemCautionWidget({super.key, this.itemName, this.itemCaution});

  @override
  State<ItemCautionWidget> createState() => _ItemCautionWidgetState();
}

class _ItemCautionWidgetState extends State<ItemCautionWidget> {
  @override
  Widget build(BuildContext context) {
    return Container(
      height: 450.h,
      width: double.infinity,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.only(
          topLeft: Radius.circular(32.r),
          topRight: Radius.circular(32.r),
        ),
        color: Colors.white,
        boxShadow: [
          BoxShadow(
            color: AppColors.grayColor.withValues(alpha: 0.5),
            offset: const Offset(0.0, 6.0),
            blurRadius: 30.r,
            spreadRadius: 10,
          ),
        ],
      ),
      child: Padding(
        padding: EdgeInsets.all(48.r),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Flexible(
                  child: Text(widget.itemName!, style: MediumStyles.s38s),
                ),
                GestureDetector(
                  onTap: () {
                    Get.back();
                  },
                  child: SvgPicture.asset(
                    AppIcons.closeIcon,
                    width: 48.w,
                    height: 48.h,
                  ),
                ),
              ],
            ),
            SizedBox(height: 16.h),
            Flexible(
              child: Text(
                widget.itemCaution!,
                maxLines: 12,
                style: RegularStyles.s32s,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
