import 'package:foodking_kiosk/app/features/auth/controllers/auth_controller.dart';
import 'package:foodking_kiosk/app/features/menu/controllers/menu_controller.dart';
import 'package:foodking_kiosk/main.dart';
import 'package:get/get.dart';
import '../../../core/server.dart';
import '../../../data/body/place_order_body.dart';
import '../../../data/models/add_cart_model.dart';
import '../../../data/models/item_model.dart';
import '../../../data/models/table_model.dart';
import '../../../data/repository/table_repo.dart';

class CartController extends GetxController {
  bool itemLoader = true;
  List<dynamic> selectedAddOns = [];
  List<int> selectedAddOnsIndex = [];
  List<int> selectedExtraIndex = [];
  List<int> selectedVariationIndex = [];
  List<dynamic> selectedItem = [];
  int selectedSingleVariationIndex = 0;
  List<dynamic>? selectedDish = [];
  List<Table> tablDataList = <Table>[];

  int itemQuantity = 1;
  int addOnsQuantity = 1;
  double totalCartValue = 0;
  double deliveryCharge = 0.0;
  double total = 0;
  int orderType = 0;
  String tableNo = '';
  int selectedTable = -1;
  int tableID = -1;

  double totalQunty = 0;
  double kilometer = 0;
  double maxFreeDistance = 0; // in kilometers

  List<MainItem> cartItemList = [];
  List<AddonsItem> addonList = [];
  List<Cart> cart = [];

  static Server server = Server();

  MenuuController menuController = Get.put(MenuuController());
  AuthController authController = Get.put(AuthController());

  @override
  void onInit() {
    super.onInit();
    getTableList();
    authController.getConfiguration();
  }

  //for main item
  addQuantity() {
    itemQuantity++;
    update();
  }

  removeQuantity() {
    if (itemQuantity > 0) {
      itemQuantity--;
    }
    update();
  }

  addItem(
    ItemData mainItem,
    extra,
    variationList,
    totalPrice,
    variationSum,
    extraSum,
    instruction,
  ) {
    cart.add(
      Cart(
        itemId: mainItem.id,
        itemName: mainItem.name,
        itemPrice:
            mainItem.offer!.isEmpty
                ? mainItem.convertPrice
                : mainItem.offer![0].convertPrice,
        branchId: box.read('branchId'),
        itemImage: mainItem.cover,
        quantity: itemQuantity,
        discount: 0,
        instruction: instruction,
        totalPrice:
            mainItem.offer!.isEmpty
                ? mainItem.convertPrice! + variationSum + extraSum
                : mainItem.offer![0].convertPrice! + variationSum + extraSum,
        itemVariationTotal: variationSum,
        itemExtraTotal: extraSum,
        itemExtras: extra,
        itemVariations: variationList,
      ),
    );

    selectedExtraIndex.clear();
    selectedAddOnsIndex.clear();
    itemQuantity = 1;
    update();
    calculateTotal();
    update();
  }

  addItemAddons(addonItem) {
    addonItem.forEach((a) {
      cart.add(
        Cart(
          itemId: a.id,
          itemName: a.name,
          itemPrice: a.price,
          branchId: box.read('branchId'),
          itemImage: a.image,
          quantity: a.quantity,
          discount: 0,
          totalPrice: a.price + a.itemVariationTotal,
          itemVariationTotal: a.itemVariationTotal,
          itemExtraTotal: a.itemExtraTotal,
          itemExtras: null,
          itemVariations: null,
        ),
      );
    });

    calculateTotal();
    update();
  }

  removeItemFromCart(index) {
    cart.removeAt(index);
    update();
  }

  updateQuantityRemove(
    qty,
    id,
    name,
    price,
    image,
    index,
    extras,
    variationList,
    itemVariationTotal,
    itemExtraTotal,
  ) {
    if (qty > 0) {
      qty--;
    }
    cart[index] = (Cart(
      itemId: id,
      itemName: name,
      itemPrice: price,
      branchId: box.read('branchId'),
      itemImage: image,
      quantity: qty,
      discount: 0,
      totalPrice: price + itemVariationTotal + itemExtraTotal,
      itemVariationTotal: itemVariationTotal,
      itemExtraTotal: itemExtraTotal,
      itemExtras: extras,
      itemVariations: variationList,
    ));

    calculateTotal();
    update();
  }

  updateQuantityAdd(
    qty,
    id,
    name,
    price,
    image,
    index,
    extras,
    variationList,
    itemVariationTotal,
    itemExtraTotal,
  ) {
    qty++;

    cart[index] = (Cart(
      itemId: id,
      itemName: name,
      itemPrice: price,
      branchId: box.read('branchId'),
      itemImage: image,
      quantity: qty,
      discount: 0,
      totalPrice: price + itemVariationTotal + itemExtraTotal,
      itemVariationTotal: itemVariationTotal,
      itemExtraTotal: itemExtraTotal,
      itemExtras: extras,
      itemVariations: variationList,
    ));
    calculateTotal();
    update();
  }

  removeItem(id) {
    cartItemList.removeWhere((item) => item.id == id);
    update();
  }

  void calculateTotal() {
    totalCartValue = 0.0;
    totalQunty = 0;
    cart.forEach((f) {
      totalCartValue +=
          (f.itemPrice! + f.itemExtraTotal! + f.itemVariationTotal!) *
          f.quantity!;
      totalQunty += f.quantity!;
    });
    total = totalCartValue;
  }

  getTableList() async {
    var tableData = await TableRepo.getTables();
    if (tableData.data != null) {
      tablDataList = tableData.data!;
      update();
    }
  }
}
