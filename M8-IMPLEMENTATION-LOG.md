# M8 — Implementation log

## Status

**In progress.** The owner-approved workflow and account-ownership boundaries remain defined in [M8-GOOGLE-FIREBASE-APP-DISTRIBUTION.md](M8-GOOGLE-FIREBASE-APP-DISTRIBUTION.md). This log records implementation only; no connection, registration, build, or publishing feature is considered complete until its acceptance tests pass.

## Implementation slice 1 — tenant-isolated Google/Firebase records

- Added tenant-owned Google integration records with one Google connection per tenant.
- Added separate Customer, Delivery, and Kiosk Android/iOS app-registration records.
- OAuth credential payloads and app configuration payloads use Laravel encrypted Eloquent casts and are hidden from model serialization.
- Added database uniqueness constraints to prevent duplicate tenant app/platform registrations and duplicate platform application identifiers across restaurants.
- Added explicit connection and registration lifecycle states, verification timestamps, and revocation metadata.

### Security notes

- Google OAuth authorization/callback, single-use state validation, tenant/user/permission revalidation, encrypted token storage, status reporting, disconnect, and audit events are implemented. Firebase project discovery, app registration, and automatic token refresh were added in implementation slice 3 and still require live API verification.
- No credentials are committed to the repository.
- Existing tenant Firebase web configuration and private service-account media handling remain separate legacy paths and must be reconciled deliberately rather than overwritten.
- Never treat a Firebase app registration as proof of a trusted tenant installation; the existing tenant app installation selector remains distinct.

### Next implementation slices

1. Complete Firebase configuration delivery and project/app registration verification, including two-tenant isolation tests.
2. Google Play Console authorization and app ownership verification.
3. Tenant-specific build configuration and isolated Android/iOS signing-material handling.
4. Build Manager UI, build/sign pipeline, artifact checksums, store links, restaurant approval gate, automated store submission and deployment tracking.
5. Cross-tenant authorization, OAuth callback abuse, token refresh, and remote credential-revocation tests.

## Implementation slice 2 — restaurant-admin Google OAuth

- Added a restaurant-admin endpoint to start Google OAuth and return the authorization URL.
- OAuth state is cryptographically random, stored server-side with a ten-minute expiry, and consumed once on callback.
- The callback revalidates that the initiating user is still active, belongs to the same tenant, and still has the integration-management permission.
- Google OAuth tokens are stored only in the tenant's encrypted integration record; credential fields are hidden from model serialization.
- Added connection status and disconnect endpoints, plus tenant integration audit events.
- Disconnect attempts Google-side token revocation and removes local credentials regardless; the audit record records whether remote revocation was confirmed.
- Added platform OAuth client environment variables to `web/.env.example`. Configure the exact redirect URI in Google Cloud Console before enabling this feature.

### Current limitations / verification gate

- The OAuth flow is implemented but has not been run against a real Google OAuth client or a provisioned database.
- At the time of this implementation slice, automatic access-token refresh, Firebase project listing/selection, Firebase app creation, Google Play access, and UI wiring were not implemented. Slice 3 subsequently added refresh and Firebase API endpoints; live verification remains open.
- OAuth credentials are delegated by the restaurant user; Cloud Bistro's Google OAuth client ID/secret are platform configuration, not tenant secrets.
- Google Cloud IAM permissions on the selected project remain the effective authorization boundary. Grant only the minimum project roles needed.
- No CI was run during this implementation slice.

## Implementation slice 3 — Firebase project and app management API

- Added automatic OAuth access-token refresh using the restaurant's encrypted refresh token; failed refresh moves the connection to `needs_reauth`.
- Added Firebase project discovery for projects accessible to the connected Google account.
- Added server-side project selection that verifies the project is actually visible to that tenant's connected Google identity before saving it.
- Added idempotent Firebase Android/iOS app registration for Customer, Delivery, and Kiosk apps. The API checks existing Firebase apps before creating new ones so retries do not blindly duplicate remote registrations.
- Firebase app configuration is stored encrypted per tenant/app registration and can be retrieved only through a tenant-scoped authenticated endpoint.
- Added tenant integration audit events for project selection and app registration.

