import 'package:get/get.dart';

class Validator {
  static const String regularExpressionEmail =
      r"^[a-zA-Z0-9.a-zA-Z0-9.!#$%&'*+-/=?^_`{|}~]+@[a-zA-Z0-9]+\.[a-zA-Z]+";

  String? form(String? value) {
    if (value == null || value.isEmpty) {
      return "THIS_FILED_IS_REQUIRED".tr;
    }
    return null;
  }

  email(String? value) {
    RegExp regExp = RegExp(regularExpressionEmail);
    if (value == null || value.isEmpty) {
      return "EMAIL_IS_REQUIRED".tr;
    } else if (!regExp.hasMatch(value)) {
      return 'ENTER_VALID_EMAIL_ADDRESS'.tr;
    } else if (!value.contains('@')) {
      return "PLEASE_ENTER_A_VALID_EMAIL".tr;
    } else {
      return null;
    }
  }

  password(String? value) {
    if (value == null || value.isEmpty) {
      return "PASSWORD_IS_REQUIRED".tr;
    } else if (value.length <= 5) {
      return "PASSWORD_IS_SHORT".tr;
    } else {
      return null;
    }
  }
}
