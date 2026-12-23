// To parse this JSON data, do
//
//     final loginModel = loginModelFromJson(jsonString);

import 'dart:convert';

LoginModel loginModelFromJson(String str) =>
    LoginModel.fromJson(json.decode(str));

String loginModelToJson(LoginModel data) => json.encode(data.toJson());

class LoginModel {
  final String? message;
  final String? token;
  final Kiosk? kiosk;

  LoginModel({this.message, this.token, this.kiosk});

  factory LoginModel.fromJson(Map<String, dynamic> json) => LoginModel(
    message: json["message"],
    token: json["token"],
    kiosk: json["kiosk"] == null ? null : Kiosk.fromJson(json["kiosk"]),
  );

  Map<String, dynamic> toJson() => {
    "message": message,
    "token": token,
    "kiosk": kiosk?.toJson(),
  };
}

class Kiosk {
  final int? id;
  final int? userId;
  final int? branchId;
  final String? machineId;
  final String? username;
  final String? userName;
  final String? branchName;
  final int? isLogin;
  final int? status;

  Kiosk({
    this.id,
    this.userId,
    this.branchId,
    this.machineId,
    this.username,
    this.userName,
    this.branchName,
    this.isLogin,
    this.status,
  });

  factory Kiosk.fromJson(Map<String, dynamic> json) => Kiosk(
    id: json["id"],
    userId: json["user_id"],
    branchId: json["branch_id"],
    machineId: json["machine_id"],
    username: json["username"],
    userName: json["user_name"],
    branchName: json["branch_name"],
    isLogin: json["is_login"],
    status: json["status"],
  );

  Map<String, dynamic> toJson() => {
    "id": id,
    "user_id": userId,
    "branch_id": branchId,
    "machine_id": machineId,
    "username": username,
    "user_name": userName,
    "branch_name": branchName,
    "is_login": isLogin,
    "status": status,
  };
}
