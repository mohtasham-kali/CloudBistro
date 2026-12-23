import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:foodking_kiosk/app/data/models/table_model.dart';
import '../../../main.dart';
import '../../../util/api_list.dart';
import '../../core/server.dart';

class TableRepo {
  static Server server = Server();
  static TableModel tableModelData = TableModel();

  static Future<TableModel> getTables() async {
    try {
      await server
          .getRequestWithoutToken(
            endPoint:
                "${APIList.tables!}?branch_id=${int.parse(box.read('branchId').toString())}&status=5",
          )
          .then((response) {
            if (response != null && response.statusCode == 200) {
              final jsonResponse = json.decode(response.body);
              tableModelData = TableModel.fromJson(jsonResponse);
              return tableModelData;
            }
          });
      return tableModelData;
    } catch (e) {
      debugPrint(e.toString());
    }
    return tableModelData;
  }
}
