import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';

import '../../../../main.dart';
import '../../../../theme/colors.dart';
import '../../../../theme/text_styles.dart';
import '../../../../util/icons.dart';

// ignore: must_be_immutable
class LanguageWidget extends StatelessWidget {
  LanguageWidget({super.key, required this.title, required this.code});
  String title;
  String code;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color:
            box.read('languageCode') == code
                ? AppColors.primaryColor.withValues(alpha: 0.1)
                : AppColors.whiteColor,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: AppColors.blackColor.withValues(alpha: 0.04),
            offset: Offset(0, 6),
            blurRadius: 32,
          ),
        ],
      ),
      child: Padding(
        padding: EdgeInsets.only(
          left: 32.w,
          right: 32.w,
          top: 45.h,
          bottom: 45.h,
        ),
        child: Row(
          children: [
            SvgPicture.asset(
              box.read('languageCode') == code
                  ? AppIcons.radioActive
                  : AppIcons.radio,
              height: 48.h,
              width: 48.w,
              color: AppColors.primaryColor,
            ),
            SizedBox(width: 32),
            Text(title, style: MediumStyles.s32s),
          ],
        ),
      ),
    );
  }
}
