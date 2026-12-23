// ignore_for_file: avoid_function_literals_in_foreach_calls, must_be_immutable, no_leading_underscores_for_local_identifiers, prefer_interpolation_to_compose_strings, sort_child_properties_last, deprecated_member_use

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:foodking_kiosk/app/features/menu/controllers/menu_controller.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:foodking_kiosk/util/icons.dart';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import 'package:shimmer/shimmer.dart';
import '../../../../widgets/custom_toast_widget.dart';
import '../../../data/body/place_order_body.dart';
import '../../../data/models/item_model.dart';
import '../../cart/controllers/cart_controller.dart';
import '../widgets/item_caution_widget.dart';

class ItemDetailsScreen extends StatefulWidget {
  ItemData? itemDetails;
  int? indexNumber;
  ItemDetailsScreen({super.key, this.itemDetails, this.indexNumber});

  @override
  State<ItemDetailsScreen> createState() => _ItemDetailsScreenState();
}

class _ItemDetailsScreenState extends State<ItemDetailsScreen> {
  final menuController = Get.put(MenuuController());
  final cartController = Get.put(CartController());
  bool isActive = true;
  final TextEditingController instructionTextController =
      TextEditingController();

  List<Extras> extraList = [];
  List<Addons> addonList = [];

  final box = GetStorage();

  double totalPrice = 0.0;
  double cartTotal = 0.0;
  double itemPrice = 0;
  double variationTotal = 0.0;
  double variationSum = 0.0;
  double extraTotal = 0.0;
  double extraSum = 0.0;
  int itemQuantity = 0;
  int addOnsQuantity = 1;
  int qty = 1;

  @override
  void initState() {
    super.initState();
    cartController.itemQuantity = 1;
    cartController.selectedExtraIndex.clear();
    cartController.selectedAddOnsIndex.clear();

    setState(() {
      totalPrice =
          menuController.itemDetailsData.value.offer!.isNotEmpty
              ? menuController.itemDetailsData.value.offer![0].convertPrice! *
                  cartController.itemQuantity
              : menuController.itemDetailsData.value.convertPrice! *
                  cartController.itemQuantity;
      if (extraList.isNotEmpty) {
        extraList.forEach((e) {
          extraSum += e.price!;
          extraTotal = extraSum * cartController.itemQuantity;
        });
      }
      if (menuController.variationList.isNotEmpty) {
        menuController.variationList.forEach((v) {
          variationSum += v.price!;
          variationTotal = variationSum * cartController.itemQuantity;
        });
      }
      if (addonList.isNotEmpty) {
        addonList.forEach((a) {
          totalPrice += a.totalConvertPrice! * a.quantity!;
          itemQuantity += a.quantity!;
        });
      }
      cartTotal = totalPrice + extraTotal + variationTotal;
    });
  }

  addItemAddons(
    id,
    itemId,
    name,
    price,
    qty,
    image,
    variationTotal,
    totalConvertPrice,
  ) {
    addonList.add(
      Addons(
        id: id,
        itemId: itemId,
        name: name,
        price: double.parse(price),
        image: image,
        quantity: qty,
        itemVariationTotal: double.parse(variationTotal),
        itemExtraTotal: 0.0,
        totalConvertPrice: totalConvertPrice,
      ),
    );
  }

  removeItemAddons(
    id,
    itemId,
    name,
    price,
    qty,
    image,
    index,
    variationTotal,
    totalConvertPrice,
  ) {
    addonList[index] = (Addons(
      id: id,
      itemId: itemId,
      name: name,
      price: double.parse(price),
      image: image,
      quantity: qty,
      itemVariationTotal: double.parse(variationTotal),
      itemExtraTotal: 0.0,
      totalConvertPrice: totalConvertPrice,
    ));
  }

  plusItemAddons(
    id,
    itemId,
    name,
    price,
    qty,
    image,
    index,
    variationTotal,
    totalConvertPrice,
  ) {
    addonList[index] = (Addons(
      id: id,
      itemId: itemId,
      name: name,
      price: double.parse(price),
      image: image,
      quantity: qty,
      itemVariationTotal: double.parse(variationTotal),
      itemExtraTotal: 0.0,
      totalConvertPrice: totalConvertPrice,
    ));
  }

  removeAddonFromCart(id) {
    addonList.removeWhere((item) => item.id == id);
  }

