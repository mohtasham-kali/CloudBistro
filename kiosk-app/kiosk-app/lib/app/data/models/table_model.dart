// To parse this JSON data, do
//
//     final tableModel = tableModelFromJson(jsonString);

import 'dart:convert';

TableModel tableModelFromJson(String str) =>
    TableModel.fromJson(json.decode(str));

String tableModelToJson(TableModel data) => json.encode(data.toJson());

class TableModel {
  final List<Table>? data;

  TableModel({this.data});

  factory TableModel.fromJson(Map<String, dynamic> json) => TableModel(
    data:
        json["data"] == null
            ? []
            : List<Table>.from(json["data"]!.map((x) => Table.fromJson(x))),
  );

  Map<String, dynamic> toJson() => {
    "data":
        data == null ? [] : List<dynamic>.from(data!.map((x) => x.toJson())),
  };
}

class Table {
  final int? id;
  final String? name;
  final String? slug;
  final int? size;
  final String? qrCode;
  final int? branchId;
  final String? branchName;
  final int? status;
  final String? qr;
  final String? branchAddress;
  final String? branchPhone;

  Table({
    this.id,
    this.name,
    this.slug,
    this.size,
    this.qrCode,
    this.branchId,
    this.branchName,
    this.status,
    this.qr,
    this.branchAddress,
    this.branchPhone,
  });

  factory Table.fromJson(Map<String, dynamic> json) => Table(
    id: json["id"],
    name: json["name"],
    slug: json["slug"],
    size: json["size"],
    qrCode: json["qr_code"],
    branchId: json["branch_id"],
    branchName: json["branch_name"],
    status: json["status"],
    qr: json["qr"],
    branchAddress: json["branch_address"],
    branchPhone: json["branch_phone"],
  );

  Map<String, dynamic> toJson() => {
    "id": id,
    "name": name,
    "slug": slug,
    "size": size,
    "qr_code": qrCode,
    "branch_id": branchId,
    "branch_name": branchName,
    "status": status,
    "qr": qr,
    "branch_address": branchAddress,
    "branch_phone": branchPhone,
  };
}
