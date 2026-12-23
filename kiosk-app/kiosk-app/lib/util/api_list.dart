class APIList {
  static String? baseUrl = const String.fromEnvironment('CLOUDBISTRO_API_BASE_URL', defaultValue: 'https://cloudbistro.corporatelemon.com');
  static String? licenseCode = "131223213213213213";
  static String? login = "${baseUrl!}/api/auth/kiosk-login";
  static String? tables = "${baseUrl!}/api/table/dining-table";
  static String? configuration = "${baseUrl!}/api/frontend/setting";
  static String? refreshToken = "${baseUrl!}/api/refresh-token?token=";
  static String? token = "${baseUrl!}/api/frontend/device-token/kiosk";
  static String? category = "${baseUrl!}/api/frontend/item-category";
  static String? itemList = "${baseUrl!}/api/frontend/item";
  static String? itemDetails = "${baseUrl!}/api/frontend/item/details/";
  static String? categoryWiseItem =
      "${baseUrl!}/api/frontend/item-category/show/";
  static String? language = "${baseUrl!}/api/frontend/language";
  static String? order = "${baseUrl!}/api/frontend/order";
  static String? dineInOrder = "${baseUrl!}/api/table/dining-order";
}
