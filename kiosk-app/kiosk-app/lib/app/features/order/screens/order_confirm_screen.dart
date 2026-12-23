import 'dart:async';
import 'dart:io';

import 'package:custom_clippers/custom_clippers.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_blue_plus/flutter_blue_plus.dart';
import 'package:flutter_esc_pos_utils/flutter_esc_pos_utils.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:foodking_kiosk/theme/text_styles.dart';
import 'package:foodking_kiosk/util/images.dart';
import 'package:foodking_kiosk/widgets/primary_button_widget.dart';
import 'package:get/get.dart';
import '../../../data/models/order_details_model.dart';
import '../../auth/controllers/auth_controller.dart';
import '../../home/screens/home_screen.dart';

// ignore: must_be_immutable
class OrderConfirmScreen extends StatefulWidget {
  OrderConfirmScreen({
    super.key,
    required this.orderID,
    required this.tableNo,
    required this.order,
  });
  String orderID, tableNo;
  final OrderDetailsData order;

  @override
  State<OrderConfirmScreen> createState() => _OrderConfirmScreenState();
}

class _OrderConfirmScreenState extends State<OrderConfirmScreen> {
  final configController = Get.put(AuthController());

  bool connected = false;

  Future<void> initializeBluetoothAndConnect() async {
    bool isSupported = await FlutterBluePlus.isSupported;
    if (!isSupported) {
      return;
    }

    var subscription = FlutterBluePlus.adapterState.listen((
      BluetoothAdapterState state,
    ) async {
      if (state == BluetoothAdapterState.on) {
        await autoConnectToPairedDevice();
      } else if (state == BluetoothAdapterState.off) {}
    });

    if (!kIsWeb && Platform.isAndroid) {
      await FlutterBluePlus.turnOn();
    }

    await Future.delayed(Duration(seconds: 10));
    await subscription.cancel();
  }

  Future<void> autoConnectToPairedDevice() async {
    List<BluetoothDevice> bondedDevices = await FlutterBluePlus.bondedDevices;
    if (bondedDevices.isEmpty) {
      return;
    }

    BluetoothDevice device = bondedDevices.first;
    try {
      await device.connect();

      if (device.isConnected == true) {
        connected == true;
      } else {
        connected = false;
      }
    } catch (e) {
      print(e);
    }
  }

  @override
  void initState() {
    initializeBluetoothAndConnect();
    configController.getConfiguration();
    Timer(const Duration(seconds: 10), () {
      Get.offAll(() => HomeScreen());
    });
    super.initState();
  }

  void printInvoice() async {
    if (connected) {
      await invoice();
    } else {
      initializeBluetoothAndConnect();
    }
  }

  Future<List<int>> invoice() async {
    CapabilityProfile profile = await CapabilityProfile.load();
    final generator = Generator(PaperSize.mm80, profile);
    List<int> bytes = [];
    bytes += generator.text(
      configController.configData.companyName.toString(),
      styles: const PosStyles(
        align: PosAlign.center,
        height: PosTextSize.size2,
        width: PosTextSize.size2,
      ),
      linesAfter: 1,
    );

    bytes += generator.text(
      configController.configData.companyAddress.toString(),
      styles: PosStyles(align: PosAlign.center),
    );

    bytes += generator.row([
      PosColumn(
        text: '',
        width: 1,
        styles: const PosStyles(align: PosAlign.left, bold: false),
      ),
      PosColumn(
        text: '${'TEL'.tr}${configController.configData.companyPhone}',
        width: 10,
        styles: const PosStyles(align: PosAlign.center, bold: false),
      ),
      PosColumn(
        text: '',
        width: 1,
        styles: const PosStyles(align: PosAlign.right, bold: false),
      ),
    ]);

    bytes += generator.hr();

    bytes += generator.text(
      '${'ORDER_TYPE'.tr}${widget.order.orderType == 10
          ? 'TAKEAWAY'.tr
          : widget.order.orderType == 20
          ? 'DINEIN'.tr
          : 'DINEIN'.tr}',
      styles: const PosStyles(align: PosAlign.left),
    );

    bytes += generator.text(
      '${'ORDER_TIME'.tr}${widget.order.orderDate} ${widget.order.orderTime}',
      styles: const PosStyles(align: PosAlign.left),
    );

