# M8 — Tenant-branded mobile builds and manual app distribution

## Final owner-approved deployment decision

Cloud Bistro prepares and builds each restaurant's branded mobile applications. The Cloud Bistro team downloads the generated release artifacts and publishes them manually using the team's chosen store accounts and operational process.

Google Play Console and Apple Developer/App Store Connect connections are NOT required in M8. Restaurants do not need to connect store accounts. Store API authorization, automated store uploads/submissions, provider review tracking and store rollout automation are explicitly deferred.

This supersedes the earlier Option A store-submission plan. Final scope is build, sign, validate, package, download and hand off. Cloud Bistro must never label a downloaded artifact as published.

## Restaurant onboarding and build workflow

1. Create restaurant — Super Admin creates and activates a tenant.
2. Configure app identity — Set restaurant display name, logo, icon, splash artwork, theme, app types (Customer, Delivery, Kiosk), unique Android application IDs and iOS bundle IDs.
3. Configure runtime — Generate tenant-specific API/environment configuration. Tenant identity must be resolved and enforced server-side; a client-provided tenant ID is not an authorization boundary.
4. Configure Firebase (optional where product functionality permits) — A restaurant may connect a Firebase project for app-specific FCM/Analytics/Crashlytics. If Firebase is required but not configured, fail with a clear prerequisite message; never silently ship another tenant's Firebase files.
5. Build and sign — Cloud Bistro build infrastructure creates release artifacts using tenant-isolated signing material. Android release signing must never fall back to debug keys. iOS IPA generation requires macOS/Xcode and valid signing assets.
6. Validate and package — Record app, tenant, platform, version/build number, artifact size, SHA-256 checksum, build log/result and signing identity fingerprint (never private key material).
7. Download — Authorized Cloud Bistro operators download artifacts. Record download and handoff events.
8. Manual publication — Cloud Bistro's team publishes outside the platform. An operator can record external publication date, version and store URL afterward. This record is an operator attestation, not proof returned by a store API.

## App identity and tenant isolation

- Each restaurant/app type has a unique Android application ID and iOS bundle ID. Existing tenant #1 identifiers must remain unchanged to preserve update continuity.
- Customer, Delivery and Kiosk app variants are separate; each build is explicitly bound to one tenant and app type.
- Never mutate shared source files in-place between tenant builds. Use isolated build workspaces and immutable per-build configuration snapshots.
- Keep signing keys, keystores, passwords, provisioning profiles and Firebase private credentials out of Git, logs, build artifacts and client-visible APIs.
- Signing material must be encrypted at rest, access-controlled, tenant-scoped, auditable and rotatable. A build runner receives only the required secret for the duration of a build.
- Firebase config files are tenant/app-specific. Never use a global default Firebase configuration as a fallback for another tenant.
- The app must authenticate against the tenant's configured API origin; server-side tenant resolution and token ownership remain authoritative.

## Build Manager responsibilities

Track each build by immutable build ID and tenant: app type/platform; application ID/bundle ID; configuration snapshot/version; release version/build number; queued/running/succeeded/failed/cancelled status; build log reference; private artifact path, size and SHA-256; signing status and non-secret signing fingerprint; created/completed/downloaded timestamps and operator IDs; manual publication state, operator, date, version and optional store URL.

Artifact download must authorize the current operator, verify tenant ownership, and stream from private storage. Never expose raw private storage paths or permit arbitrary path downloads. Failed/expired artifacts must not be downloadable as release builds.

## Build platform constraints

- Android release artifacts (AAB and optionally APK) can be built on supported Linux/Android runners.
- iOS IPA artifacts require macOS, Xcode, Apple signing assets and provisioning profiles. M8 does not connect to App Store Connect; manual publication remains external.
- A build is not release-ready until signed with the intended distribution identity and validated.
- If signing infrastructure or runner capacity is not configured, report the build as blocked with a specific prerequisite; do not produce a debug-signed file and call it a release.
- Cloud Bistro owns artifact handoff. Store account credentials and manual store operations are outside this milestone.

## Firebase integration boundary

- Existing tenant Google OAuth and Firebase project/app API work remains available as an optional setup path.
- Firebase Management API calls need live verification against a real authorized project before being described as production-verified.
- FCM tokens and notification delivery must remain tenant/app scoped.
- No Google Play Console or Apple account connection is required for Firebase project setup or artifact generation.

## App version/update policy

- Keep minimum supported and latest app version metadata tenant- and app-specific.
- Provide a version-check API that returns recommended/mandatory update state and an operator-maintained download/store URL.
- Do not force an update based on a global version value that could affect another tenant's app.
- Store URLs may be blank until the operator records the manually published listing.

## Security and acceptance requirements

- Verify two tenants can configure and build independently without identity, branding, Firebase, signing or artifact crossover.
- Verify app IDs/bundle IDs are unique, while preserving tenant #1's existing identifiers.
- Verify secret values are never serialized, logged, committed or downloadable.
- Verify failed/missing signing prerequisites fail closed.
- Verify artifact download authorization, tenant ownership, checksum and immutable build metadata.
- Verify login, catalog/menu, cart/order, order tracking/history, delivery and kiosk flows for each configured app.
- Verify version policy and per-tenant update URL behavior.
- Record manual publication separately from build completion; never infer store publication from artifact creation or download.

## Explicitly deferred beyond M8

- Google Play Console OAuth/API integration and automated Play Store upload/submission.
- Apple Developer/App Store Connect API integration and automated App Store upload/submission.
- Automated store review, rollout and publication status synchronization.
- Restaurant approval inside Cloud Bistro for store submissions (there is no automated submission in this scope).

These can be introduced in a later milestone without changing the build/artifact ownership model.

## Build Manager implementation references

- M8-BUILD-RUNNER-CONTRACT.md defines the GitHub Actions workflow, HMAC payload/callback authentication, ephemeral per-job workspace, tenant signing material handling, private S3 artifact storage and platform-specific build requirements.
- The Super Admin Build Manager is available at the platform /platform/mobile-builds route after the database migrations are applied.
- Configure GITHUB_ACTIONS_TOKEN, GITHUB_ACTIONS_REPOSITORY, GITHUB_ACTIONS_MOBILE_BUILD_WORKFLOW, GITHUB_ACTIONS_MOBILE_BUILD_REF, GITHUB_ACTIONS_BUILD_SECRET, MOBILE_BUILD_DISK=s3, matching AWS S3 settings, the repository Actions secrets and a database queue worker on mobile-builds.
- Android signing material is a tenant/app-specific JKS/keystore. iOS requires both a P12 distribution certificate and a matching provisioning profile; GitHub-hosted macOS/Xcode runs the iOS workflow.
- The signing vault encrypts uploaded signing payloads at rest. Runner dispatch requires active, non-expired signing material and sends it only over TLS to the trusted runner.
- The GitHub Actions release workflow is committed on the M8 branch. It becomes dispatchable after the workflow is merged to main and the required GitHub repository secrets and Laravel deployment settings are configured; live signed release acceptance is still pending.
- The version policy API is exposed under the tenant API at /api/app-version/{appType}/{platform}?current_version=x.y.z and requires the active tenant installation header. Customer, Delivery and Kiosk clients include the update prompt integration.