### Verification still required

- These Firebase Management API calls have not yet been exercised against a real Google account/project.
- Verify Android and iOS app creation, configuration response formats, Google IAM denial behavior, retry after partial remote success, and two-tenant isolation before checking off the M8 acceptance tasks.
- No CI or GitHub Actions workflow was triggered.


## Owner decision update — Cloud Bistro-managed deployment

The owner selected **Option A** on 2026-12-13:

- Cloud Bistro manages tenant-authorized app configuration, signing, builds, artifact upload, store submission, rollout/deployment operations and status tracking.
- Each restaurant continues to own its Google Play Console and Apple Developer/App Store Connect accounts, app listings and developer identity.
- The restaurant must give explicit final approval inside Cloud Bistro for each production release. Approval is tied to the exact app, version, release notes, target store/track and artifact checksum.
- Cloud Bistro must fail closed if approval is missing, stale, revoked, or does not match the exact artifact. No production submission may occur before approval.
- Store-provider review and acceptance remain controlled by Google and Apple. Cloud Bistro reports those statuses accurately and never equates build/upload with publication.
- Credentials remain encrypted, tenant-isolated, least-privilege, auditable and revocable. No account passwords or signing secrets belong in Git or chat.

Implementation consequence: M8 scope now includes Google Play Console and App Store Connect authorization, secure tenant signing-material management, store submission automation, approval/audit workflow, and deployment-state tracking. The restaurant is the final approver; Cloud Bistro is the authorized operator.

## Final deployment-scope decision — manual store publication

The owner superseded the earlier Option A store-submission decision. The final M8 workflow is:

- Cloud Bistro configures, builds, signs, validates and packages tenant-specific Customer, Delivery and Kiosk artifacts.
- Cloud Bistro operators download the artifacts and publish them manually outside the platform.
- Restaurants do not connect Google Play Console or Apple Developer/App Store Connect accounts.
- Store OAuth, automated uploads/submissions, approval gates for API-driven store submissions and provider status synchronization are deferred.
- Build completion, artifact download and manually attested publication are distinct states.
- Android release builds must not use debug signing. iOS IPA builds require a macOS/Xcode runner and valid signing assets.
- No store account credentials are required for M8.

This decision replaces the previous Option A deployment entry for current scope. Earlier OAuth/Firebase code remains in place as an optional Firebase configuration path; live Google API verification remains outstanding.

## Implementation slice 4 — Build Manager and Flutter build configuration foundation

- Added tenant-owned mobile build records with immutable JSON configuration snapshots, app/platform/version/build identifiers, lifecycle timestamps, runner reference, logs, failure reason, artifact metadata and manual publication metadata.
- Added the Super Admin Build Manager page to queue Customer, Delivery, Kiosk or all three app jobs for Android or iOS and inspect build history/logs.
- Build jobs are dispatched on the dedicated database queue connection; Flutter compilation is not performed inside a PHP web request.
- Added an HMAC-signed, timestamped runner dispatch contract and an API callback with a five-minute replay window.
- A successful runner callback is accepted only when the artifact exists on the configured storage disk, remains inside that tenant/build namespace, and its reported size matches storage.
- Authorized platform admins download artifacts through a guarded endpoint. The endpoint rechecks SHA-256 and size before streaming and audits the download.
- Added manual publication attestation fields and audit events. This does not claim Google/Apple API verification or automatic store publishing.
- Added Flutter build-time CLOUDBISTRO_API_BASE_URL and CLOUDBISTRO_APP_NAME support in all three apps. Existing defaults remain unchanged for legacy builds.
- No CI or GitHub Actions workflow was triggered.

### Deployment prerequisites and verification limits

