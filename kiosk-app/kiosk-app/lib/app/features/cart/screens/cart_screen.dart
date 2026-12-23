// ignore_for_file: must_be_immutable

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:foodking_kiosk/app/features/auth/controllers/auth_controller.dart';
import 'package:foodking_kiosk/app/features/order/controllers/order_controller.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:foodking_kiosk/widgets/primary_button_widget.dart';
import 'package:get/get.dart';
import '../../../../main.dart';
import '../../../../theme/text_styles.dart';
import '../../../../util/icons.dart';
import '../../../../util/images.dart';
import '../../../../widgets/custom_toast_widget.dart';
import '../../../../widgets/loader.dart';
import '../../../data/body/place_order_body.dart';
import '../../menu/controllers/menu_controller.dart';
import '../controllers/cart_controller.dart';
import '../widgets/cart_item_widget.dart';
import '../widgets/empty_cart_view.dart';

class CartScreen extends StatefulWidget {
  bool? fromNav;
  CartScreen({super.key, this.fromNav});

  @override
  State<CartScreen> createState() => _CartScreenState();
}

class _CartScreenState extends State<CartScreen> {
  AuthController authController = Get.put(AuthController());
  OrderController orderController = Get.put(OrderController());
  MenuuController menuController = Get.put(MenuuController());
  CartController cartController = Get.put(CartController());

