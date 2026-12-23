import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:flutter_svg/svg.dart';
import 'package:foodking_kiosk/app/features/menu/controllers/menu_controller.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:foodking_kiosk/util/icons.dart';
import 'package:get/get.dart';
import 'package:shimmer/shimmer.dart';
import '../screens/item_details_screen.dart';

// ignore: must_be_immutable
class ItemWidget extends StatelessWidget {
  ItemWidget({super.key, required this.item, required this.index});
  dynamic item, index;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: () async {
        await Get.find<MenuuController>().getItemDetails(
          itemID: item[index].id!,
        );
        showBottomSheet(
          // ignore: use_build_context_synchronously
          context: context,
          builder:
              (context) => Padding(
                padding: MediaQuery.of(context).viewInsets,
                child: SingleChildScrollView(
                  child: ItemDetailsScreen(
                    itemDetails: item[index],
                    indexNumber: index,
                  ),
                ),
              ),
        );
      },
      child: Container(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(23.r),
          color: Colors.white,
          border: Border.all(color: AppColors.dividerColor, width: 1.w),
        ),
        child: Column(
          children: [
            Container(
              height: 232.h,
              decoration: BoxDecoration(
                borderRadius: BorderRadius.only(
                  topLeft: Radius.circular(23.r),
                  topRight: Radius.circular(23.r),
                ),
              ),
              child: ClipRRect(
                borderRadius: BorderRadius.only(
                  topLeft: Radius.circular(23.r),
                  topRight: Radius.circular(23.r),
                ),
                child: CachedNetworkImage(
                  imageUrl: item[index].cover!,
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
                        baseColor: Colors.grey[300]!,
                        highlightColor: Colors.grey[400]!,
                        child: Container(height: 232.h, color: Colors.grey),
                      ),
                  errorWidget: (context, url, error) => const Icon(Icons.error),
                ),
              ),
            ),
            Padding(
              padding: EdgeInsets.all(16.r),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item[index].name!,
                    style: MediumStyles.s24s,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  SizedBox(height: 12.h),
                  Text(
                    item[index].description!,
                    textAlign: TextAlign.left,
                    style: RegularStyles.s14g,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  SizedBox(height: 22.h),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      item[index].offer.isNotEmpty
                          ? Row(
                            children: [
                              Text(
                                item[index].offer[0].currencyPrice!,
                                style: SemiBoldStyles.s24s,
                              ),
                              SizedBox(width: 16.w),
                              Text(
                                item[index].currencyPrice!,
                                style: SemiBoldStyles.s24so,
                              ),
                            ],
                          )
                          : Text(
                            item[index].currencyPrice!,
                            style: SemiBoldStyles.s24s,
                          ),
                      Container(
                        height: 48.h,
                        width: 48.w,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: Colors.white,
                          boxShadow: [
                            BoxShadow(
                              color: AppColors.cartShadowColor.withValues(
                                alpha: 0.16,
                              ),
                              offset: const Offset(0.0, 4.0),
                              blurRadius: 16.r,
                            ),
                          ],
                        ),
                        child: Padding(
                          padding: EdgeInsets.all(12.r),
                          child: SizedBox(
                            width: 12.w,
                            height: 12.h,
                            child: SvgPicture.asset(
                              AppIcons.bag,
                              color: AppColors.primaryColor,
                              height: 24.h,
                              width: 24.w,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
