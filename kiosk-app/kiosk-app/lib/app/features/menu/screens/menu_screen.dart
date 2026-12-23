import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_staggered_grid_view/flutter_staggered_grid_view.dart';
import 'package:flutter_svg/svg.dart';
import 'package:foodking_kiosk/app/features/auth/controllers/auth_controller.dart';
import 'package:foodking_kiosk/app/features/cart/controllers/cart_controller.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:foodking_kiosk/util/icons.dart';
import 'package:get/get.dart';
import 'package:shimmer/shimmer.dart';
import '../../../../util/images.dart';
import '../controllers/menu_controller.dart';
import '../widgets/cart_button_widget.dart';
import '../widgets/category_shimmer_widget.dart';
import '../widgets/item_widget.dart';
import '../widgets/menu_shimmer_widget.dart';

class MenuScreen extends StatefulWidget {
  const MenuScreen({super.key});

  @override
  State<MenuScreen> createState() => _MenuScreenState();
}

class _MenuScreenState extends State<MenuScreen> {
  final menuController = Get.put(MenuuController());
  final authController = Get.put(AuthController());
  final cartController = Get.put(CartController());

  int isNonVeg = 10;

  @override
  void initState() {
    menuController.getCategoryList();
    authController.getConfiguration();
    if (menuController.categoryDataList.isNotEmpty) {
      menuController.getCategoryWiseItemDataList(
        menuController.categoryDataList[0].slug!,
      );
    }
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
      child: GetBuilder<MenuuController>(
        init: MenuuController(),
        builder:
            (menuController) => Scaffold(
              resizeToAvoidBottomInset: false,
              backgroundColor: AppColors.whiteColor,
              body: Stack(
                children: [
                  Padding(
                    padding: EdgeInsets.only(top: 50.h),
                    child: Row(
                      children: [
                        Expanded(
                          flex: 2,
                          child: Padding(
                            padding: EdgeInsets.all(32.r),
                            child: Column(
                              children: [
                                Image.asset(
                                  AppImages.logo,
                                  height: 80.h,
                                  width: 202.w,
                                ),
                                SizedBox(height: 40.h),
                                Expanded(
                                  child: SingleChildScrollView(
                                    child: Column(
                                      children: [
                                        menuController
                                                .categoryDataList
                                                .isNotEmpty
                                            ? ListView.builder(
                                              itemCount:
                                                  menuController
                                                      .categoryDataList
                                                      .length,
                                              shrinkWrap: true,
                                              padding: EdgeInsets.zero,
                                              physics:
                                                  const NeverScrollableScrollPhysics(),
                                              itemBuilder: (context, index) {
                                                return Padding(
                                                  padding: EdgeInsets.only(
                                                    bottom: 32.h,
                                                  ),
                                                  child: GestureDetector(
                                                    onTap: () {
                                                      menuController
                                                          .getCategoryWiseItemDataList(
                                                            menuController
                                                                .categoryDataList[index]
                                                                .slug
                                                                .toString(),
                                                          );
                                                      menuController
                                                          .setCategoryIndex(
                                                            index,
                                                          );
                                                      menuController
                                                          .currentIndex = index;
                                                      (context as Element)
                                                          .markNeedsBuild();
                                                    },
                                                    child: Container(
                                                      width: 202.w,
                                                      decoration: BoxDecoration(
                                                        color:
                                                            menuController
                                                                        .currentIndex ==
                                                                    index
                                                                ? AppColors
                                                                    .primaryColor
                                                                    .withValues(
                                                                      alpha:
                                                                          0.1,
                                                                    )
                                                                : AppColors
                                                                    .searchBgColor,
                                                        border: Border(
                                                          bottom: BorderSide(
                                                            color:
                                                                menuController
                                                                            .currentIndex ==
                                                                        index
                                                                    ? AppColors
                                                                        .primaryColor
                                                                    : AppColors
                                                                        .searchBgColor,
                                                            width: 4.w,
                                                          ),
                                                        ),
                                                        borderRadius:
                                                            BorderRadius.circular(
                                                              24.r,
                                                            ),
                                                      ),
                                                      child: Padding(
                                                        padding: EdgeInsets.all(
                                                          16.r,
                                                        ),
                                                        child: Column(
                                                          children: [
                                                            Container(
                                                              height: 48.h,
                                                              width: 75.w,
                                                              decoration:
                                                                  BoxDecoration(
                                                                    color:
                                                                        Colors
                                                                            .transparent,
                                                                  ),
                                                              child: CachedNetworkImage(
                                                                imageUrl:
                                                                    menuController
                                                                        .categoryDataList[index]
                                                                        .cover!
                                                                        .toString(),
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
                                                                              BoxFit.contain,
                                                                        ),
                                                                      ),
                                                                    ),
                                                                placeholder:
                                                                    (
                                                                      context,
                                                                      url,
                                                                    ) => Shimmer.fromColors(
                                                                      baseColor:
                                                                          Colors
                                                                              .grey[300]!,
                                                                      highlightColor:
                                                                          Colors
                                                                              .grey[400]!,
                                                                      child: Container(
                                                                        height:
                                                                            48.h,
                                                                        color:
                                                                            Colors.grey,
                                                                      ),
                                                                    ),
                                                                errorWidget:
                                                                    (
                                                                      context,
                                                                      url,
                                                                      error,
                                                                    ) => const Icon(
                                                                      Icons
                                                                          .error,
                                                                    ),
                                                              ),
                                                            ),
                                                            SizedBox(
                                                              height: 16.h,
                                                            ),
                                                            Text(
                                                              menuController
                                                                  .categoryDataList[index]
                                                                  .name
                                                                  .toString(),
                                                              textAlign:
                                                                  TextAlign
                                                                      .center,
                                                              style:
                                                                  MediumStyles
                                                                      .s24s,
                                                            ),
                                                          ],
                                                        ),
                                                      ),
                                                    ),
                                                  ),
                                                );
                                              },
                                            )
                                            : categorySectionShimmer(),
                                      ],
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        Container(width: 1.w, color: AppColors.dividerColor),
                        Expanded(
                          flex: 6,
                          child: Padding(
                            padding: EdgeInsets.only(
                              left: 32.w,
                              right: 32.w,
                              top: 60.h,
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  menuController.categoryDataList.isNotEmpty
                                      ? menuController
                                          .categoryDataList[menuController
                                              .currentIndex]
                                          .name
                                          .toString()
                                      : '',
                                  style: SemiBoldStyles.s42p,
                                ),
                                SizedBox(height: 40.h),
                                Row(
                                  children: [
                                    GestureDetector(
                                      onTap: () {
                                        setState(() {
                                          isNonVeg = 10;
                                        });
                                      },
                                      child: Container(
                                        decoration: BoxDecoration(
                                          color:
                                              isNonVeg == 10
                                                  ? AppColors.whiteColor
                                                  : AppColors.dividerColor,
                                          borderRadius: BorderRadius.circular(
                                            32.r,
                                          ),
                                          boxShadow:
                                              isNonVeg == 10
                                                  ? [
                                                    BoxShadow(
                                                      color: AppColors
                                                          .cartBoxShadowColor
                                                          .withValues(
                                                            alpha: 0.08,
                                                          ),
                                                      blurRadius: 16.r,
                                                      offset: Offset(0, 8),
                                                    ),
                                                  ]
                                                  : [],
                                        ),
                                        child: Padding(
                                          padding: EdgeInsets.symmetric(
                                            horizontal: 24.w,
                                            vertical: 18.h,
                                          ),
                                          child: Row(
                                            children: [
                                              Image.asset(
                                                AppImages.nonVeg,
                                                height: 28.h,
                                                width: 35.w,
                                              ),
                                              SizedBox(width: 12.w),
                                              Text(
                                                'NON_VEG'.tr,
                                                style: MediumStyles.s24s,
                                              ),
                                              SizedBox(
                                                width:
                                                    isNonVeg == 10 ? 16.w : 0,
                                              ),
                                              isNonVeg == 10
                                                  ? SvgPicture.asset(
                                                    AppIcons.close,
                                                    height: 32.h,
                                                  )
                                                  : SizedBox(),
                                            ],
                                          ),
                                        ),
                                      ),
                                    ),
                                    SizedBox(width: 24.w),
                                    GestureDetector(
                                      onTap: () {
                                        setState(() {
                                          isNonVeg = 5;
                                        });
                                      },
                                      child: Container(
                                        decoration: BoxDecoration(
                                          color:
                                              isNonVeg == 5
                                                  ? AppColors.whiteColor
                                                  : AppColors.dividerColor,
                                          borderRadius: BorderRadius.circular(
                                            32.r,
                                          ),
                                          boxShadow:
                                              isNonVeg == 5
                                                  ? [
                                                    BoxShadow(
                                                      color: AppColors
                                                          .cartBoxShadowColor
                                                          .withValues(
                                                            alpha: 0.08,
                                                          ),
                                                      blurRadius: 16.r,
                                                      offset: Offset(0, 8),
                                                    ),
                                                  ]
                                                  : [],
                                        ),
                                        child: Padding(
                                          padding: EdgeInsets.symmetric(
                                            horizontal: 24.w,
                                            vertical: 18.h,
                                          ),
                                          child: Row(
                                            children: [
                                              Image.asset(
                                                AppImages.nonVeg,
                                                height: 28.h,
                                                width: 35.w,
                                              ),
                                              SizedBox(width: 12.w),
                                              Text(
                                                'VEG'.tr,
                                                style: MediumStyles.s24s,
                                              ),
                                              SizedBox(
                                                width: isNonVeg == 5 ? 16.w : 0,
                                              ),
                                              isNonVeg == 5
                                                  ? SvgPicture.asset(
                                                    AppIcons.close,
                                                    height: 32.h,
                                                  )
                                                  : SizedBox(),
                                            ],
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                SizedBox(height: 40.h),
                                Expanded(
                                  child: SingleChildScrollView(
                                    child: Column(
                                      children: [
                                        !menuController.menuItemLoader
                                            ? menuController
                                                    .categoryItemDataList
                                                    .where(
                                                      (item) =>
                                                          item.itemType ==
                                                          isNonVeg,
                                                    )
                                                    .isNotEmpty
                                                ? MasonryGridView.count(
                                                  physics:
                                                      const NeverScrollableScrollPhysics(),
                                                  padding: EdgeInsets.zero,
                                                  shrinkWrap: true,
                                                  crossAxisCount: 2,
                                                  mainAxisSpacing: 10.h,
                                                  crossAxisSpacing: 10.w,
                                                  itemCount:
                                                      menuController
                                                          .categoryItemDataList
                                                          .length,
                                                  itemBuilder: (
                                                    context,
                                                    index,
                                                  ) {
                                                    return menuController
                                                                .categoryItemDataList[index]
                                                                .itemType ==
                                                            isNonVeg
                                                        ? ItemWidget(
                                                          item:
                                                              menuController
                                                                  .categoryItemDataList,
                                                          index: index,
                                                        )
                                                        : SizedBox();
                                                  },
                                                )
                                                : Center(
                                                  child: Padding(
                                                    padding: EdgeInsets.only(
                                                      top: 450.h,
                                                    ),
                                                    child: Column(
                                                      crossAxisAlignment:
                                                          CrossAxisAlignment
                                                              .center,
                                                      mainAxisAlignment:
                                                          MainAxisAlignment
                                                              .center,
                                                      children: [
                                                        Image.asset(
                                                          AppImages.empty,
                                                          height: 300.h,
                                                          width: 300.w,
                                                        ),
                                                        SizedBox(height: 32.h),
                                                        Text(
                                                          "ITEM_IS_EMPTY".tr,
                                                          style:
                                                              MediumStyles.s38s,
                                                        ),
                                                      ],
                                                    ),
                                                  ),
                                                )
                                            : menuItemSectionShimmer(),
                                      ],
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
                  CartButtonWidget(),
                ],
              ),
            ),
      ),
    );
  }
}