  @override
  void initState() {
    cartController.getTableList();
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
      child: GetBuilder<OrderController>(
        init: OrderController(),
        builder:
            (orderController) => Stack(
              children: [
                GetBuilder<CartController>(
                  init: CartController(),
                  builder:
                      (cartController) => Scaffold(
                        backgroundColor: Colors.white,
                        body: Padding(
                          padding: EdgeInsets.only(top: 80.h),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Padding(
                                padding: EdgeInsets.only(
                                  left: 48.w,
                                  right: 48.w,
                                ),
                                child: Row(
                                  mainAxisAlignment: MainAxisAlignment.start,
                                  children: [
                                    GestureDetector(
                                      onTap: () {
                                        Get.back();
                                      },
                                      child: Container(
                                        decoration: BoxDecoration(
                                          color: AppColors.whiteColor,
                                          borderRadius: BorderRadius.circular(
                                            40.r,
                                          ),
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
                                              Text(
                                                'BACK'.tr,
                                                style: MediumStyles.s26p,
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                    ),
                                    SizedBox(width: 203.w),
                                    Image.asset(
                                      AppImages.logo,
                                      height: 80.h,
                                      width: 238.w,
                                    ),
                                  ],
                                ),
                              ),
                              SizedBox(height: 48.h),
                              Padding(
                                padding: EdgeInsets.only(
                                  left: 48.w,
                                  right: 48.w,
                                ),
                                child: Text(
                                  'MY_CART'.tr,
                                  style: SemiBoldStyles.s42s,
                                ),
                              ),
                              SizedBox(height: 24.h),
                              Expanded(
                                child: SingleChildScrollView(
                                  child: Column(
                                    children: [
                                      Padding(
                                        padding: EdgeInsets.only(
                                          left: 48.w,
                                          right: 48.w,
                                        ),
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            cartController.cart.isNotEmpty
                                                ? cartItemSection()
                                                : const EmptyCartView(),
                                            SizedBox(height: 32.h),
                                            Text(
                                              'CHOOSE_ORDERING_METHOD'.tr,
                                              style: SemiBoldStyles.s38s,
                                            ),
                                            SizedBox(height: 24.h),
                                            Row(
                                              children: [
                                                GestureDetector(
                                                  onTap: () {
                                                    setState(() {
                                                      cartController.orderType =
                                                          20;
                                                    });
                                                    (context as Element)
                                                        .markNeedsBuild();
                                                  },
                                                  child: Container(
                                                    alignment: Alignment.center,
                                                    decoration: BoxDecoration(
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            16.r,
                                                          ),
                                                      color:
                                                          cartController
                                                                      .orderType ==
                                                                  20
                                                              ? AppColors
                                                                  .primaryColor
                                                                  .withValues(
                                                                    alpha: 0.08,
                                                                  )
                                                              : AppColors
                                                                  .searchBgColor,
                                                      border:
                                                          cartController
                                                                      .orderType ==
                                                                  20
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
                                                        24.r,
                                                      ),
                                                      child: Row(
                                                        children: [
                                                          SvgPicture.asset(
                                                            AppIcons.dinein,
                                                            color:
                                                                AppColors
                                                                    .primaryColor,
                                                            width: 64.w,
                                                            height: 64.h,
                                                          ),
                                                          SizedBox(width: 32.w),
                                                          Text(
                                                            'DINEIN'.tr,
                                                            style:
                                                                RegularStyles
                                                                    .s32s,
                                                          ),
                                                        ],
                                                      ),
                                                    ),
                                                  ),
                                                ),
                                                SizedBox(width: 24.w),
                                                GestureDetector(
                                                  onTap: () {
                                                    setState(() {
                                                      cartController.orderType =
                                                          10;
                                                      cartController
                                                          .selectedTable = -1;
                                                      cartController.tableNo =
                                                          '';
                                                    });
                                                    (context as Element)
                                                        .markNeedsBuild();
                                                  },
                                                  child: Container(
                                                    alignment: Alignment.center,
                                                    decoration: BoxDecoration(
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            16.r,
                                                          ),
                                                      color:
                                                          cartController
                                                                      .orderType ==
                                                                  10
                                                              ? AppColors
                                                                  .primaryColor
                                                                  .withValues(
                                                                    alpha: 0.08,
                                                                  )
                                                              : AppColors
                                                                  .searchBgColor,
                                                      border:
                                                          cartController
                                                                      .orderType ==
                                                                  10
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
                                                        24.r,
                                                      ),
                                                      child: Row(
                                                        children: [
                                                          SvgPicture.asset(
                                                            AppIcons.takeaway,
                                                            color:
                                                                AppColors
                                                                    .primaryColor,
                                                            width: 64.w,
                                                            height: 64.h,
                                                          ),
                                                          SizedBox(width: 32.w),
                                                          Text(
                                                            'TAKEAWAY'.tr,
                                                            style:
                                                                RegularStyles
                                                                    .s32s,
                                                          ),
                                                        ],
                                                      ),
                                                    ),
                                                  ),
                                                ),
                                              ],
                                            ),
                                            cartController.orderType == 20
                                                ? Column(
                                                  crossAxisAlignment:
                                                      CrossAxisAlignment.start,
                                                  children: [
                                                    SizedBox(height: 48.h),
                                                    Text(
                                                      'SELECT_TABLE'.tr,
                                                      style:
                                                          SemiBoldStyles.s38s,
                                                    ),
                                                    SizedBox(height: 24.h),
                                                    cartController
                                                            .tablDataList
                                                            .isNotEmpty
                                                        ? SizedBox(
                                                          height: 102.h,
                                                          child: ListView.builder(
                                                            itemCount:
                                                                cartController
                                                                    .tablDataList
                                                                    .length,
                                                            shrinkWrap: true,
                                                            padding:
                                                                EdgeInsets.zero,
                                                            scrollDirection:
                                                                Axis.horizontal,
                                                            itemBuilder: (
                                                              context,
                                                              index,
                                                            ) {
                                                              return Padding(
                                                                padding:
                                                                    EdgeInsets.only(
                                                                      right:
                                                                          24.w,
                                                                    ),
                                                                child: GestureDetector(
                                                                  onTap: () {
                                                                    setState(() {
                                                                      cartController
                                                                              .selectedTable =
                                                                          index;

                                                                      cartController
                                                                              .tableNo =
                                                                          cartController
                                                                              .tablDataList[index]
                                                                              .name
                                                                              .toString();

                                                                      cartController
                                                                              .tableID =
                                                                          cartController
                                                                              .tablDataList[index]
                                                                              .id!;
                                                                    });
                                                                    (context
                                                                            as Element)
                                                                        .markNeedsBuild();
                                                                  },
                                                                  child: Container(
                                                                    alignment:
                                                                        Alignment
                                                                            .center,
                                                                    decoration: BoxDecoration(
                                                                      borderRadius:
                                                                          BorderRadius.circular(
                                                                            16.r,
                                                                          ),
                                                                      color:
                                                                          cartController.selectedTable ==
                                                                                  index
                                                                              ? AppColors.primaryColor.withValues(
                                                                                alpha:
                                                                                    0.08,
                                                                              )
                                                                              : AppColors.searchBgColor,
                                                                      border:
                                                                          cartController.selectedTable ==
                                                                                  index
                                                                              ? Border.all(
                                                                                color:
                                                                                    AppColors.primaryColor,
                                                                              )
                                                                              : Border.all(
                                                                                color:
                                                                                    Colors.white,
                                                                              ),
                                                                    ),
                                                                    child: Padding(
                                                                      padding:
                                                                          EdgeInsets.all(
                                                                            24.r,
                                                                          ),
                                                                      child: Row(
                                                                        children: [
                                                                          Text(
                                                                            cartController.tablDataList[index].name.toString(),
                                                                            style:
                                                                                RegularStyles.s32s,
                                                                          ),
                                                                        ],
                                                                      ),
                                                                    ),
                                                                  ),
                                                                ),
                                                              );
                                                            },
                                                          ),
                                                        )
                                                        : const SizedBox(),
                                                  ],
                                                )
                                                : const SizedBox(),
                                          ],
                                        ),
                                      ),
                                      SizedBox(height: 32.h),
                                      Divider(
                                        thickness: 2,
                                        indent: 2,
                                        endIndent: 16,
                                        color: AppColors.searchBgColor,
                                      ),
                                      SizedBox(height: 32.h),
                                      Padding(
                                        padding: EdgeInsets.only(
                                          left: 48.w,
                                          right: 48.w,
                                        ),
                                        child: Column(
                                          children: [
                                            Row(
                                              mainAxisAlignment:
                                                  MainAxisAlignment
                                                      .spaceBetween,
                                              children: [
                                                Text(
                                                  'SUBTOTAL'.tr,
                                                  style: MediumStyles.s38s,
                                                ),
                                                box
                                                            .read(
                                                              'currencyPosition',
                                                            )
                                                            .toString() ==
                                                        '5'
                                                    ? Row(
                                                      children: [
                                                        Text(
                                                          box
                                                              .read(
                                                                'currencySymbol',
                                                              )
                                                              .toString(),
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                        Text(
                                                          cartController
                                                              .totalCartValue
                                                              .toStringAsFixed(
                                                                int.parse(
                                                                  box
                                                                      .read(
                                                                        'decimalPoint',
                                                                      )
                                                                      .toString(),
                                                                ),
                                                              ),
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                      ],
                                                    )
                                                    : Row(
                                                      children: [
                                                        Text(
                                                          cartController
                                                              .totalCartValue
                                                              .toStringAsFixed(
                                                                int.parse(
                                                                  box
                                                                      .read(
                                                                        'decimalPoint',
                                                                      )
                                                                      .toString(),
                                                                ),
                                                              ),
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                        Text(
                                                          box
                                                              .read(
                                                                'currencySymbol',
                                                              )
                                                              .toString(),
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                      ],
                                                    ),
                                              ],
                                            ),
                                            SizedBox(height: 24.h),
                                            Row(
                                              mainAxisAlignment:
                                                  MainAxisAlignment
                                                      .spaceBetween,
                                              children: [
                                                Text(
                                                  'TOTAL'.tr,
                                                  style: MediumStyles.s38s,
                                                ),
                                                box
                                                            .read(
                                                              'currencyPosition',
                                                            )
                                                            .toString() ==
                                                        '5'
                                                    ? Row(
                                                      children: [
                                                        Text(
                                                          box
                                                              .read(
                                                                'currencySymbol',
                                                              )
                                                              .toString(),
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                        Text(
                                                          cartController.total
                                                              .toStringAsFixed(
                                                                int.parse(
                                                                  box
                                                                      .read(
                                                                        'decimalPoint',
                                                                      )
                                                                      .toString(),
                                                                ),
                                                              ),
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                      ],
                                                    )
                                                    : Row(
                                                      children: [
                                                        Text(
                                                          cartController.total
                                                              .toStringAsFixed(
                                                                int.parse(
                                                                  box
                                                                      .read(
                                                                        'decimalPoint',
                                                                      )
                                                                      .toString(),
                                                                ),
                                                              ),
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                        Text(
                                                          box
                                                              .read(
                                                                'currencySymbol',
                                                              )
                                                              .toString(),
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                      ],
                                                    ),
                                              ],
                                            ),
                                            SizedBox(height: 48.h),
                                            PrimaryButtonWidget(
                                              onTap: () {
                                                setState(() {
                                                  if (cartController
                                                          .orderType ==
                                                      0) {
                                                    customTost(
                                                      "PLEASE_SELECT_ORDERING_METHOD"
                                                          .tr,
                                                      AppColors.error,
                                                    );
                                                  } else if (cartController
                                                              .orderType !=
                                                          10 &&
                                                      cartController
                                                              .selectedTable ==
                                                          -1) {
                                                    customTost(
                                                      "PLEASE_SELECT_A_TABLE"
                                                          .tr,
                                                      AppColors.error,
                                                    );
                                                  } else {
                                                    if (cartController
                                                            .orderType ==
                                                        10) {
                                                      orderController.placeOrderPost(
                                                        PlaceOrderBody(
                                                          branchId: box.read(
                                                            'branchId',
                                                          ),
                                                          orderType:
                                                              cartController
                                                                  .orderType,
                                                          isAdvanceOrder: 10,
                                                          deliveryCharge: 0,
                                                          distance: 0,
                                                          addressId: null,
                                                          deliveryTime: '',
                                                          subtotal:
                                                              cartController
                                                                  .totalCartValue,
                                                          total:
                                                              cartController
                                                                  .total,
                                                          couponId: null,
                                                          discount: 0,
                                                          source: 15,
                                                          items:
                                                              cartController
                                                                  .cart,
                                                        ),
                                                        cartController.tableNo,
                                                      );

                                                      (context as Element)
                                                          .markNeedsBuild();
                                                    }
                                                    if (cartController
                                                            .orderType ==
                                                        20) {
                                                      orderController
                                                          .placeOrderDineIn(
                                                            PlaceOrderBody(
                                                              branchId: box
                                                                  .read(
                                                                    'branchId',
                                                                  ),
                                                              orderType:
                                                                  cartController
                                                                      .orderType,
                                                              isAdvanceOrder:
                                                                  10,
                                                              subtotal:
                                                                  cartController
                                                                      .totalCartValue,
                                                              total:
                                                                  cartController
                                                                      .total,
                                                              source: 15,
                                                              items:
                                                                  cartController
                                                                      .cart,
                                                              tableId:
                                                                  cartController
                                                                      .tableID,
                                                              customerId: box
                                                                  .read(
                                                                    'userID',
                                                                  ),
                                                            ),
                                                            cartController
                                                                .tableNo,
                                                          );

                                                      (context as Element)
                                                          .markNeedsBuild();
                                                    }
                                                  }
                                                });
                                              },
                                              text: 'PLACE_ORDER'.tr,
                                            ),
                                            SizedBox(height: 48.h),
                                          ],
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
                ),
                orderController.loader
                    ? Positioned(
                      child: Container(
                        height: MediaQuery.of(context).size.height,
                        width: MediaQuery.of(context).size.width,
                        color: Colors.white60,
                        child: const Center(child: LoaderCircle()),
                      ),
                    )
                    : const SizedBox.shrink(),
              ],
            ),
      ),
    );
  }
}
