import 'package:get/get.dart';

class PrinterController extends GetxController implements GetxService {
  final RxString bluetoothAddress = ''.obs; // ✅ Non-nullable

  Future<void> setBluetoothAddress(String? address) async {
    bluetoothAddress.value = address ?? '';
  }

  String getBluetoothAddress() {
    return bluetoothAddress.value;
  }

  String getBluetoothMacAddress() => getBluetoothAddress();

  void setBluetoothMacAddress(String? address) => setBluetoothAddress(address);
}
