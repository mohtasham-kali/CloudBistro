import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

import '../theme/colors.dart';
import '../theme/text_styles.dart';

class PrimaryButtonWidget extends StatelessWidget {
  const PrimaryButtonWidget({
    super.key,
    this.onTap,
    required this.text,
    this.height = 102,
    this.width = double.infinity,
    this.color = AppColors.primaryColor,
  });

  final void Function()? onTap;
  final String text;
  final double? height;
  final double? width;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        height: height?.h,
        width: width?.w,
        decoration: BoxDecoration(
          color: color,
          borderRadius: BorderRadius.circular(51.r),
        ),
        child: Center(
          child: Text(
            text,
            textAlign: TextAlign.center,
            style: SemiBoldStyles.s32w,
            maxLines: 1,
            overflow: TextOverflow.fade,
          ),
        ),
      ),
    );
  }
}
