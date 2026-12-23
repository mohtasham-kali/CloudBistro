import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import '../theme/colors.dart';
import '../util/images.dart';

class LoaderCircle extends StatelessWidget {
  const LoaderCircle({super.key});

  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        Positioned.fill(
          child: BackdropFilter(
            filter: ImageFilter.blur(sigmaX: 5, sigmaY: 5),
            child: const SizedBox(),
          ),
        ),
        Container(
          height: 200.r,
          width: 200.r,
          decoration: const BoxDecoration(
            color: Colors.white,
            shape: BoxShape.circle,
          ),
          child: Center(
            child: Container(
              height: 200.r,
              width: 200.r,
              decoration: const BoxDecoration(
                color: Colors.white,
                shape: BoxShape.circle,
              ),
              child: Center(
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(200),
                  child: Image.asset(
                    AppImages.logo,
                    height: 160.r,
                    width: 180.r,
                  ),
                ),
              ),
            ),
          ),
        ),
        Positioned(
          top: 2.h,
          left: 2.w,
          right: 2.w,
          bottom: 2.h,
          child: CircularProgressIndicator(
            strokeWidth: 1.5,
            backgroundColor: AppColors.primaryColor,
          ),
        ),
      ],
    );
  }
}