- The isolated runner is an external service and must implement the /v1/builds contract, use a clean per-job workspace, upload artifacts to the configured private storage disk under the exact tenant/build prefix, and call the HMAC callback.
- Configure MOBILE_BUILD_RUNNER_URL, a high-entropy MOBILE_BUILD_RUNNER_SECRET, MOBILE_BUILD_DISK, and a database queue worker listening on mobile-builds. The artifact disk must not be public.
- The runner must use allowlisted Flutter commands and targets, never interpolate user input into shell fragments, and require tenant-specific release signing. Android release must fail without a valid release keystore; iOS requires a macOS/Xcode runner and valid Apple signing assets.
- The current Build Manager form creates configuration snapshots but does not yet provision/rotate signing material, dynamically rewrite all native application identifiers/assets, or inject optional Firebase config into every app.
- This repository-only session cannot execute PHP migrations/tests or Flutter builds. These changes are committed implementation, not a verified production build pipeline.


## Implementation slice 5 — signing vault, native app identity and version policy

- Added a tenant/app/platform-specific signing credential vault for Android keystores, iOS distribution certificates and iOS provisioning profiles.
- Signing file bytes, keystore/P12 passwords, Android key alias and key password are stored in an encrypted Eloquent payload. Secret payloads are hidden from model serialization.
- Super Admin can rotate signing material and revoke it; revocation clears the encrypted payload and creates a platform audit event.
- The build dispatcher now blocks a job before runner dispatch unless its required active, unexpired signing material exists: one Android keystore or both an iOS distribution certificate and provisioning profile.
- Signing payload is included only in the authenticated TLS runner request. The runner contract must keep it out of logs and ephemeralize it after signing.
- Android Gradle configurations now accept tenant application IDs and app display names from the isolated runner environment. Android release tasks explicitly fail closed if a complete key.properties/keystore is absent; debug tasks remain unaffected.
- Added tenant app version policy API output for minimum/latest version, mandatory/recommended update flags and manually recorded release URL.
- Added route-boundary tests for Build Manager, signing endpoints, runner callback and tenant version policy. They have not been executed because CI was explicitly deferred.
- All three Flutter apps now accept build-time API origin and display name values while retaining existing defaults for legacy builds.

### Remaining technical work

- Implement and deploy the actual isolated runner service and its signed request/callback contract; no build server is currently running from this repository.
- Add unique tenant/app/platform identity records and migrate tenant #1's existing native IDs before creating new restaurant IDs.
- Complete tenant branding assets/theme injection, optional Firebase config injection and iOS bundle/display-name build overrides.
- Wire minimum/latest version prompts into all three Flutter clients; the API policy endpoint alone does not enforce updates in the client.
- Add encrypted storage retention/backup policy and signing-certificate expiry monitoring.
- Run backend tests/migrations and all three Flutter analyses/release builds on provisioned runners after M8 implementation is finished; no CI has been run.


## Implementation slice 6 — unique app identities and optional Firebase runtime

- Added tenant/app/platform identity records with global platform/application-ID uniqueness and tenant-scoped identity uniqueness.
- The identity migration preserves Tenant #1's current Android IDs and iOS bundle IDs before new tenant IDs are accepted. Existing Firebase app registrations are imported when possible.
- Build creation reuses Tenant #1's preserved IDs; new tenant IDs are checked against the global uniqueness constraint and persisted in the identity table.
- The three Android Gradle projects now accept application ID and launcher display name from runner environment variables. The runner contract documents iOS bundle identifier and display name overrides.
- Firebase initialization is now controlled by the CLOUDBISTRO_FIREBASE_ENABLED Dart define in all three Flutter apps. Android Google Services plugin application is conditional on a tenant-specific google-services.json being present in the isolated workspace.
- When an app identity has Firebase enabled, build configuration requires a registered tenant/app/platform Firebase registration with decrypted tenant-owned configuration. The snapshot carries only that app's configuration; disabled apps do not receive another tenant's configuration.
- No CI was run. The external runner must implement the Firebase file placement/removal rules and the iOS Xcode build settings described in the runner contract.


## Implementation slice 7 — per-app update policy administration

