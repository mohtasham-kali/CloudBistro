import 'dart:convert';
import 'dart:math';
import 'package:foodking_kiosk/app/features/order/screens/order_confirm_screen.dart';
import 'package:foodking_kiosk/theme/colors.dart';
import 'package:get/get.dart';
import '../../../../util/api_list.dart';
import '../../../../widgets/custom_snackbar.dart';
import '../../../core/server.dart';
import '../../../data/models/order_details_model.dart';
import '../../cart/controllers/cart_controller.dart';

class OrderController extends GetxController {
  static Server server = Server();
  final cartController = Get.put(CartController());
  OrderDetailsModel orderDetailsModel = OrderDetailsModel();
  OrderDetailsData orderDetailsData = OrderDetailsData();
  bool loader = false;

  Future<OrderDetailsModel> placeOrderPost(placeOrderModel, tableNo) async {
    loader = true;
    update();
    Map body = {
      "branch_id": placeOrderModel.branchId,
      "order_type": placeOrderModel.orderType,
      "is_advance_order": placeOrderModel.isAdvanceOrder,
      "delivery_charge": placeOrderModel.deliveryCharge,
      "address_id": placeOrderModel.addressId,
      "delivery_time": placeOrderModel.deliveryTime,
      "subtotal": placeOrderModel.subtotal,
      "total": placeOrderModel.total,
      "coupon_id": placeOrderModel.couponId,
      "discount": placeOrderModel.discount,
      "source": 10,
      "token": '${Random().nextInt(999999)}',
      "items": json.encode(placeOrderModel.items).toString(),
    };
    String jsonBody = json.encode(body);
    server.postRequestWithToken(endPoint: APIList.order, body: jsonBody).then((
      response,
    ) {
      if (response != null && response.statusCode == 201) {
        loader = false;
        update();
        cartController.cart.clear();
        final jsonResponse = json.decode(response.body);
        orderDetailsModel = OrderDetailsModel.fromJson(jsonResponse);
        orderDetailsData = orderDetailsModel.data!;
        update();
        Get.offAll(
          () => OrderConfirmScreen(
            orderID: orderDetailsData.token.toString(),
            tableNo: tableNo.toString(),
            order: orderDetailsData,
          ),
        );
      } else {
        final jsonResponse = json.decode(response.body);
        customSnackbar("ERROR".tr, jsonResponse["message"], AppColors.error);
        update();
        Future.delayed(const Duration(milliseconds: 1000), () {
          loader = false;
          update();
        });
      }
    });
    update();
    return orderDetailsModel;
  }

  Future<OrderDetailsModel> placeOrderDineIn(placeOrderModel, tableNo) async {
    loader = true;
    update();
    Map body = {
      "branch_id": placeOrderModel.branchId,
      "order_type": placeOrderModel.orderType,
      "is_advance_order": placeOrderModel.isAdvanceOrder,
      "customer_id": placeOrderModel.customerId,
      "subtotal": placeOrderModel.subtotal,
      "total": placeOrderModel.total,
      "dining_table_id": placeOrderModel.tableId,
      "source": 10,
      "token": '${Random().nextInt(999999)}',
      "items": json.encode(placeOrderModel.items).toString(),
    };
    String jsonBody = json.encode(body);
    server
        .postRequestWithToken(endPoint: APIList.dineInOrder, body: jsonBody)
        .then((response) {
          if (response != null && response.statusCode == 201) {
            loader = false;
            update();
            cartController.cart.clear();
            final jsonResponse = json.decode(response.body);
            orderDetailsModel = OrderDetailsModel.fromJson(jsonResponse);
            orderDetailsData = orderDetailsModel.data!;
            update();
            Get.offAll(
              () => OrderConfirmScreen(
                orderID: orderDetailsData.token.toString(),
                tableNo: tableNo.toString(),
                order: orderDetailsData,
              ),
            );
          } else {
            final jsonResponse = json.decode(response.body);
            customSnackbar(
              "ERROR".tr,
              jsonResponse["message"],
              AppColors.error,
            );
            update();
            Future.delayed(const Duration(milliseconds: 1000), () {
              loader = false;
              update();
            });
          }
        });
    update();
    return orderDetailsModel;
  }
}
