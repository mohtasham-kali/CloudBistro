// ignore_for_file: depend_on_referenced_packages, prefer_collection_literals, prefer_typing_uninitialized_variables, avoid_print

import 'package:get_storage/get_storage.dart';
import 'package:http/http.dart' as http;

import '../../../util/api-list.dart';

final box = GetStorage();

class Server {
  static String? bearerToken;
  static const String tenantInstallationId = String.fromEnvironment('TENANT_INSTALLATION_ID');

  static initClass({String? token}) {
    return bearerToken = box.read('token');
  }

  getRequest({String? endPoint}) async {
    try {
      return await http.get(Uri.parse(endPoint!), headers: _getHttpHeaders());
    } catch (error) {
      return null;
    }
  }

  getRequestWithoutToken({String? endPoint}) async {
    try {
      return await http.get(
        Uri.parse(endPoint!),
        headers: _getHttpHeadersNotToken(),
      );
    } catch (error) {
      return null;
    }
  }

  postRequest({String? endPoint, String? body}) async {
    try {
      return await http.post(
        Uri.parse(endPoint!),
        headers: getAuthHeaders(),
        body: body,
      );
    } catch (error) {
      return null;
    }
  }

  postRequestWithToken({String? endPoint, String? body}) async {
    try {
      return await http.post(
        Uri.parse(endPoint!),
        headers: _getHttpHeaders(),
        body: body,
      );
    } catch (error) {
      return null;
    }
  }

  putRequest({String? endPoint, String? body}) async {
    try {
      return await http.put(
        Uri.parse(endPoint!),
        headers: _getHttpHeaders(),
        body: body,
      );
    } catch (error) {
      return null;
    }
  }

  Future<http.StreamedResponse?> multipartRequest(
    String endPoint,
    String? filepath,
  ) async {
    if (filepath == null || endPoint.isEmpty) {
      print('Invalid file path or endpoint');
      return null;
    }

    try {
      final String token = (initClass() ?? '').toString();
      final request = http.MultipartRequest('POST', Uri.parse(endPoint))
        ..headers['x-api-key'] = APIList.licenseCode!
        ..headers.addAll(token.isNotEmpty ? {'Authorization': token} : {})
        ..headers.addAll(tenantInstallationId.isNotEmpty ? {'X-Tenant-Installation': tenantInstallationId} : {})
        ..files.add(await http.MultipartFile.fromPath('image', filepath));

      return await request.send();
    } catch (e) {
      print('Upload error: $e');
      return null;
    }
  }

  deleteRequest({String? endPoint}) async {
    try {
      return await http.delete(
        Uri.parse(endPoint!),
        headers: _getHttpHeaders(),
      );
    } catch (error) {
      return null;
    }
  }

  static Map<String, String> _getHttpHeaders() {
    Map<String, String> headers = Map<String, String>();
    final String token = (box.read('token') ?? '').toString();
    if (token.isNotEmpty) {
      headers['Authorization'] = token;
    }
    headers['x-api-key'] = APIList.licenseCode.toString();
    if (tenantInstallationId.isNotEmpty) {
      headers['X-Tenant-Installation'] = tenantInstallationId;
    }
    headers['content-type'] = 'application/json';
    headers['x-localization'] = box.read('languageCode').toString();
    return headers;
  }

  static Map<String, String> _getHttpHeadersNotToken() {
    Map<String, String> headers = Map<String, String>();
    headers['x-api-key'] = APIList.licenseCode.toString();
    if (tenantInstallationId.isNotEmpty) {
      headers['X-Tenant-Installation'] = tenantInstallationId;
    }
    headers['content-type'] = 'application/json';
    headers['x-localization'] = box.read('languageCode').toString();
    return headers;
  }

  static Map<String, String> getAuthHeaders() {
    Map<String, String> headers = Map<String, String>();
    headers['x-api-key'] = APIList.licenseCode.toString();
    if (tenantInstallationId.isNotEmpty) {
      headers['X-Tenant-Installation'] = tenantInstallationId;
    }
    headers['content-type'] = 'application/json';
    headers['x-localization'] = box.read('languageCode').toString();
    return headers;
  }
}
