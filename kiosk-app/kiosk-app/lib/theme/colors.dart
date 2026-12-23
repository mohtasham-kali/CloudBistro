import 'package:flutter/material.dart';
import 'package:get_storage/get_storage.dart';

class AppColors {
  static Color get tenantPrimaryColor {
    final code = GetStorage().read('primaryColor') ?? 'E65100';
    return Color(int.parse('FF$code', radix: 16));
  }

  static Color get tenantSecondaryColor {
    final code = GetStorage().read('secondaryColor') ?? '0F172A';
    return Color(int.parse('FF$code', radix: 16));
  }

  static const Color primaryColor = Color(0xFFE65100);
  static const Color secondaryColor = Color(0xFF0F172A);
  static const Color whiteColor = Color(0xffFFFFFF);
  static const Color blackColor = Color(0xff000000);
  static const Color grayColor = Color(0xFF64748B);
  static const Color redColor = Color(0xFFEF4444);
  static const Color successColor = Color(0xFF10B981);
  static const Color errorColor = Color(0xFFEF4444);
  static const Color borderColor = Color(0xFFE2E8F0);
  static const Color darkGrayColor = Color(0xFF0F172A);
  static const Color statusBarColor = Color(0xFFE65100);
  static const Color searchBgColor = Color(0xFFF1F5F9);
  static const Color dividerColor = Color(0xFFE2E8F0);
  static const Color shadowColor = Color(0x1A0F172A);
  static const Color activeColor = Color(0xFFFFF3EB);
  static const Color onlineColor = Color(0xFFFFF3EB);
  static const Color onlineTextColor = Color(0xFFD97706);
  static const Color dineInColor = Color(0xFFE0F2FE);
  static const Color dineInTextColor = Color(0xFF0284C7);
  static const Color takewayColor = Color(0xffFAF4FF);
  static const Color takewayTextColor = Color(0xff9837FF);
  static const Color greenColor = Color(0xFF10B981);
  static const Color cartShadowColor = Color(0x1A0F172A);
  static const Color cartButtonColor = Color(0xFFFFF3EB);
  static const Color cartBoxShadowColor = Color(0xFF0F172A);
  static const Color yeallowColor = Color(0xFFF59E0B);
  static const Color success = Color(0xFF10B981);
  static const Color error = Color(0xFFEF4444);
  static const Color buttonShadow = Color(0x33E65100);
  static const Color yellowTextColor = Color(0xFFFFB300);
}