    bytes += generator.hr();

    bytes += generator.text(
      '${'TOKEN'.tr} #${widget.order.orderSerialNo}',
      styles: const PosStyles(
        align: PosAlign.center,
        height: PosTextSize.size2,
        width: PosTextSize.size2,
      ),
      linesAfter: widget.tableNo != '' ? 1 : 0,
    );

    widget.tableNo != ''
        ? bytes += generator.text(
          '${'ON_TABLE_NUMBER'.tr}${widget.tableNo}',
          styles: const PosStyles(
            align: PosAlign.center,
            height: PosTextSize.size1,
            width: PosTextSize.size1,
          ),
        )
        : SizedBox();

    bytes += generator.hr();

    bytes += generator.text(
      'THANK_YOU'.tr,
      styles: PosStyles(align: PosAlign.center),
      linesAfter: 2,
    );

    bytes += generator.text(
      configController.configData.companyName.toString(),
      styles: PosStyles(align: PosAlign.right),
    );

    bytes += generator.feed(3);

    return bytes;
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
      child: Scaffold(
        backgroundColor: AppColors.whiteColor,
        body: Padding(
          padding: EdgeInsets.only(left: 150.w, right: 150.w),
          child: Center(
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Image.asset(AppImages.successful, height: 500.h, width: 500.w),
                SizedBox(height: 48.h),
                Text('ORDER_SUCCESSFUL'.tr, style: RegularStyles.s42s),
                SizedBox(height: 32.h),
                Text(
                  'ORDER_NOTE'.tr,
                  textAlign: TextAlign.center,
                  style: RegularStyles.s32s,
                ),
                SizedBox(height: 64.h),
                Container(
                  decoration: BoxDecoration(
                    boxShadow: [
                      BoxShadow(
                        color: AppColors.cartBoxShadowColor.withValues(
                          alpha: 0.08,
                        ),
                        blurRadius: 40.r,
                        offset: Offset(0, 8),
                      ),
                    ],
                  ),
                  child: ClipPath(
                    clipper: MultipleRoundedPointsClipper(
                      Sides.bottom,
                      heightOfPoint: 35.h,
                      numberOfPoints: 20,
                    ),
                    child: Container(
                      decoration: BoxDecoration(
                        color: AppColors.whiteColor,
                        boxShadow: [
                          BoxShadow(
                            color: AppColors.cartBoxShadowColor.withValues(
                              alpha: 0.08,
                            ),
                            blurRadius: 40.r,
                            offset: Offset(0, 8),
                          ),
                        ],
                        borderRadius: BorderRadius.circular(24.r),
                      ),
                      child: Padding(
                        padding: EdgeInsets.symmetric(
                          vertical: 64.h,
                          horizontal: 64.w,
                        ),
                        child: Column(
                          children: [
                            SizedBox(height: 80.h),
                            Text(
                              'YOUR_TOKEN_NUMBER_IS'.tr,
                              textAlign: TextAlign.center,
                              style: RegularStyles.s42s,
                            ),
                            SizedBox(height: 32.h),
                            FittedBox(
                              child: Text(
                                '#${widget.orderID}',
                                style: RegularStyles.s80p,
                              ),
                            ),
                            SizedBox(height: widget.tableNo == '' ? 0 : 32.h),
                            widget.tableNo == ''
                                ? SizedBox()
                                : Text(
                                  '${'ON_TABLE_NUMBER'.tr}${widget.tableNo}',
                                  textAlign: TextAlign.center,
                                  style: RegularStyles.s42g,
                                ),
                            SizedBox(height: 130.h),
                            Text(
                              'PLEASE_PROCEED_TO_THE_SERVING_ZOON_TO_GET_YOUR_ORDER'
                                  .tr,
                              textAlign: TextAlign.center,
                              style: RegularStyles.s38g,
                            ),
                            SizedBox(height: 32.h),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
                SizedBox(height: 150.h),
                PrimaryButtonWidget(
                  color: AppColors.primaryColor,
                  onTap: () {
                    printInvoice();
                  },
                  text: 'PRINT_YOUR_RECEIPT'.tr,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
