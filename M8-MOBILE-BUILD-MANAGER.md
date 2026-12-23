# M8 — Tenant-branded mobile builds and manual distribution

## Super Admin Firebase setup

Open **Platform Control Center → Mobile Build Manager → Firebase project and native app configuration**.

Upload one native Firebase client configuration per tenant, app type and platform:

- Android: `google-services.json`
- iOS: `GoogleService-Info.plist`

The form validates the Firebase project ID and app ID, records the application/bundle identifier, encrypts the native configuration in `tenant_app_registrations.configuration`, and links it to the matching tenant app identity. The build runner receives only the matching tenant/app/platform config and writes it into that isolated workspace. It must never fall back to another tenant's Firebase config.

These are Firebase *client app configuration files*, not Firebase service-account private keys. The mobile app compile/sign pipeline needs the native client files. Firebase Admin SDK/service-account access is a separate integration concern and is not needed to compile Android/iOS releases.

To prepare a restaurant:
1. Create or select the Firebase project in Firebase Console.
2. Register the exact Android application ID or iOS bundle ID that will be used by that restaurant app.
3. Download the corresponding native config file.
4. In Cloud Bistro Build Manager, select the same tenant, app type and platform, enter the exact application ID and upload the file.
5. Upload that tenant/app/platform's signing material in the encrypted signing vault.
6. Queue the build.

## Artifact storage

The default storage driver is **VPS local private storage**. Build artifacts are stored under Laravel's private local disk, not the public storage symlink. No AWS credentials or S3 bucket are needed to run the default flow.

The runner uploads the finished artifact to Cloud Bistro through a timestamped HMAC-authenticated upload endpoint. Cloud Bistro validates the build identity and SHA-256 before storing the artifact privately and accepting the success callback.

When ready to move new builds to S3:
1. Open **Platform Settings → Mobile artifact storage**.
2. Enter the bucket, region, private prefix, access key and secret.
3. Save the settings while leaving the driver on VPS if you are only staging credentials.
4. Select AWS S3 and save when ready to switch.

Access key and secret are encrypted at rest and never shown again. Each build records its artifact storage driver; each branding asset records its storage driver too. Existing VPS files therefore remain downloadable from the VPS after new builds start using S3. This is a storage cutover for new uploads, not an automatic migration of old artifacts.

The repository includes `web/public/.user.ini` with PHP upload/post limits suitable for release artifacts. Nginx also needs a matching request-body limit. On the VPS, create `/etc/nginx/conf.d/cloudbistro-upload-size.conf` with:

```nginx
client_max_body_size 620m;
```

Then run `sudo nginx -t && sudo systemctl reload nginx`. The VPS must retain writable Laravel private storage.

## Tenant detail page

The restaurant list links to a dedicated tenant detail page. It provides a consolidated operational view of:
- tenant status, timezone, locale and subscription dates;
- assigned package, immutable feature snapshots and subscription history;
- pending payment-proof totals by currency and complete payment review history;
- custom domains and restaurant URLs;
- app identities, Firebase registration status and app installations;
- signing credential metadata (never secret payloads);
- mobile build history, private artifact downloads, checksums and manual publication URLs;
- platform audit events associated with the tenant.

## GitHub Actions runner prerequisites

The mobile workflow still requires the Cloud Bistro API URL and HMAC build secret in GitHub Actions. Each tenant/app/platform also needs valid signing material. Android builds run on Ubuntu; iOS builds run on macOS. Google Play / Apple store publishing remains a manual operator action after artifact download.

## Acceptance gates

- [ ] Configure Firebase native client files for a test tenant's Customer, Delivery and Kiosk apps on Android and iOS.
- [ ] Configure valid signing material for each target app/platform.
- [ ] Run signed Android AAB/APK and iOS IPA builds through GitHub Actions.
- [ ] Confirm artifact upload, checksum verification, authorized download and manual publication records.
- [ ] Verify two-tenant isolation for Firebase config, signing payload, branding, build artifacts and installation identity.
- [ ] Verify the VPS-to-S3 cutover while confirming pre-cutover VPS artifacts remain downloadable.
