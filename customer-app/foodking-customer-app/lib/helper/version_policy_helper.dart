import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:url_launcher/url_launcher.dart';

import '../util/api-list.dart';

class VersionPolicyHelper {
  static bool _checked = false;

  static Future<void> check() async {
    if (_checked) return;
    _checked = true;

    final platform = const String.fromEnvironment(
      'CLOUDBISTRO_APP_PLATFORM',
      defaultValue: 'android',
    );
    final version = const String.fromEnvironment(
      'CLOUDBISTRO_APP_VERSION',
      defaultValue: '1.0.10',
    );
    final baseUrl = APIList.baseUrl;
    if (baseUrl == null || baseUrl!.isEmpty) return;

    final client = HttpClient()..connectionTimeout = const Duration(seconds: 8);
    try {
      final uri = Uri.parse(
        baseUrl!.replaceFirst(RegExp(r'/+$'), '') +
            '/api/app-version/customer/' + platform,
      ).replace(queryParameters: {'current_version': version});
      final request = await client.getUrl(uri).timeout(const Duration(seconds: 8));
      final installationId = const String.fromEnvironment('TENANT_INSTALLATION_ID');
      if (installationId.isNotEmpty) {
        request.headers.set('X-Tenant-Installation', installationId);
      }
      final response = await request.close().timeout(const Duration(seconds: 8));
      if (response.statusCode != HttpStatus.ok) return;

      final decoded = jsonDecode(await response.transform(utf8.decoder).join());
      if (decoded is! Map<String, dynamic>) return;
      final data = decoded['data'];
      if (data is! Map<String, dynamic>) return;

      final mandatory = data['mandatory_update'] == true;
      final recommended = data['recommended_update'] == true;
      if (!mandatory && !recommended) return;

      final releaseUrl = data['release_url'] is String
          ? Uri.tryParse(data['release_url'] as String)
          : null;
      if (!mandatory && (releaseUrl == null || releaseUrl.scheme != 'https')) return;

      if (Get.context == null) return;
      await Get.dialog<void>(
        AlertDialog(
          title: Text(mandatory ? 'Update required' : 'Update available'),
          content: Text(
            mandatory
                ? 'This app version is no longer supported. Update to continue.'
                : 'A newer version of this app is available.',
          ),
          actions: [
            if (!mandatory)
              TextButton(
                onPressed: () => Get.back<void>(),
                child: const Text('Later'),
              ),
            if (releaseUrl != null && releaseUrl.scheme == 'https')
              FilledButton(
                onPressed: () => launchUrl(
                  releaseUrl,
                  mode: LaunchMode.externalApplication,
                ),
                child: const Text('Update now'),
              ),
          ],
        ),
        barrierDismissible: !mandatory,
      );
    } catch (_) {
      // Version checks must never prevent normal startup when the network is unavailable.
    } finally {
      client.close(force: true);
    }
  }
}