  @override
  Widget build(BuildContext context) {
    calculate() {
      variationTotal = 0.0;
      extraTotal = 0.0;
      cartTotal = 0.0;
      variationSum = 0.0;
      extraSum = 0.0;
      setState(() {
        totalPrice =
            menuController.itemDetailsData.value.offer!.isNotEmpty
                ? menuController.itemDetailsData.value.offer![0].convertPrice! *
                    cartController.itemQuantity
                : menuController.itemDetailsData.value.convertPrice! *
                    cartController.itemQuantity;
        if (extraList.isNotEmpty) {
          extraList.forEach((e) {
            extraSum += e.price!;
            extraTotal = extraSum * cartController.itemQuantity;
          });
        }
        if (menuController.variationList.isNotEmpty) {
          menuController.variationList.forEach((v) {
            variationSum += v.price!;
            variationTotal = variationSum * cartController.itemQuantity;
          });
        }
        if (addonList.isNotEmpty) {
          addonList.forEach((a) {
            totalPrice += a.totalConvertPrice! * a.quantity!;
            itemQuantity += a.quantity!;
          });
        }
        cartTotal = totalPrice + extraTotal + variationTotal;
      });
    }

    return GetBuilder<CartController>(
      builder:
          (cartController) => Container(
            width: double.infinity,
            decoration: BoxDecoration(
              borderRadius: BorderRadius.only(
                topLeft: Radius.circular(32.r),
                topRight: Radius.circular(32.r),
              ),
              color: Colors.white,
              boxShadow: [
                BoxShadow(
                  color: AppColors.grayColor.withOpacity(0.5),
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
                mainAxisAlignment: MainAxisAlignment.start,
                children: [
                  productSection(
                    menuController.itemDetailsData.value,
                    widget.indexNumber,
                    context,
                  ),
                  SizedBox(height: 34.h),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text("QUANTITY".tr + " : ", style: MediumStyles.s38s),
                      Container(
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(24.r),
                          color: AppColors.searchBgColor,
                        ),
                        child: Padding(
                          padding: EdgeInsets.only(
                            top: 8.h,
                            bottom: 8.h,
                            left: 12.w,
                            right: 12.w,
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceAround,
                            children: [
                              GestureDetector(
                                onTap: () {
                                  cartController.removeQuantity();
                                  calculate();
                                },
                                child:
                                    cartController.itemQuantity > 0
                                        ? SvgPicture.asset(
                                          AppIcons.minus,
                                          width: 48.w,
                                          height: 48.h,
                                        )
                                        : SvgPicture.asset(
                                          AppIcons.minus,
                                          width: 48.w,
                                          height: 48.h,
                                          color: Colors.grey,
                                        ),
                              ),
                              SizedBox(width: 32.w),
                              Text(
                                cartController.itemQuantity.toString(),
                                style: MediumStyles.s42s,
                              ),
                              SizedBox(width: 32.w),
                              GestureDetector(
                                onTap: () {
                                  cartController.addQuantity();
                                  calculate();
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
                        ),
                      ),
                    ],
                  ),
                  SizedBox(height: 34.h),
                  SingleChildScrollView(
                    physics: const BouncingScrollPhysics(),
                    child: Obx(
                      () => Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisAlignment: MainAxisAlignment.start,
                        children: [
                          if (menuController
                              .itemDetailsData
                              .value
                              .itemAttributes!
                              .isNotEmpty)
                            ListView.builder(
                              physics: const NeverScrollableScrollPhysics(),
                              padding: EdgeInsets.zero,
                              shrinkWrap: true,
                              scrollDirection: Axis.vertical,
                              itemCount:
                                  menuController
                                      .itemDetailsData
                                      .value
                                      .itemAttributes!
                                      .length,
                              itemBuilder: (BuildContext context, y) {
                                return Padding(
                                  padding: EdgeInsets.only(right: 32.w),
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        menuController
                                            .itemDetailsData
                                            .value
                                            .itemAttributes![y]
                                            .name!,
                                        style: MediumStyles.s38s,
                                      ),
                                      SizedBox(height: 24.h),
                                      SizedBox(
                                        height: 135.h,
                                        child: SingleChildScrollView(
                                          primary: false,
                                          scrollDirection: Axis.horizontal,
                                          child: ListView.builder(
                                            shrinkWrap: true,
                                            scrollDirection: Axis.horizontal,
                                            itemCount:
                                                menuController
                                                    .itemDetailsData
                                                    .value
                                                    .variations![menuController
                                                        .itemDetailsData
                                                        .value
                                                        .itemAttributes![y]
                                                        .id
                                                        .toString()]!
                                                    .length,
                                            itemBuilder: (
                                              BuildContext context,
                                              x,
                                            ) {
                                              return Padding(
                                                padding: EdgeInsets.only(
                                                  right: 16.w,
                                                ),
                                                child: GestureDetector(
                                                  onTap: () {
                                                    if ((menuController.variationList.every(
                                                      (item) =>
                                                          item.id !=
                                                          menuController
                                                              .itemDetailsData
                                                              .value
                                                              .variations[menuController
                                                              .itemDetailsData
                                                              .value
                                                              .itemAttributes![y]
                                                              .id
                                                              .toString()][x]['id'],
                                                    ))) {
                                                      menuController
                                                          .variationList[y] = ((Variations(
                                                        id:
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .variations[menuController
                                                                .itemDetailsData
                                                                .value
                                                                .itemAttributes![y]
                                                                .id
                                                                .toString()][x]['id'],
                                                        itemId: int.parse(
                                                          menuController
                                                              .itemDetailsData
                                                              .value
                                                              .variations[menuController
                                                                  .itemDetailsData
                                                                  .value
                                                                  .itemAttributes![y]
                                                                  .id
                                                                  .toString()][x]['item_id']
                                                              .toString(),
                                                        ),
                                                        itemAttributeId: int.parse(
                                                          menuController
                                                              .itemDetailsData
                                                              .value
                                                              .variations[menuController
                                                                  .itemDetailsData
                                                                  .value
                                                                  .itemAttributes![y]
                                                                  .id
                                                                  .toString()][x]['item_attribute_id']
                                                              .toString(),
                                                        ),
                                                        name:
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .variations[menuController
                                                                .itemDetailsData
                                                                .value
                                                                .itemAttributes![y]
                                                                .id
                                                                .toString()][x]['name'],
                                                        variationName:
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .itemAttributes![y]
                                                                .name,
                                                        price: double.parse(
                                                          menuController
                                                              .itemDetailsData
                                                              .value
                                                              .variations[menuController
                                                                  .itemDetailsData
                                                                  .value
                                                                  .itemAttributes![y]
                                                                  .id
                                                                  .toString()][x]['convert_price']
                                                              .toString(),
                                                        ),
                                                      )));
                                                    }
                                                    calculate();
                                                    (context as Element)
                                                        .markNeedsBuild();
                                                  },
                                                  child: Container(
                                                    alignment: Alignment.center,
                                                    height: 135.h,
                                                    decoration: BoxDecoration(
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            16.r,
                                                          ),
                                                      color:
                                                          menuController
                                                                      .variationList[y]
                                                                      .id ==
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .variations[menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .itemAttributes![y]
                                                                      .id
                                                                      .toString()][x]['id']
                                                              ? AppColors
                                                                  .primaryColor
                                                                  .withOpacity(
                                                                    0.08,
                                                                  )
                                                              : AppColors
                                                                  .searchBgColor,
                                                      border:
                                                          menuController
                                                                      .variationList[y]
                                                                      .id ==
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .variations[menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .itemAttributes![y]
                                                                      .id
                                                                      .toString()][x]['id']
                                                              ? Border.all(
                                                                color:
                                                                    AppColors
                                                                        .primaryColor,
                                                              )
                                                              : Border.all(
                                                                color:
                                                                    Colors
                                                                        .white,
                                                              ),
                                                    ),
                                                    child: Padding(
                                                      padding: EdgeInsets.all(
                                                        16.r,
                                                      ),
                                                      child: Row(
                                                        mainAxisAlignment:
                                                            MainAxisAlignment
                                                                .start,
                                                        children: [
                                                          Row(
                                                            children: [
                                                              menuController
                                                                          .variationList[y]
                                                                          .id ==
                                                                      menuController
                                                                          .itemDetailsData
                                                                          .value
                                                                          .variations[menuController
                                                                          .itemDetailsData
                                                                          .value
                                                                          .itemAttributes![y]
                                                                          .id
                                                                          .toString()][x]['id']
                                                                  ? SvgPicture.asset(
                                                                    AppIcons
                                                                        .radioActive,
                                                                    color:
                                                                        AppColors
                                                                            .primaryColor,
                                                                    width: 32.w,
                                                                    height:
                                                                        32.h,
                                                                  )
                                                                  : SvgPicture.asset(
                                                                    AppIcons
                                                                        .radio,
                                                                    color:
                                                                        AppColors
                                                                            .primaryColor,
                                                                    width: 32.w,
                                                                    height:
                                                                        32.h,
                                                                  ),
                                                            ],
                                                          ),
                                                          SizedBox(width: 16.w),
                                                          Padding(
                                                            padding: EdgeInsets.only(
                                                              left:
                                                                  box.read(
                                                                            'languageCode',
                                                                          ) ==
                                                                          'ar'
                                                                      ? 10.w
                                                                      : 0.w,
                                                            ),
                                                            child: Column(
                                                              crossAxisAlignment:
                                                                  CrossAxisAlignment
                                                                      .start,
                                                              mainAxisAlignment:
                                                                  MainAxisAlignment
                                                                      .center,
                                                              children: [
                                                                Text(
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .variations![menuController
                                                                          .itemDetailsData
                                                                          .value
                                                                          .itemAttributes![y]
                                                                          .id
                                                                          .toString()]![x]['name']
                                                                      .toString(),
                                                                  style:
                                                                      RegularStyles
                                                                          .s32s,
                                                                  overflow:
                                                                      TextOverflow
                                                                          .ellipsis,
                                                                  maxLines: 1,
                                                                ),
                                                                SizedBox(
                                                                  height: 10.h,
                                                                ),
                                                                Text(
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .variations![menuController
                                                                          .itemDetailsData
                                                                          .value
                                                                          .itemAttributes![y]
                                                                          .id
                                                                          .toString()]![x]['currency_price']
                                                                      .toString(),
                                                                  style:
                                                                      RegularStyles
                                                                          .s32s,
                                                                ),
                                                              ],
                                                            ),
                                                          ),
                                                          SizedBox(width: 8.w),
                                                        ],
                                                      ),
                                                    ),
                                                  ),
                                                ),
                                              );
                                            },
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                );
                              },
                            ),

                          //extra section
                          if (menuController
                              .itemDetailsData
                              .value
                              .extras!
                              .isNotEmpty)
                            Padding(
                              padding: EdgeInsets.only(top: 30.h),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text("EXTRAS".tr, style: MediumStyles.s38s),
                                  SizedBox(height: 24.h),
                                  SizedBox(
                                    height: 135.h,
                                    child: SingleChildScrollView(
                                      primary: false,
                                      scrollDirection: Axis.horizontal,
                                      child: ListView.builder(
                                        shrinkWrap: true,
                                        scrollDirection: Axis.horizontal,
                                        itemCount:
                                            menuController
                                                .itemDetailsData
                                                .value
                                                .extras!
                                                .length,
                                        itemBuilder: (
                                          BuildContext context,
                                          index,
                                        ) {
                                          return Padding(
                                            padding: EdgeInsets.only(
                                              right: 16.w,
                                            ),
                                            child: GestureDetector(
                                              onTap: () {
                                                if (cartController
                                                    .selectedExtraIndex
                                                    .contains(index)) {
                                                  cartController
                                                      .selectedExtraIndex
                                                      .remove(index);

                                                  extraList.removeWhere(
                                                    (item) =>
                                                        item.id ==
                                                        menuController
                                                            .itemDetailsData
                                                            .value
                                                            .extras![index]
                                                            .id,
                                                  );
                                                } else {
                                                  cartController
                                                      .selectedExtraIndex
                                                      .add(index);

                                                  if (extraList.every(
                                                    (item) =>
                                                        item.id !=
                                                        menuController
                                                            .itemDetailsData
                                                            .value
                                                            .extras![index]
                                                            .id,
                                                  )) {
                                                    extraList.add(
                                                      Extras(
                                                        id:
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .extras![index]
                                                                .id,
                                                        itemId:
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .extras![index]
                                                                .itemId!,
                                                        name:
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .extras![index]
                                                                .name,
                                                        price: double.parse(
                                                          menuController
                                                              .itemDetailsData
                                                              .value
                                                              .extras![index]
                                                              .price!,
                                                        ),
                                                      ),
                                                    );
                                                  }
                                                }
                                                calculate();
                                                (context as Element)
                                                    .markNeedsBuild();
                                              },
                                              child: Container(
                                                alignment: Alignment.center,
                                                height: 135.h,
                                                decoration: BoxDecoration(
                                                  borderRadius:
                                                      BorderRadius.circular(
                                                        16.r,
                                                      ),
                                                  color:
                                                      cartController
                                                              .selectedExtraIndex
                                                              .contains(index)
                                                          ? AppColors
                                                              .primaryColor
                                                              .withOpacity(0.08)
                                                          : AppColors
                                                              .searchBgColor,
                                                  border:
                                                      cartController
                                                              .selectedExtraIndex
                                                              .contains(index)
                                                          ? Border.all(
                                                            color:
                                                                AppColors
                                                                    .primaryColor,
                                                          )
                                                          : Border.all(
                                                            color: Colors.white,
                                                          ),
                                                ),
                                                child: Padding(
                                                  padding: EdgeInsets.all(16.r),
                                                  child: Row(
                                                    mainAxisAlignment:
                                                        MainAxisAlignment.start,
                                                    children: [
                                                      Row(
                                                        children: [
                                                          cartController
                                                                  .selectedExtraIndex
                                                                  .contains(
                                                                    index,
                                                                  )
                                                              ? SvgPicture.asset(
                                                                AppIcons
                                                                    .tickActive,
                                                                color:
                                                                    AppColors
                                                                        .primaryColor,
                                                                height: 32.h,
                                                                width: 32.w,
                                                              )
                                                              : SvgPicture.asset(
                                                                AppIcons.tick,
                                                                color:
                                                                    AppColors
                                                                        .primaryColor,
                                                                height: 32.h,
                                                                width: 32.w,
                                                              ),
                                                        ],
                                                      ),
                                                      SizedBox(width: 16.w),
                                                      Column(
                                                        crossAxisAlignment:
                                                            CrossAxisAlignment
                                                                .start,
                                                        mainAxisAlignment:
                                                            MainAxisAlignment
                                                                .center,
                                                        children: [
                                                          SizedBox(
                                                            child: Text(
                                                              menuController
                                                                  .itemDetailsData
                                                                  .value
                                                                  .extras![index]
                                                                  .name!
                                                                  .toString(),
                                                              style:
                                                                  RegularStyles
                                                                      .s32s,
                                                              overflow:
                                                                  TextOverflow
                                                                      .ellipsis,
                                                              maxLines: 1,
                                                            ),
                                                          ),
                                                          SizedBox(
                                                            height: 10.h,
                                                          ),
                                                          Text(
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .extras![index]
                                                                .currencyPrice
                                                                .toString(),
                                                            style:
                                                                RegularStyles
                                                                    .s32s,
                                                          ),
                                                        ],
                                                      ),
                                                      SizedBox(width: 8.w),
                                                    ],
                                                  ),
                                                ),
                                              ),
                                            ),
                                          );
                                        },
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),

                          //Addons section,
                          if (menuController
                              .itemDetailsData
                              .value
                              .addons!
                              .isNotEmpty)
                            Padding(
                              padding: EdgeInsets.only(top: 30.h),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text("ADDONS".tr, style: MediumStyles.s38s),
                                  SizedBox(height: 24.h),
                                  SizedBox(
                                    width: double.infinity,
                                    height: 135.h,
                                    child: SingleChildScrollView(
                                      primary: false,
                                      scrollDirection: Axis.horizontal,
                                      child: ListView.builder(
                                        shrinkWrap: true,
                                        scrollDirection: Axis.horizontal,
                                        itemCount:
                                            menuController
                                                .itemDetailsData
                                                .value
                                                .addons!
                                                .length,
                                        itemBuilder: (
                                          BuildContext context,
                                          index,
                                        ) {
                                          return Padding(
                                            padding: EdgeInsets.only(
                                              right: 16.w,
                                            ),
                                            child: Container(
                                              height: 135.h,
                                              width: 380.w,
                                              decoration: BoxDecoration(
                                                borderRadius:
                                                    BorderRadius.circular(16.r),
                                                color:
                                                    cartController
                                                            .selectedAddOnsIndex
                                                            .contains(index)
                                                        ? AppColors.primaryColor
                                                            .withOpacity(0.08)
                                                        : Colors.white,
                                                border:
                                                    cartController
                                                            .selectedAddOnsIndex
                                                            .contains(index)
                                                        ? Border.all(
                                                          color:
                                                              AppColors
                                                                  .primaryColor,
                                                        )
                                                        : Border.all(
                                                          color:
                                                              AppColors
                                                                  .dividerColor,
                                                        ),
                                              ),
                                              child: Row(
                                                mainAxisAlignment:
                                                    MainAxisAlignment.start,
                                                children: [
                                                  GestureDetector(
                                                    onTap: () {
                                                      if (cartController
                                                          .selectedAddOnsIndex
                                                          .contains(index)) {
                                                        cartController
                                                            .selectedAddOnsIndex
                                                            .remove(index);

                                                        removeAddonFromCart(
                                                          menuController
                                                              .itemDetailsData
                                                              .value
                                                              .addons![index]
                                                              .itemAddonId,
                                                        );
                                                        (context as Element)
                                                            .markNeedsBuild();
                                                      } else {
                                                        cartController
                                                            .selectedAddOnsIndex
                                                            .add(index);
                                                        if (addonList.every(
                                                          (item) =>
                                                              item.id !=
                                                              menuController
                                                                  .itemDetailsData
                                                                  .value
                                                                  .addons![index]
                                                                  .itemAddonId,
                                                        )) {
                                                          addItemAddons(
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .addons![index]
                                                                .itemAddonId,
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .addons![index]
                                                                .itemId,
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .addons![index]
                                                                .addonItemName,
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .addons![index]
                                                                .addonItemConvertPrice
                                                                .toString(),
                                                            addOnsQuantity,
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .addons![index]
                                                                .cover,
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .addons![index]
                                                                .variationTotalConvertPrice
                                                                .toString(),
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .addons![index]
                                                                .totalConvertPrice,
                                                          );
                                                          (context as Element)
                                                              .markNeedsBuild();
                                                        }
                                                      }

                                                      calculate();
                                                      (context as Element)
                                                          .markNeedsBuild();
                                                    },
                                                    child: Row(
                                                      children: [
                                                        SizedBox(
                                                          width: 135.w,
                                                          height: 135.h,
                                                          child: ClipRRect(
                                                            borderRadius:
                                                                BorderRadius.all(
                                                                  Radius.circular(
                                                                    16.r,
                                                                  ),
                                                                ),
                                                            child: CachedNetworkImage(
                                                              imageUrl:
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .addons![index]
                                                                      .cover!,
                                                              imageBuilder:
                                                                  (
                                                                    context,
                                                                    imageProvider,
                                                                  ) => Container(
                                                                    decoration: BoxDecoration(
                                                                      image: DecorationImage(
                                                                        image:
                                                                            imageProvider,
                                                                        fit:
                                                                            BoxFit.cover,
                                                                      ),
                                                                    ),
                                                                  ),
                                                              placeholder:
                                                                  (
                                                                    context,
                                                                    url,
                                                                  ) => Shimmer.fromColors(
                                                                    child: Container(
                                                                      height:
                                                                          135.h,
                                                                      color:
                                                                          Colors
                                                                              .grey,
                                                                    ),
                                                                    baseColor:
                                                                        Colors
                                                                            .grey[300]!,
                                                                    highlightColor:
                                                                        Colors
                                                                            .grey[400]!,
                                                                  ),
                                                              errorWidget:
                                                                  (
                                                                    context,
                                                                    url,
                                                                    error,
                                                                  ) => const Icon(
                                                                    Icons.error,
                                                                  ),
                                                            ),
                                                          ),
                                                        ),
                                                      ],
                                                    ),
                                                  ),
                                                  SizedBox(width: 16.w),
                                                  Expanded(
                                                    child: Column(
                                                      mainAxisAlignment:
                                                          MainAxisAlignment
                                                              .spaceAround,
                                                      crossAxisAlignment:
                                                          CrossAxisAlignment
                                                              .start,
                                                      children: [
                                                        GestureDetector(
                                                          onTap: () {
                                                            if (cartController
                                                                .selectedAddOnsIndex
                                                                .contains(
                                                                  index,
                                                                )) {
                                                              cartController
                                                                  .selectedAddOnsIndex
                                                                  .remove(
                                                                    index,
                                                                  );

                                                              removeAddonFromCart(
                                                                menuController
                                                                    .itemDetailsData
                                                                    .value
                                                                    .addons![index]
                                                                    .itemAddonId,
                                                              );
                                                              (context
                                                                      as Element)
                                                                  .markNeedsBuild();
                                                            } else {
                                                              cartController
                                                                  .selectedAddOnsIndex
                                                                  .add(index);
                                                              if (addonList.every(
                                                                (item) =>
                                                                    item.id !=
                                                                    menuController
                                                                        .itemDetailsData
                                                                        .value
                                                                        .addons![index]
                                                                        .itemAddonId,
                                                              )) {
                                                                addItemAddons(
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .addons![index]
                                                                      .itemAddonId,
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .addons![index]
                                                                      .itemAddonId,
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .addons![index]
                                                                      .addonItemName,
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .addons![index]
                                                                      .addonItemConvertPrice
                                                                      .toString(),
                                                                  addOnsQuantity,
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .addons![index]
                                                                      .cover,
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .addons![index]
                                                                      .variationTotalConvertPrice
                                                                      .toString(),
                                                                  menuController
                                                                      .itemDetailsData
                                                                      .value
                                                                      .addons![index]
                                                                      .totalConvertPrice,
                                                                );
                                                                (context
                                                                        as Element)
                                                                    .markNeedsBuild();
                                                              }
                                                            }

                                                            calculate();
                                                            (context as Element)
                                                                .markNeedsBuild();
                                                          },
                                                          child: Text(
                                                            menuController
                                                                .itemDetailsData
                                                                .value
                                                                .addons![index]
                                                                .addonItemName
                                                                .toString(),
                                                            style:
                                                                RegularStyles
                                                                    .s32s,
                                                            maxLines: 1,
                                                            overflow:
                                                                TextOverflow
                                                                    .ellipsis,
                                                          ),
                                                        ),
                                                        SizedBox(
                                                          height: 20.h,
                                                          child: ListView.builder(
                                                            shrinkWrap: true,
                                                            scrollDirection:
                                                                Axis.horizontal,
                                                            itemCount:
                                                                menuController
                                                                    .itemDetailsData
                                                                    .value
                                                                    .addons![index]
                                                                    .variationNames!
                                                                    .length,
                                                            itemBuilder: (
                                                              BuildContext
                                                              context,
                                                              addonIndex,
                                                            ) {
                                                              return Text(
                                                                "${menuController.itemDetailsData.value.addons![index].variationNames![addonIndex].name.toString()} , ",
                                                                style:
                                                                    RegularStyles
                                                                        .s20g,
                                                                maxLines: 1,
                                                                overflow:
                                                                    TextOverflow
                                                                        .ellipsis,
                                                              );
                                                            },
                                                          ),
                                                        ),
                                                        Row(
                                                          mainAxisAlignment:
                                                              MainAxisAlignment
                                                                  .spaceBetween,
                                                          children: [
                                                            Text(
                                                              menuController
                                                                  .itemDetailsData
                                                                  .value
                                                                  .addons![index]
                                                                  .totalCurrencyPrice!
                                                                  .toString(),
                                                              style:
                                                                  RegularStyles
                                                                      .s32s,
                                                              maxLines: 1,
                                                              overflow:
                                                                  TextOverflow
                                                                      .ellipsis,
                                                            ),
                                                            cartController
                                                                    .selectedAddOnsIndex
                                                                    .contains(
                                                                      index,
                                                                    )
                                                                ? Row(
                                                                  mainAxisAlignment:
                                                                      MainAxisAlignment
                                                                          .spaceBetween,
                                                                  children: [
                                                                    GestureDetector(
                                                                      onTap: () {
                                                                        int
                                                                        i = addonList.indexWhere(
                                                                          (e) =>
                                                                              e.id ==
                                                                              menuController.itemDetailsData.value.addons![index].itemAddonId,
                                                                        );
                                                                        qty =
                                                                            addonList[i].quantity!;
                                                                        if (qty >
                                                                            1) {
                                                                          qty--;
                                                                          removeItemAddons(
                                                                            menuController.itemDetailsData.value.addons![index].itemAddonId,
                                                                            menuController.itemDetailsData.value.addons![index].itemId,
                                                                            menuController.itemDetailsData.value.addons![index].addonItemName,
                                                                            menuController.itemDetailsData.value.addons![index].addonItemConvertPrice.toString(),
                                                                            qty,
                                                                            menuController.itemDetailsData.value.addons![index].cover,
                                                                            i,
                                                                            menuController.itemDetailsData.value.addons![index].variationTotalConvertPrice.toString(),
                                                                            menuController.itemDetailsData.value.addons![index].totalConvertPrice,
                                                                          );
                                                                        }
                                                                        calculate();

                                                                        (context
                                                                                as Element)
                                                                            .markNeedsBuild();
                                                                      },
                                                                      child: SvgPicture.asset(
                                                                        AppIcons
                                                                            .minus,
                                                                        height:
                                                                            32.h,
                                                                        width:
                                                                            32.w,
                                                                      ),
                                                                    ),
                                                                    SizedBox(
                                                                      width:
                                                                          12.w,
                                                                    ),
                                                                    addonList
                                                                            .isNotEmpty
                                                                        ? Text(
                                                                          '${addonList[addonList.indexWhere((e) => e.id == menuController.itemDetailsData.value.addons![index].itemAddonId)].quantity!}',
                                                                          style:
                                                                              RegularStyles.s32s,
                                                                        )
                                                                        : const SizedBox.shrink(),
                                                                    SizedBox(
                                                                      width:
                                                                          12.w,
                                                                    ),
                                                                    GestureDetector(
                                                                      onTap: () {
                                                                        int
                                                                        i = addonList.indexWhere(
                                                                          (e) =>
                                                                              e.id ==
                                                                              menuController.itemDetailsData.value.addons![index].itemAddonId,
                                                                        );
                                                                        qty =
                                                                            addonList[i].quantity!;
                                                                        qty++;
                                                                        plusItemAddons(
                                                                          menuController
                                                                              .itemDetailsData
                                                                              .value
                                                                              .addons![index]
                                                                              .itemAddonId,
                                                                          menuController
                                                                              .itemDetailsData
                                                                              .value
                                                                              .addons![index]
                                                                              .itemId,
                                                                          menuController
                                                                              .itemDetailsData
                                                                              .value
                                                                              .addons![index]
                                                                              .addonItemName,
                                                                          menuController
                                                                              .itemDetailsData
                                                                              .value
                                                                              .addons![index]
                                                                              .addonItemConvertPrice
                                                                              .toString(),
                                                                          qty,
                                                                          menuController
                                                                              .itemDetailsData
                                                                              .value
                                                                              .addons![index]
                                                                              .cover,
                                                                          i,
                                                                          menuController
                                                                              .itemDetailsData
                                                                              .value
                                                                              .addons![index]
                                                                              .variationTotalConvertPrice
                                                                              .toString(),
                                                                          menuController
                                                                              .itemDetailsData
                                                                              .value
                                                                              .addons![index]
                                                                              .totalConvertPrice,
                                                                        );
                                                                        calculate();
                                                                        (context
                                                                                as Element)
                                                                            .markNeedsBuild();
                                                                      },
                                                                      child: SvgPicture.asset(
                                                                        AppIcons
                                                                            .add,
                                                                        color:
                                                                            AppColors.primaryColor,
                                                                        height:
                                                                            32.h,
                                                                        width:
                                                                            32.w,
                                                                      ),
                                                                    ),
                                                                    SizedBox(
                                                                      width:
                                                                          12.w,
                                                                    ),
                                                                  ],
                                                                )
                                                                : const SizedBox(),
                                                          ],
                                                        ),
                                                      ],
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                          );
                                        },
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          Padding(
                            padding: EdgeInsets.only(top: 30.h),
                            child: SizedBox(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    "SPECIAL_INSTRUCTIONS".tr,
                                    style: MediumStyles.s38s,
                                  ),
                                  SizedBox(height: 24.h),
                                  TextField(
                                    showCursor: true,
                                    readOnly: false,
                                    expands: false,
                                    style: RegularStyles.s24s,
                                    cursorColor: AppColors.secondaryColor,
                                    controller: instructionTextController,
                                    decoration: InputDecoration(
                                      contentPadding: EdgeInsets.symmetric(
                                        vertical: 30.h,
                                        horizontal: 12.w,
                                      ),
                                      hintText: "ADD_NOTE".tr,
                                      hintStyle: RegularStyles.s24g,
                                      fillColor: AppColors.searchBgColor,
                                      focusedBorder: OutlineInputBorder(
                                        borderRadius: BorderRadius.all(
                                          Radius.circular(12.r),
                                        ),
                                        borderSide: BorderSide(
                                          color: AppColors.primaryColor,
                                          width: 1.w,
                                        ),
                                      ),
                                      enabledBorder: OutlineInputBorder(
                                        borderRadius: BorderRadius.all(
                                          Radius.circular(12.r),
                                        ),
                                        borderSide: BorderSide(
                                          width: 1.w,
                                          color: AppColors.dividerColor,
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
                  SizedBox(height: 30.h),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      GestureDetector(
                        onTap: () {
                          Get.back();
                        },
                        child: Container(
                          decoration: BoxDecoration(
                            color: AppColors.whiteColor,
                            borderRadius: BorderRadius.circular(51.r),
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
                            child: Text(
                              'BACK_TO_MENU'.tr,
                              style: MediumStyles.s26p,
                            ),
                          ),
                        ),
                      ),
                      GestureDetector(
                        onTap: () {
                          if (cartController.itemQuantity == 0) {
                            customTost(
                              "PLEASE_INCREASE_QUANTITY".tr,
                              AppColors.error,
                            );
                          } else {
                            cartController.addItem(
                              menuController.itemDetailsData.value,
                              extraList,
                              menuController.variationList,
                              totalPrice,
                              variationSum,
                              extraSum,
                              instructionTextController.text,
                            );
                            cartController.addItemAddons(addonList);
                            customTost("ADDED_TO_CART".tr, AppColors.success);
                            Get.back();
                          }
                          totalPrice = 0.0;
                          variationTotal = 0.0;
                          extraTotal = 0.0;
                          (context as Element).markNeedsBuild();
                        },
                        child: Container(
                          decoration: BoxDecoration(
                            color: AppColors.primaryColor,
                            borderRadius: BorderRadius.circular(51),
                          ),
                          child: Padding(
                            padding: EdgeInsets.symmetric(
                              horizontal: 36.w,
                              vertical: 24.h,
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                SvgPicture.asset(
                                  AppIcons.bag,
                                  height: 32.h,
                                  width: 32.w,
                                  color: Colors.white,
                                ),
                                SizedBox(width: 16.w),
                                Text(
                                  'ADDED_TO_CART'.tr +
                                      '- ${cartTotal.toStringAsFixed(2)}',
                                  style: MediumStyles.s32w,
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
    );
  }
}

Widget productSection(ItemData itemDetails, indexNumber, context) {
  return Row(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      SizedBox(
        height: 191.h,
        width: 275.w,
        child: ClipRRect(
          borderRadius: BorderRadius.all(Radius.circular(24.r)),
          child: CachedNetworkImage(
            imageUrl: itemDetails.cover!,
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
                  child: Container(height: 191.h, color: Colors.grey),
                  baseColor: Colors.grey[300]!,
                  highlightColor: Colors.grey[400]!,
                ),
            errorWidget: (context, url, error) => const Icon(Icons.error),
          ),
        ),
      ),
      SizedBox(width: 24.w),
      Expanded(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Flexible(
                  child: Text(itemDetails.name!, style: MediumStyles.s38s),
                ),
                SizedBox(width: 24.w),
                GestureDetector(
                  onTap: () {
                    showBottomSheet(
                      context: context,
                      backgroundColor: Colors.transparent,
                      builder:
                          (context) => SingleChildScrollView(
                            child: ItemCautionWidget(
                              itemName: itemDetails.name,
                              itemCaution: itemDetails.caution,
                            ),
                          ),
                    );
                  },
                  child: SvgPicture.asset(
                    AppIcons.info,
                    width: 32.w,
                    height: 32.h,
                  ),
                ),
              ],
            ),
            itemDetails.description!.isNotEmpty
                ? Padding(
                  padding: EdgeInsets.only(top: 16.h, bottom: 32.h),
                  child: Text(
                    overflow: TextOverflow.ellipsis,
                    itemDetails.description.toString(),
                    style: RegularStyles.s20g,
                    maxLines: 20,
                  ),
                )
                : SizedBox(height: 48.h),
            itemDetails.offer!.isNotEmpty
                ? Row(
                  children: [
                    Text(
                      itemDetails.offer![0].currencyPrice!,
                      style: SemiBoldStyles.s42s,
                    ),
                    SizedBox(width: 16.w),
                    Text(
                      itemDetails.currencyPrice!,
                      style: SemiBoldStyles.s42so,
                    ),
                  ],
                )
                : Row(
                  children: [
                    Text(
                      itemDetails.currencyPrice!,
                      style: SemiBoldStyles.s42s,
                    ),
                  ],
                ),
          ],
        ),
      ),
    ],
  );
}
