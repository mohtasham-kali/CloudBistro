// ignore_for_file: unused_local_variable, prefer_const_constructors, prefer_interpolation_to_compose_strings, avoid_print
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:foodking_kiosk/app/features/home/screens/home_screen.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:get/get.dart';
import 'package:get_storage/get_storage.dart';
import '../../../../util/api_list.dart';
import '../../../../widgets/custom_snackbar.dart';
import '../../../core/server.dart';
import '../../../data/models/config_model.dart';
import '../../../data/models/login_model.dart';

class AuthController extends GetxController {
  final TextEditingController usernameController = TextEditingController();
  final TextEditingController passwordController = TextEditingController();
  LoginModel loginModel = LoginModel();
  ConfigData configData = ConfigData();
  ConfigModel configModel = ConfigModel();

  final box = GetStorage();
  Server server = Server();

  bool loader = false;

  @override
  void onInit() {
    if (box.read('isLogedIn') == null) {
      box.write('isLogedIn', false);
    } else if (box.read('isLogedIn') == true) {
      getRefreshToken();
    }
    // Configuration is tenant-resolved by this installation and is public,
    // so load branding before login as well as after an authenticated restart.
    getConfiguration();
    super.onInit();
  }

  Future<LoginModel?> login(username, password) async {
    loader = true;
    update();

    Map body = {'username': username, 'password': password};
    String jsonBody = json.encode(body);
    try {
      server.postRequest(endPoint: APIList.login, body: jsonBody).then((
        response,
      ) async {
        if (response != null && response.statusCode == 201) {
          final jsonResponse = json.decode(response.body);
          loginModel = LoginModel.fromJson(jsonResponse);
          box.write('isLogedIn', true);
          var bearerToken =
              'Bearer '
              '${loginModel.token}';
          box.write('justToken', loginModel.token);
          box.write('userID', loginModel.kiosk?.userId);
          box.write('branchId', loginModel.kiosk?.branchId);
          box.write('machineId', loginModel.kiosk?.machineId);
          box.write('status', loginModel.kiosk?.status);
          box.write('token', bearerToken);
          Server.initClass(token: box.read('token'));
          update();
          customSnackbar(
            "SUCCESS".tr,
            jsonResponse["message"].toString(),
            AppColors.success,
          );
          update();
          Get.offAll(() => HomeScreen());
          loader = false;
          update();
          return loginModel;
        } else {
          final jsonResponse = json.decode(response.body);

          box.write('isLogedIn', false);
          customSnackbar(
            "ERROR".tr,
            jsonResponse["errors"]["validation"].toString(),
            AppColors.error,
          );
          loader = false;
          update();

          return null;
        }
      });

      return loginModel;
    } catch (e) {
      return null;
    }
  }

  Future getRefreshToken() async {
    try {
      server
          .getRequest(endPoint: APIList.refreshToken! + box.read('justToken'))
          .then((response) {
            if (response != null && response.statusCode == 201) {
              print("inside refresh token success");
              final jsonResponse = json.decode(response.body);
              print(jsonResponse["token"].toString());
              var bearerToken = 'Bearer ' + jsonResponse["token"].toString();
              box.write('token', bearerToken);
              update();
            } else {
              print("inside refresh token failed");
              box.write('isLogedIn', false);
              box.remove('token');
              update();
            }
          });
    } catch (e) {
      debugPrint(e.toString());
    }
  }

  Future postDeviceToken(token) async {
    loader = true;
    update();
    Map body = {'token': token, 'machine_id': box.read('machineId')};
    String jsonBody = json.encode(body);
    try {
      server.postRequestWithToken(endPoint: APIList.token, body: jsonBody).then(
        (response) {
          if (response != null && response.statusCode == 200) {
            loader = false;
            update();
          } else {
            loader = false;
            update();
          }
        },
      );
    } catch (e) {
      debugPrint(e.toString());
      loader = false;
      update();
    }
    loader = false;
    update();
  }

  Future<ConfigModel?> getConfiguration() async {
    final box = GetStorage();
    try {
      await server.getRequestWithoutToken(endPoint: APIList.configuration).then(
        (response) {
          if (response != null && response.statusCode == 200) {
            final jsonResponse = json.decode(response.body);
            configModel = ConfigModel.fromJson(jsonResponse);
            configData = configModel.data!;
            box.write(
              "currencyPosition",
              configData.siteCurrencyPosition.toString(),
            );
            box.write(
              "currencySymbol",
              configData.siteDefaultCurrencySymbol.toString(),
            );
            box.write(
              "decimalPoint",
              configData.siteDigitAfterDecimalPoint.toString(),
            );
            box.write("primaryColor", configData.themePrimaryColor?.replaceAll('#', ''));
            box.write("secondaryColor", configData.themeSecondaryColor?.replaceAll('#', ''));
            box.write("appName", configData.themeAppName ?? configData.companyName);
            box.write("appLogo", configData.themeAppLogo ?? configData.themeLogo);
            update();
            return configModel;
          } else {
            debugPrint(response.body);
          }
        },
      );
    } catch (e) {
      debugPrint(e.toString());
    }
    return configModel;
  }
}
