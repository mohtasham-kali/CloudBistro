import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:get/get.dart';
import '../../../../main.dart';
import '../../../../theme/colors.dart';
import '../../../../theme/text_styles.dart';
import '../../../../util/icons.dart';
import '../../cart/controllers/cart_controller.dart';
import '../../cart/screens/cart_screen.dart';

class CartButtonWidget extends StatelessWidget {
  const CartButtonWidget({super.key});

  @override
  Widget build(BuildContext context) {
    return GetBuilder<CartController>(
      init: CartController(),
      builder:
          (cartController) => Positioned(
            bottom: 0,
            child:
                cartController.cart.isNotEmpty
                    ? Container(
                      width: 1080.w,
                      decoration: BoxDecoration(
                        color: AppColors.cartButtonColor,
                        borderRadius: BorderRadius.only(
                          topLeft: Radius.circular(48.r),
                          topRight: Radius.circular(48.r),
                        ),
                        boxShadow: [
                          BoxShadow(
                            color: AppColors.cartBoxShadowColor.withValues(
                              alpha: 0.16,
                            ),
                            offset: Offset(0, 4),
                            blurRadius: 40.r,
                          ),
                        ],
                      ),
                      child: Padding(
                        padding: EdgeInsets.all(48.r),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Row(
                              children: [
                                Stack(
                                  alignment: Alignment.topRight,
                                  children: [
                                    SvgPicture.asset(
                                      AppIcons.bag,
                                      color: AppColors.primaryColor,
                                      height: 80.h,
                                      width: 80.w,
                                    ),
                                    Container(
                                      decoration: BoxDecoration(
                                        color: AppColors.blackColor,
                                        shape: BoxShape.circle,
                                      ),
                                      child: Padding(
                                        padding: EdgeInsets.all(6.r),
                                        child: Text(
                                          cartController.cart.length.toString(),
                                          textAlign: TextAlign.center,
                                          style: RegularStyles.s18w,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                SizedBox(width: 16.w),
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Text(
                                          'SHOW_CART'.tr,
                                          style: MediumStyles.s26s,
                                        ),
                                        SizedBox(width: 12.w),
                                        SvgPicture.asset(
                                          AppIcons.arrowRight,
                                          height: 24.h,
                                          width: 24.w,
                                        ),
                                      ],
                                    ),
                                    SizedBox(height: 4.h),
                                    box.read('currencyPosition').toString() ==
                                            '5'
                                        ? Row(
                                          children: [
                                            Text(
                                              box
                                                  .read('currencySymbol')
                                                  .toString(),
                                              style: SemiBoldStyles.s38s,
                                            ),
                                            Text(
                                              cartController.totalCartValue
                                                  .toStringAsFixed(
                                                    int.parse(
                                                      box
                                                          .read('decimalPoint')
                                                          .toString(),
                                                    ),
                                                  ),
                                              style: SemiBoldStyles.s38s,
                                            ),
                                          ],
                                        )
                                        : Row(
                                          children: [
                                            Text(
                                              cartController.totalCartValue
                                                  .toStringAsFixed(
                                                    int.parse(
                                                      box
                                                          .read('decimalPoint')
                                                          .toString(),
                                                    ),
                                                  ),
                                              style: SemiBoldStyles.s38s,
                                            ),
                                            Text(
                                              box
                                                  .read('currencySymbol')
                                                  .toString(),
                                              style: SemiBoldStyles.s38s,
                                            ),
                                          ],
                                        ),
                                  ],
                                ),
                              ],
                            ),
                            Row(
                              children: [
                                GestureDetector(
                                  onTap: () {
                                    cartController.cart.clear();
                                  },
                                  child: Container(
                                    decoration: BoxDecoration(
                                      color: AppColors.primaryColor.withValues(
                                        alpha: 0.1,
                                      ),
                                      borderRadius: BorderRadius.circular(51),
                                    ),
                                    child: Padding(
                                      padding: EdgeInsets.only(
                                        left: 64.w,
                                        right: 64.w,
                                        top: 32.h,
                                        bottom: 32.h,
                                      ),
                                      child: Center(
                                        child: Text(
                                          'CANCEL'.tr,
                                          textAlign: TextAlign.center,
                                          style: SemiBoldStyles.s32p,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                                SizedBox(width: 32.w),
                                GestureDetector(
                                  onTap: () {
                                    Get.to(() => CartScreen());
                                  },
                                  child: Container(
                                    width: 286.w,
                                    decoration: BoxDecoration(
                                      color: AppColors.primaryColor,
                                      borderRadius: BorderRadius.circular(51.r),
                                    ),
                                    child: Padding(
                                      padding: EdgeInsets.all(32.r),
                                      child: Center(
                                        child: Text(
                                          'GOTO_CART'.tr,
                                          textAlign: TextAlign.center,
                                          style: SemiBoldStyles.s32w,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    )
                    : const SizedBox(),
          ),
    );
  }
}
