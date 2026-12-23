import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:get/get.dart';
import '../controllers/cart_controller.dart';

Widget cartVariationSection(int cartIndex) {
  final cartController = Get.find<CartController>();
  return Column(
    children: [
      cartController.cart[cartIndex].itemExtras != null &&
              cartController.cart[cartIndex].itemExtras!.isNotEmpty
          ? Padding(
            padding: EdgeInsets.only(bottom: 4.h, right: 8.w),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text("EXTRAS:".tr, style: RegularStyles.s24g),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SizedBox(
                        height: 40.h,
                        child: ListView.builder(
                          scrollDirection: Axis.horizontal,
                          shrinkWrap: true,
                          itemCount:
                              cartController.cart[cartIndex].itemExtras!.length,
                          itemBuilder: (BuildContext context, index) {
                            return Text(
                              index ==
                                      cartController
                                              .cart[cartIndex]
                                              .itemExtras!
                                              .length -
                                          1
                                  ? "${cartController.cart[cartIndex].itemExtras![index].name}."
                                  : "${cartController.cart[cartIndex].itemExtras![index].name},",
                              style: MediumStyles.s24g,
                              overflow: TextOverflow.ellipsis,
                              maxLines: 2,
                            );
                          },
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          )
          : const SizedBox.shrink(),
    ],
  );
}