- Added minimum supported version and release channel fields to each tenant/app/platform identity.
- Added a Super Admin editor for each configured identity and audit events for policy changes.
- The tenant app-version API now resolves minimum version and release channel from that exact tenant/app/platform identity, falling back to the legacy tenant-wide minimum only when no per-app minimum is set.
- The API reports mandatory and recommended update state and exposes the release URL only after an operator has recorded manual publication.
- Flutter client-side update prompts and mandatory blocking screens remain outstanding; the endpoint is not a substitute for client enforcement.


## Implementation slice 8 — restaurant branding inputs

- Added private logo and splash image uploads to the Build Manager. Files are stored on the configured private mobile-build disk under tenant/app-specific paths and referenced in the immutable build snapshot.
- Added a private-storage write failure guard so the build cannot silently reference a missing uploaded asset.
- All three Flutter apps accept CLOUDBISTRO_PRIMARY_COLOR at compile time and apply it to their base Material theme.
- The runner contract now requires copying tenant logo/splash assets into the isolated app workspace and generating the native launcher/splash resources using the app asset tooling.
- Native icon/splash generation remains runner work and has not yet been executed or verified.


## Implementation slice 9 — Flutter update prompts

- Added a startup version-policy check to Customer, Delivery and Kiosk apps using the tenant API origin and compile-time app version/platform defines.
- The clients show a recommended update dialog when a published release is available and a non-dismissible mandatory update dialog when the installed version is below the app's minimum supported version.
- Release links are opened externally only when they use HTTPS. Network failures are fail-open so a temporary connectivity issue does not prevent app startup.
- The runner must pass CLOUDBISTRO_APP_VERSION and CLOUDBISTRO_APP_PLATFORM in addition to the API/name/branding/Firebase defines.
- The Flutter changes have not been analyzed or built yet because CI/build verification remains deferred until the M8 implementation batch is finished.


## Implementation slice 10 — tenant app installation binding

- Build creation now provisions or reuses the tenant/app/platform installation record and includes its public installation ID in the immutable build snapshot.
- Revoked installation records fail closed instead of being silently reactivated.
- The runner must pass the snapshot installation ID as TENANT_INSTALLATION_ID to the matching Flutter app.
- A verified successful build activates the matching tenant/app/platform installation only when its bundle identifier matches the build snapshot.
- Runner lifecycle callbacks now create platform audit events for build success, failure and blocked outcomes.


## Implementation slice 11 — Firebase registration and app identity linkage

- Firebase app registration now checks the tenant's configured app identity before calling Google, rejects application IDs already assigned to another tenant, and binds successful registrations to the tenant/app/platform identity.
- Build snapshots now carry only the matching registered Firebase configuration when that identity has Firebase enabled; missing configuration blocks the build instead of falling back to a shared/default project.


## Implementation slice 12 — GitHub Actions release infrastructure

- Replaced the separately hosted HTTP runner architecture with GitHub Actions workflow dispatch. Laravel's queue job now dispatches only the immutable build UUID, app type and platform to the repository workflow.
- Added an HMAC-authenticated payload endpoint. The workflow retrieves the exact tenant/app/platform snapshot and encrypted signing material over HTTPS only after signature, timestamp, build state and signing validity checks.
- Added GitHub-hosted Linux Android builds (signed AAB + APK packaged together) and macOS/Xcode iOS IPA builds. The workflow injects tenant API origin, app identity, display name, version, build number, primary color, installation ID, optional Firebase config and tenant branding assets.
- Added tenant iOS bundle identifier/display name rewriting, provisioning profile matching, IPA bundle ID validation and code-sign verification.
- GitHub Actions uploads artifacts to private S3; a signed callback reports artifact path, name, SHA-256 and size. Laravel verifies the S3 object, private visibility, tenant/build prefix, size and hash before marking the build successful.
- Added a one-pass M8 verification workflow for Flutter analysis/debug builds and backend PHP syntax/route tests.
- Release execution is not yet accepted: the workflow must be merged to main, required GitHub repository secrets and Laravel environment settings must be configured, and real tenant signing credentials plus S3 access must be supplied. No successful signed release build is claimed until that run passes.
