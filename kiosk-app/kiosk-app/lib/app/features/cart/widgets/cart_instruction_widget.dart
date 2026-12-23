// ignore_for_file: prefer_interpolation_to_compose_strings

import 'package:flutter/material.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:get/get.dart';
import '../controllers/cart_controller.dart';

Widget cartInstructionSection(int cartIndex) {
  final cartController = Get.find<CartController>();
  return Column(
    children: [
      cartController.cart[cartIndex].instruction != null &&
              cartController.cart[cartIndex].instruction!.isNotEmpty
          ? Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text("INSTRUCTION".tr + ' : ', style: RegularStyles.s24g),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      cartController.cart[cartIndex].instruction.toString(),
                      style: RegularStyles.s24s,
                      overflow: TextOverflow.ellipsis,
                      maxLines: 2,
                    ),
                  ],
                ),
              ),
            ],
          )
          : const SizedBox.shrink(),
    ],
  );
}
