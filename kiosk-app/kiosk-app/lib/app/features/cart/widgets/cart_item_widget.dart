// ignore_for_file: prefer_interpolation_to_compose_strings

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:foodking_kiosk/util/icons.dart';
import 'package:get/get.dart';
import 'package:shimmer/shimmer.dart';
import '../../../../main.dart';
import '../controllers/cart_controller.dart';
import 'cart_instruction_widget.dart';
import 'cart_variation_widget.dart';

Widget cartItemSection() {
  final cartController = Get.find<CartController>();
  return ListView.builder(
    physics: const NeverScrollableScrollPhysics(),
    padding: EdgeInsets.zero,
    shrinkWrap: true,
    scrollDirection: Axis.vertical,
    itemCount: cartController.cart.length,
    itemBuilder: (BuildContext context, index) {
      return Column(
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SizedBox(
                width: 275.w,
                height: 191.h,
                child: ClipRRect(
                  borderRadius: BorderRadius.all(Radius.circular(24.r)),
                  child: CachedNetworkImage(
                    imageUrl: cartController.cart[index].itemImage!,
                    imageBuilder:
                        (context, imageProvider) => Container(
                          decoration: BoxDecoration(
                            image: DecorationImage(
                              image: imageProvider,
                              fit: BoxFit.cover,
                            ),
                          ),
                        ),
                    placeholder:
                        (context, url) => Shimmer.fromColors(
                          // ignore: sort_child_properties_last
                          child: Container(width: 275.w, color: Colors.grey),
                          baseColor: Colors.grey[300]!,
                          highlightColor: Colors.grey[400]!,
                        ),
                    errorWidget:
                        (context, url, error) => const Icon(Icons.error),
                  ),
                ),
              ),
              SizedBox(width: 24.w),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      cartController.cart[index].itemName.toString(),
                      style: MediumStyles.s38s,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    SizedBox(height: 16.h),
                    cartController.cart[index].itemVariations != null
                        ? SizedBox(
                          height: 40.h,
                          child: ListView.builder(
                            scrollDirection: Axis.horizontal,
                            shrinkWrap: true,
                            itemCount:
                                cartController
                                    .cart[index]
                                    .itemVariations!
                                    .length,
                            itemBuilder: (BuildContext context, i) {
                              return Text(
                                index ==
                                        cartController
                                                .cart[index]
                                                .itemVariations!
                                                .length -
                                            1
                                    ? "${cartController.cart[index].itemVariations![i].variationName} : ${cartController.cart[index].itemVariations![i].name}."
                                    : "${cartController.cart[index].itemVariations![i].variationName} : ${cartController.cart[index].itemVariations![i].name}, ",
                                style: MediumStyles.s24g,
                                overflow: TextOverflow.ellipsis,
                                maxLines: 2,
                              );
                            },
                          ),
                        )
                        : const SizedBox.shrink(),
                    SizedBox(height: 16.h),
                    cartController.cart[index].itemExtras != null &&
                            cartController.cart[index].itemExtras!.isNotEmpty
                        ? cartVariationSection(index)
                        : SizedBox(),
                    SizedBox(height: 16.h),
                    cartController.cart[index].instruction != null &&
                            cartController.cart[index].instruction!.isNotEmpty
                        ? cartInstructionSection(index)
                        : SizedBox(),
                    SizedBox(height: 24.h),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        box.read('currencyPosition').toString() == '5'
                            ? Row(
                              children: [
                                Text(
                                  box.read('currencySymbol').toString(),
                                  style: SemiBoldStyles.s42s,
                                ),
                                Text(
                                  cartController.cart[index].totalPrice!
                                      .toStringAsFixed(
                                        int.parse(
                                          box.read('decimalPoint').toString(),
                                        ),
                                      ),
                                  style: SemiBoldStyles.s42s,
                                ),
                              ],
                            )
                            : Row(
                              children: [
                                Text(
                                  cartController.cart[index].totalPrice!
                                      .toStringAsFixed(
                                        int.parse(
                                          box.read('decimalPoint').toString(),
                                        ),
                                      ),
                                  style: SemiBoldStyles.s42s,
                                ),
                                Text(
                                  box.read('currencySymbol').toString(),
                                  style: SemiBoldStyles.s42s,
                                ),
                              ],
                            ),
                        Row(
                          children: [
                            GestureDetector(
                              onTap: () {
                                if (cartController.cart[index].quantity == 1) {
                                  cartController.removeItem(
                                    cartController.cart[index].itemId,
                                  );
                                  cartController.removeItemFromCart(index);
                                  cartController.calculateTotal();
                                  (context as Element).markNeedsBuild();
                                } else {
                                  cartController.updateQuantityRemove(
                                    cartController.cart[index].quantity!,
                                    cartController.cart[index].itemId,
                                    cartController.cart[index].itemName,
                                    cartController.cart[index].itemPrice,
                                    cartController.cart[index].itemImage,
                                    index,
                                    cartController.cart[index].itemExtras,
                                    cartController.cart[index].itemVariations,
                                    cartController
                                        .cart[index]
                                        .itemVariationTotal,
                                    cartController.cart[index].itemExtraTotal,
                                  );
                                  cartController.calculateTotal();
                                  (context as Element).markNeedsBuild();
                                }
                              },
                              child:
                                  cartController.cart[index].quantity! == 1
                                      ? SvgPicture.asset(
                                        AppIcons.delete,
                                        width: 48.w,
                                        height: 48.h,
                                      )
                                      : SvgPicture.asset(
                                        AppIcons.minus,
                                        width: 48.w,
                                        height: 48.h,
                                      ),
                            ),
                            SizedBox(width: 32.w),
                            Text(
                              cartController.cart[index].quantity.toString(),
                              style: MediumStyles.s42s,
                            ),
                            SizedBox(width: 32.w),
                            GestureDetector(
                              onTap: () {
                                cartController.updateQuantityAdd(
                                  cartController.cart[index].quantity!,
                                  cartController.cart[index].itemId,
                                  cartController.cart[index].itemName,
                                  cartController.cart[index].itemPrice,
                                  cartController.cart[index].itemImage,
                                  index,
                                  cartController.cart[index].itemExtras,
                                  cartController.cart[index].itemVariations,
                                  cartController.cart[index].itemVariationTotal,
                                  cartController.cart[index].itemExtraTotal,
                                );
                              },
                              child: SvgPicture.asset(
                                AppIcons.add,
                                color: AppColors.primaryColor,
                                width: 48.w,
                                height: 48.h,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
          SizedBox(height: 16.h),
          Divider(
            thickness: 2,
            indent: 2,
            endIndent: 16,
            color: AppColors.searchBgColor,
          ),
          SizedBox(height: 16.h),
        ],
      );
    },
  );
}
