import 'package:flutter/widgets.dart';
import 'package:get/get.dart';
import '../../../../main.dart';
import '../../../core/server.dart';
import '../../../data/models/branch_model.dart';

class HomeController extends GetxController {
  static Server server = Server();
  List<BranchData> branchDataList = <BranchData>[];
  TextEditingController branch = TextEditingController();

  final isStatusEnabled =
      box.read('status').toString() == '5'
          ? true.obs
          : box.read('status').toString() == '10'
          ? false.obs
          : true.obs;
  final isLogout = box.read('isLogedIn') == false ? true.obs : false.obs;

  String? selectedBranch;
  int? selectedbranchId;

  bool loader = false;

  Future<void> logout() async {
    box.write('isLogedIn', false);
    box.remove('token');
    box.remove('branchId');
    box.remove('userID');
    box.remove('machineId');
    box.remove('status');
  }
}
