# M8 — GitHub Actions mobile release pipeline

Cloud Bistro uses GitHub Actions as its release build infrastructure. The Admin Panel creates immutable tenant build records and dispatches the mobile-release-build.yml workflow. GitHub-hosted ephemeral runners compile and sign Flutter releases; Laravel never runs Flutter or Gradle inside a PHP request.

## 1. Supported build targets

- Customer, Delivery and Kiosk applications.
- Android: signed AAB and APK are packaged together in a ZIP release artifact.
- iOS: signed IPA built on a GitHub-hosted macOS runner with Xcode.
- Generate All creates one build per app type for the selected platform.
- Firebase is optional. The workflow installs only the exact tenant/app/platform Firebase config when enabled.
- Launcher icons and splash assets are generated from tenant-provided branding images. Tenant primary color, display name, API origin, version, bundle/application ID and installation ID are compile-time inputs.

## 2. Workflow dispatch

Cloud Bistro's queue worker calls the GitHub Actions workflow-dispatch API with only build_id (immutable UUID), app_type (customer/delivery/kiosk) and platform (android/ios).

The workflow file is .github/workflows/mobile-release-build.yml. It uses workflow_dispatch, chooses ubuntu-latest for Android and macos-latest for iOS, checks out the trusted workflow ref, and resolves the build configuration from Cloud Bistro.

The Laravel server needs a GitHub token with Actions: write permission on this repository. Store it as GITHUB_ACTIONS_TOKEN in the server's secret manager. Never put it in source control.

## 3. Signed payload retrieval

The workflow requests the immutable build snapshot from:

POST /api/platform/mobile-builds/github-payload

It signs the exact JSON request body with HMAC-SHA256 using the shared GITHUB_ACTIONS_BUILD_SECRET and headers:

- X-CloudBistro-Timestamp: Unix seconds, maximum five-minute clock skew.
- X-CloudBistro-Signature: lowercase hex HMAC-SHA256 of timestamp + "." + raw_body.

The payload endpoint validates the signature, build UUID, status, tenant/app/platform signing records and signing expiry. It returns only that build's tenant-specific configuration and required signing material over HTTPS. Signing material is not sent in workflow inputs, repository dispatch payloads, logs, callbacks or artifacts.

GitHub-hosted runners are ephemeral. The workflow keeps temporary signing files in the job workspace, restricts file permissions and deletes keystores, key properties, P12, provisioning profiles and payload JSON in its cleanup step.

## 4. Required GitHub repository secrets

Configure these secrets in repository Settings → Secrets and variables → Actions:

| Secret | Purpose |
|---|---|
| CLOUDBISTRO_BUILD_API_URL | HTTPS origin of the deployed Cloud Bistro API, without a trailing slash |
| CLOUDBISTRO_BUILD_SECRET | Same high-entropy secret as Laravel GITHUB_ACTIONS_BUILD_SECRET |
| CLOUDBISTRO_ARTIFACT_AWS_ACCESS_KEY_ID | Dedicated IAM key with write access only to the release bucket/prefix |
| CLOUDBISTRO_ARTIFACT_AWS_SECRET_ACCESS_KEY | Matching IAM secret |
| CLOUDBISTRO_ARTIFACT_AWS_REGION | Exact S3 region configured in Laravel |
| CLOUDBISTRO_ARTIFACT_S3_BUCKET | Exact private S3 bucket configured in Laravel |

Do not use a broad AWS administrator key. Scope the IAM policy to s3:PutObject on arn:aws:s3:::YOUR_BUCKET/build-artifacts/*; grant only the minimum additional permissions your bucket's encryption policy requires.

## 5. Required Laravel deployment settings

Configure these in the Cloud Bistro server's secret manager/environment:

- GITHUB_ACTIONS_TOKEN: GitHub token with Actions: write permission for ShaheenDevs/Cloud-Bistro.
- GITHUB_ACTIONS_REPOSITORY=ShaheenDevs/Cloud-Bistro
- GITHUB_ACTIONS_MOBILE_BUILD_WORKFLOW=mobile-release-build.yml
- GITHUB_ACTIONS_MOBILE_BUILD_REF=main (the branch containing the merged workflow).
- GITHUB_ACTIONS_BUILD_SECRET: same random secret as CLOUDBISTRO_BUILD_SECRET.
- MOBILE_BUILD_DISK=s3
- AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_DEFAULT_REGION and AWS_BUCKET: same bucket and region as the GitHub Actions secrets.

Generate the HMAC secret out of band (for example openssl rand -hex 32). Do not reuse the GitHub token as the HMAC secret.

Apply database migrations with the normal controlled deployment command:

php artisan migrate --force

Run a supervised queue worker:

php artisan queue:work database --queue=mobile-builds --timeout=45 --tries=3

The database queue connection is required. Do not use QUEUE_CONNECTION=sync for mobile builds. Clear/rebuild Laravel config cache after environment changes.

## 6. Artifact storage and callback

GitHub Actions uploads the finished artifact to the exact build-artifacts/{tenant_id}/{build_id}/ key in the private S3 bucket using server-side encryption. The workflow computes SHA-256 and byte size from the local artifact, then posts a signed callback to:

POST /api/platform/mobile-builds/runner-callback

Laravel verifies HMAC timestamp/signature, tenant/build namespace, S3 object existence, private visibility, exact byte size and SHA-256 before marking a build successful. Admin downloads re-check size and checksum. Manual publication remains a separate operator action and is never inferred from build completion or download.

## 7. Signing and platform prerequisites

Android:
- Upload a tenant/app-specific JKS/keystore, store password, key alias and key password in the Build Manager.
- Release Gradle tasks fail closed without all required signing properties.
- Workflow verifies the APK and AAB signatures. Debug signing is never used for a release.

iOS:
- Upload a valid Apple distribution P12 and matching provisioning profile for each tenant/app bundle ID.
- GitHub-hosted macOS/Xcode is used for IPA generation.
- The workflow validates the configured bundle ID and exports an App Store distribution IPA. Cloud Bistro's team downloads and publishes it manually; no restaurant Apple account or App Store Connect connection is required.

If signing material is missing, expired or invalid, the build must fail or be marked blocked. It must never fall back to a debug-signed artifact.

## 8. Manual store publishing

Cloud Bistro's team downloads verified release files from the Build Manager and publishes them manually using the team's chosen store accounts. Operators may record the publication date, version, channel and listing URL afterward. That record is an operator attestation, not a store API verification.

Google Play Console connections, Apple Developer/App Store Connect API connections, automated store submissions and store review synchronization are outside M8.
