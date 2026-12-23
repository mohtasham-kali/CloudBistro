# Cloud Bistro SaaS Conversion — Milestones & Task List

> **Project:** Cloud Bistro  
> **Repository:** `ShaheenDevs/Cloud-Bistro`  
> **Current baseline:** Laravel 12/PHP 8.2 backend in `web/`, plus three Flutter applications: customer, delivery, and kiosk.  
> **Target:** Convert the existing single-restaurant product into a multi-tenant SaaS while preserving the current installation as the first tenant.

## Status legend

- ⏳ Pending
- 🔄 In progress
- ✅ Done
- ❌ Rejected / intentionally out of scope
- ⚠️ Blocked

All tasks start as **⏳ Pending**. Update the status only after implementation and verification. A milestone is complete only when its acceptance criteria pass.

## Confirmed architecture decisions

| Area | Decision |
|---|---|
| Tenant storage | Shared database; tenant-owned records are scoped by a stable restaurant/tenant identifier |
| Plans | Feature-based packages/entitlements; no usage-metering requirement in this phase |
| Billing | Manual subscription payment with transaction proof upload and Super Admin approval/rejection |
| Domains | Platform subdomains and optional custom restaurant domains |
| Mobile distribution | Separate branded builds for each restaurant (customer, delivery, and kiosk where applicable) |
| Mobile deployment ownership | Cloud Bistro manages signing, builds and store submissions through each restaurant's authorized developer accounts; every production release requires the restaurant's explicit final approval |
| Existing installation | Convert current data/configuration into the first tenant; do not discard existing restaurant data |
| Customer identity | Customer accounts are tenant-specific: registering in Restaurant A does not create an account in Restaurant B; each restaurant has separate customer authentication and data |
| Branch behavior | Preserve the existing branch system and workflows; branches remain locations inside a restaurant and are not replaced by tenant IDs |
| Brand identity | Product name is **Cloud Bistro** throughout all projects; use repository-root `logo.png` for general/platform branding and `app_logo.png` for app branding, subject to asset-dimension/usage review |

## UI/UX and design-system constraint (confirmed)

**Do not redesign the product.** Every new Super Admin page, restaurant dashboard page, screen, form, table, modal, navigation item, and button must follow the existing project's design system and established UI/UX patterns.

- [ ] During M0, inspect and document the existing web dashboard layout, navigation, typography, spacing, colors, components, form controls, tables, buttons, modals, alerts, and responsive behavior.
- [ ] Reuse existing layouts, components, styles, and interaction patterns wherever possible; extend the current system only when a genuinely missing component is required.
- [ ] Build Super Admin screens using the existing visual language while keeping platform and restaurant permissions/navigation appropriately separated.
- [ ] Keep existing user flows and interaction behavior familiar; do not introduce a new visual theme, redesign, or unrelated UX changes as part of the SaaS conversion.
- [ ] For the customer, delivery, and kiosk apps, preserve each app's existing UI patterns; apply tenant branding only where the white-label requirements call for it.
- [ ] Review every new or modified page against existing screens before marking its task done.

**Acceptance rule:** a feature is not complete if it works functionally but introduces an inconsistent layout, component style, button treatment, or interaction pattern.

## Repository map

- `web/` — Laravel backend, web dashboard, API, migrations, routes, and server-rendered/frontend assets.
- `customer-app/foodking-customer-app/` — Flutter customer app.
- `delivery-app/foodking-delivery-app/` — Flutter delivery app.
- `kiosk-app/kiosk-app/` — Flutter kiosk app.
- `logo.png` — supplied primary logo asset.
- `app_logo.png` — supplied app logo asset.
- `new requirement.txt` — original SaaS requirements brief.

## Delivery milestones

### Confirmed customer-account and branch rules

- A customer who registers in Restaurant A must register separately in Restaurant B, even if the same person uses both restaurants' separately branded apps.
- Customer profiles, credentials/tokens, addresses, and order history are isolated by restaurant tenant.
- Restaurant staff/users and their permissions are tenant-scoped; Super Admin is a separate platform identity/authorization surface.
- Preserve the current branch system and its existing workflows. Branches remain operational locations inside a restaurant; tenant identity is an additional SaaS boundary, not a replacement for `branch_id`.
- The resolved tenant must be bound to authentication and every customer/API data access. A token or customer ID from one tenant must never work in another tenant. Existing branch selection and branch-level behavior must continue within that tenant.

### M0 — Discovery, architecture and migration safety
**Status: ✅ Owner-approved (source discovery complete; production evidence remains a rollout gate)**

- [x] Confirm production database engine: MySQL (exact server version and SQL configuration still to be collected).
- [ ] Inventory Laravel models, migrations, database relationships, queries, jobs, events, notifications, cache keys, files/media, and API endpoints that read or write restaurant data. *(Initial model/route inventory plus targeted settings, media, permissions, and notification audit recorded; full table/controller/job ownership matrix remains open.)*
- [ ] Inventory all three Flutter apps: package identifiers, display names, app icons/splash screens, API base URL configuration, tenant selection/configuration, signing/build variants, and release/update mechanisms. *(Package names, versions, Android application IDs, API-client locations, Firebase configuration presence, and launcher icon paths confirmed; iOS bundle IDs and release configuration remain open.)*
- [ ] Identify existing restaurant identity fields and decide the canonical tenant key; document any legacy aliases.
- [ ] Map platform-wide settings versus restaurant-owned operational settings and branding settings. *(Settings/media/notification/permission structures inspected; key-by-key settings classification, concrete settingable ownership, and deployed permission-team configuration remain open.)*
- [ ] Define migration, rollback, backup, and data-reconciliation strategy for converting the existing restaurant into tenant #1. *(MySQL confirmed; exact version, schema/data profile, backup and restore evidence remain open.)*
- [ ] Record supported deployment topology, DNS/TLS assumptions, and custom-domain verification approach.

**Discovery notes:** see [M0-DISCOVERY.md](M0-DISCOVERY.md) for confirmed findings, preliminary architecture, risks, migration-safety approach, and open evidence requirements.

**Exit criteria:** architecture decision record and complete data/API/app inventory reviewed; first-tenant migration plan can be run safely on a staging copy.

### M1 — Shared-database multi-tenancy foundation
**Status: ✅ Done — implementation and final CI verification passed on 2026-12-12 (`m1/shared-database-tenancy`). Production rollout gates are listed below.**

- [x] Add tenant/restaurant ownership and lifecycle fields where required; add indexes and foreign keys where appropriate.
- [x] Build trusted tenant resolution for authenticated API tokens, registered app installations, platform hosts, verified custom domains, and payment-return order ownership.
- [x] Implement tenant-scoped query and write boundaries across the reviewed models, services, controllers, jobs, events, exports, reports, notifications, and file/media access.
- [x] Separate platform administrator identities/guard from restaurant users; keep platform records outside tenant-owned user data.
- [x] Isolate tenant-sensitive queues, media storage paths, generated media links, notifications and settings. No tenant-specific scheduled tasks or shared cache APIs are registered in this application version.
- [x] Add defensive handling for missing, disabled, suspended, mismatched, or unknown tenant context.
- [x] Add automated cross-tenant regression tests for guessed IDs/model binding, tenant-owned writes, background context, payment references, media ownership and platform identity separation.

**Exit criteria:** automated backend regression tests and both SQLite/MySQL migration suites pass; production data backfill and real-device rollout remain separate operational gates.



### M1 tenant boundary hardening — implementation progress

- [x] Add reusable tenant query scopes and write guards to core tenant-owned models, including users, OTPs, addresses, orders, order items, branches, catalog, offers/coupons, kiosk machines, messages and notifications.
- [x] Fix branch-scope OR grouping so branch-wide records cannot bypass tenant filtering; preserve branch_id semantics.
- [x] Enable Spatie Permission teams keyed by tenant_id and bind/clear the active team during tenant-resolved requests.
- [x] Carry tenant identity in order, OTP and reset-password events; restore and clear tenant context in notification listeners.
- [x] Isolate password reset challenges by tenant and require a verified, unexpired reset code before changing a password.
- [x] Scope kiosk machine credentials and verify the linked kiosk user belongs to the same tenant.
- [x] Move social-login credentials/status to encrypted tenant gateway options and avoid process-global OAuth credential mutation.
- [x] Apply fail-closed tenant query/write guards to encrypted tenant gateway options; keep tenant domain/app-installation records in the pre-context control plane for verified tenant resolution.
- [x] Use tenant-owned settings in authentication, OTP and default branch resolution.
- [x] Add an explicit, idempotent Tenant #1 backfill command with a reviewed legacy-table allowlist and explicit single-tenant confirmation.
- [x] Add tenant ownership for dining tables, time slots, storefront pages/sliders, subscribers, catalog variations/extras/add-ons and offer-item pivots.
- [x] Create a separate platform_admins identity table, PlatformAdmin model, platform_admin session guard/provider, active-session middleware, and secure CLI provisioning; restaurant users cannot authenticate through the platform guard.
- [x] Add tenant ownership and query scopes for transactions, order addresses/coupons, payment-capture notifications, AI agents/chat history, user notifications, default access, translations, and restaurant menu configuration.
- [x] Remove invalid static calls to the non-static tenant context service across service, controller, and request layers.
- [x] Validate POS/table customer ownership, dining-table branch ownership, coupon tenant ownership, item quantities, and selected item variation/extra ownership at checkout.
- [x] Make tenant-owned model queries fail closed without tenant context and require a matching context for create, update, delete, and restore operations.
- [x] Resolve tenant context on storefront root and catch-all web routes as well as tenant-aware API and payment routes.
- [x] Route remaining order setup, OTP, cookies, social-media, AI, branch, and frontend order settings reads through tenant-owned settings.
- [x] Restrict shared language/currency catalogue mutations to platform context and validate language-file paths; language file editor writes JSON only.
- [x] Make the generic payment recorder reject callbacks without server-verified amount and currency; enforce tenant currency and order-total matching before creating transactions.
- [x] Add server-side amount/currency/order binding checks to bKash, Cashfree, Iyzico, Midtrans, Mollie, PayPal, Paystack, Pesapal, PhonePe, Stripe, SSLCOMMERZ, and internal credit payments.
- [x] Disable unverified gateway adapters (including Easypaisa, PayFast, MyFatoorah, Flutterwave, Mercado Pago, Paytm, Razorpay, SenangPay, Skrill, Telr, and 2Checkout) rather than accepting browser-only success callbacks.
- [x] Run fresh-install seeders inside Tenant #1 context; seed tenant-owned settings and encrypted gateway options.
- [x] Add idempotent legacy settings and SMTP/payment/SMS/social-login reconciliation to the explicit Tenant #1 command.
- [x] Complete operational/settings/media table ownership and file access code audit. (Financial, notification, AI, menu, translation, user-preference, media, and encrypted gateway-option records are tenant-scoped. Polymorphic media owners are resolved and verified during backfill; new tenant media uses isolated paths; Firebase service-account files use private storage; media conversion jobs restore tenant context. Direct settings reads in services and payment adapters were audited; only platform license settings and one-time legacy migration reads remain global.)
- [x] Enforce verified-only payment recording for supported adapters; require tenant-specific credentials before listing/accepting a gateway and reject success callbacks when that tenant's gateway is disabled. Unverified adapters fail-closed and stay hidden from checkout. (Easypaisa, PayFast, MyFatoorah, Flutterwave, Mercado Pago, Paytm, Razorpay, SenangPay, Skrill, Telr, and 2Checkout remain unavailable until provider verification contracts and sandbox tests are completed.)
- [x] Run PHP lint, SQLite and MySQL migrations, Laravel PHPUnit suites on both databases, and static analysis for all three Flutter apps. Final workflow run `49011010518` passed. Tenant #1 backfill remains gated on a verified production backup/restore.


### M1 final hardening additions — implementation and CI verification complete

- [x] Recalculate customer, POS, and table checkout line prices from tenant-owned items, active offers, selected variations/extras, coupon rules, taxes, branch/address delivery distance, and server settings; ignore client-supplied monetary totals. Added feature tests for tampered client totals and cross-tenant item IDs; final test execution remains pending.
- [x] Carry the parent item identity for configured add-ons into the customer cart payload, then rebuild add-on variations from the tenant-owned item_addons configuration rather than trusting client modifier totals.
- [x] Scope customer and restaurant-staff email/phone/username uniqueness validation to the active tenant so the same customer identity can exist independently in Restaurant A and Restaurant B.
- [x] Add a payment-reference reservation table with globally unique gateway/provider references and tenant-scoped one-payment-per-order constraints; validate money as exact six-decimal strings to prevent cross-tenant replay and concurrent duplicate payment recording.
- [x] Fix customer cart distance delivery pricing so the per-kilometre surcharge is added once, matching the server-calculated delivery charge.
- [x] Remove invalid duplicate static tenant-context hooks from message and push-notification models; tenant create/mutation enforcement is provided by BelongsToTenant.
- [x] Add tenant-media ownership migration, polymorphic owner checks, tenant-prefixed storage paths, and feature tests for tenant media assignment, read isolation, and cross-tenant owner rejection.
- [x] Add background TenantEventContext tests for active tenant restoration, context cleanup, inactive tenant rejection, and tenant mismatch rejection.
- [x] Add regression tests proving platform administrators and restaurant users are separate authentication identities and disabled platform sessions are rejected.
- [x] Run the complete backend and all three Flutter checks at M1 completion. Final GitHub Actions run `49011010518` completed successfully.

Post-M1 production rollout gates (not code-milestone blockers): complete real-device/two-tenant API smoke tests; rehearse Tenant #1 backfill on a verified MySQL backup/restore and reconcile all null/orphan/polymorphic rows; confirm owner-side Google service-account revocation and Android signing-key assessment from M0. Easypaisa remains intentionally disabled until official server-verification documentation and merchant sandbox tests are available. Do not enable it based on browser callbacks.

### M2 — Super Admin platform control plane
**Status: 🔄 Original control plane complete; requested support-access/PIN enhancements implemented in code, focused verification pending.**
**Status: 🔄 Original control plane complete; requested support-access/PIN implementation merged and targeted backend regression checks passed in PR #5. Remaining: PIN lockout/tenant-isolation and support-mode browser acceptance.**

- [x] Add a distinct Super Admin role/guard and platform dashboard, separate from restaurant administration.
- [x] Create, edit, activate, suspend, and archive restaurant/tenant profiles.
- [x] Manage tenant owner/admin invitations, access recovery, and tenant status.
- [x] Manage platform-wide settings that must not appear in restaurant dashboards.
- [x] Provide tenant overview, subscription state, assigned plan, domain status, app release settings, and operational audit trail.
- [x] Enforce platform-only authorization on every Super Admin route and API endpoint.
- [x] Add audit logs for privileged tenant, billing, domain, and plan changes.

**Exit criteria:** platform operators can manage tenants without using a restaurant account; restaurant admins cannot access platform controls.

**Additional owner-requested support/access scope (2026-12-14):**
- [x] Add Super Admin Login as Restaurant with a one-hour tenant-bound support token, persistent banner, explicit exit, token revocation and audit events.
- [x] Allow Super Admin to set/reset any restaurant user's password without the previous password (12-character minimum), set/reset a unique six-digit PIN, and enable/disable tenant users while protecting the last active Owner.
- [x] Add tenant-unique hashed six-digit PIN setup/reset and PIN login tab on the central restaurant portal; retain email/password login and isolate storefront customer login.
- [ ] Verify PIN migration on SQLite/MySQL, login throttling/lockout, support session expiry/revocation, and tenant-bound permissions before marking the enhancement complete.

### M3 — Feature packages and manual subscriptions
**Status: 🔄 Original packages/manual billing implementation and CI verification passed on 2026-12-13; requested platform receiving-details, revenue dashboard, and manual plan-assignment enhancements implemented in code, focused verification pending.**
- [x] Verify SQLite migration execution, PHP syntax, credential-reset flow, route isolation and targeted backend regression suite in PR #5.
- [ ] Complete PIN brute-force/tenant-isolation security tests and support-mode refresh/expiry/revocation browser acceptance.

### M3 — Feature packages and manual subscriptions
**Status: 🔄 Original billing implementation complete; receiving details, revenue dashboard, per-restaurant balances and manual plan assignment merged. Targeted backend regression checks passed in PR #5; browser and live payment acceptance remain.**

- [x] Create package/plan management with named feature entitlements, descriptions, pricing, billing period, and active/inactive state.
- [x] Assign plans through approved tenant subscriptions and store start/end dates, status, renewal/grace period, immutable feature snapshot, and plan-change history.
- [x] Build the tenant-facing current-plan, available-plan, payment-request and subscription-history screen in the existing dashboard.
- [x] Implement manual payment submission with server-calculated amount/currency, payment channel/reference, transaction date, and private proof upload.
- [x] Implement Super Admin review queue with approve/reject actions, reviewer, timestamp, reason, and audit history.
- [x] On approval, activate/extend the subscription according to the selected plan and billing period; on rejection, retain a clear reason and allow resubmission.
- [x] Complete entitlement enforcement and visibility across restaurant sidebar/settings navigation and relevant web/API surfaces. Gates cover branches/table ordering, POS, online orders, delivery, kiosk/KDS/OSS, analytics/dashboard/reports, AI and custom domains; API middleware remains authoritative for mobile clients.
- [x] Define behavior for expired, pending, rejected, suspended, and grace-period subscriptions; access is denied when no valid or grace-period entitlement exists.
- [x] Protect uploaded proofs with file validation, tenant-specific private storage, hidden storage paths, and authorized downloads.

**Exit criteria:** a tenant can submit proof; a Super Admin can approve/reject it; all package features are consistently enforced on every relevant server, UI, job and client surface.

**Additional owner-requested billing operations scope (2026-12-14):**
- [x] Add platform receiving bank/Easypaisa details and payment instructions to Platform Settings; expose them to authenticated restaurant billing managers.
- [x] Add monthly expected revenue, monthly approved collections, pending proof amount/count, and overdue-after-grace subscription dashboard metrics in the platform billing currency.
- [x] Add audited Super Admin plan assignment as an explicit manual override; no payment is fabricated or marked collected.
- [ ] Verify currency math, grace-period boundaries, settings authorization, plan snapshot/entitlement behavior and browser workflows.
- [x] Add audited Super Admin plan assignment as an explicit manual override; no payment is fabricated or marked collected.\n- [x] Add restaurant-specific custom package assignment with per-tenant feature overrides, negotiated price/currency, billing period, grace period and duration; store immutable snapshots and include custom pricing in revenue metrics.
- [x] Add restaurant-specific custom package assignment from a base template, with independent feature flags, negotiated price/currency, billing period, grace period and duration snapshots; audit the full override without fabricating payment.
- [x] Verify monthly expected revenue, pending payment aggregation, manual plan assignment and platform settings through targeted backend regression tests in PR #5.
- [ ] Complete browser authorization/workflow acceptance and live bank/Easypaisa payment verification.

**Implementation notes:** see [M3-FEATURE-PACKAGES-BILLING.md](M3-FEATURE-PACKAGES-BILLING.md). CI run [49034694648](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49034694648) passed: PHP syntax, SQLite and MySQL migrations, 68 Laravel tests (872 assertions), and Flutter static analysis for customer, delivery and kiosk apps. Staging/browser checks, live Easypaisa/bank proof operations, production migration rehearsal and deployment remain operational rollout gates. The route/navigation audit is implemented; existing queued media jobs were reviewed and do not execute subscription-gated features.

### M4 — Domains, tenant frontend routing and API identity
**Status: ✅ Done — implementation and CI verification passed on 2026-12-13. DNS/TLS and browser acceptance remain staging rollout gates.**

- [x] Support platform subdomains (for example, `restaurant.cloudbistro.com`) and custom domains mapped to a tenant.
- [x] Add domain ownership verification, global uniqueness checks, active/pending/failed/disabled states, primary-domain selection, and controlled reassignment that requires fresh ownership proof.
- [x] Resolve incoming storefront hostnames only through exact verified domain records; restrict the platform dashboard to explicitly configured platform hosts.
- [x] Keep dashboard and API on the platform host; expose the complete existing API route surface under canonical `/api/restaurant/{tenantPublicUuid}/...` paths.
- [x] Ensure domain, canonical path UUID, registered app-installation UUID and Sanctum user membership agree; all are selectors/identity boundaries, not substitutes for authentication.
- [x] Configure explicit trusted-proxy handling and document HTTPS/TLS, wildcard DNS, canonical primary URLs, non-credentialed CORS, and host-only secure session cookie requirements.
- [x] Add regression tests for platform subdomains, verified/custom domain resolution, pending/unknown hosts, central API path identity, installation/path mismatch, and platform-host restrictions.

**Exit criteria:** passed. CI run [49037146819](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49037146819) passed PHP syntax checks, fresh SQLite/MySQL migrations, and 74 Laravel tests (1,313 assertions) on each database. Wildcard DNS/TLS issuance, custom-domain certificate provisioning, exact trusted proxy CIDRs, and browser acceptance remain environment-specific staging rollout gates.

**Implementation notes:** see [M4-DOMAINS-ROUTING.md](M4-DOMAINS-ROUTING.md).
### M5 — Restaurant dashboard boundary and settings cleanup
**Status: ✅ Done — implementation and full CI verification passed on 2026-12-13 (GitHub Actions run `49054724197`).**

- [x] Review the primary settings screens/APIs and classify platform-wide, tenant-operational, and tenant-branding ownership; see `M5-DASHBOARD-CLEANUP.md` for the completed audit and verification evidence.
- [x] Remove/hide global license, currency-catalogue, and language-catalogue management pages from restaurant navigation; remove the tenant license API and require active Super Admin authorization for global catalogue mutations and language-editor file reads.
- [x] Preserve tenant-owned company/site/theme/order setup/tax/notification/OTP/cookies/mail/SMS/payment/social-login settings and tenant default currency/language selection; tenant mail and gateway option values use encrypted tenant-owned storage.
- [x] Keep platform defaults, packages/domains, and global license/security management behind the Super Admin control plane; restaurant merchant integration credentials remain tenant-owned.
- [x] Keep subscription/feature visibility in the restaurant dashboard and explain when features are excluded or no active plan is granting access.
- [x] Verify role permissions and direct URL/API access. Regression tests cover license route placement, platform license authorization, tenant catalogue mutation denial, and language-editor file access; the existing tenant isolation suite also passes.

**Exit criteria:** restaurant administrators see only their own operational and branding controls; hiding a menu item is never the only access control.

### M6 — Tenant white-labeling and brand assets
**Status: ✅ Done — implementation and CI verification passed on 2026-12-13. Staging and tenant-specific native app releases remain rollout gates.**

- [x] Add tenant-specific logo, app/storefront identity, primary/secondary theme colors, and supported branding fields.
- [x] Use root `logo.png` for Cloud Bistro platform/general branding and `app_logo.png` for app branding; preserve the originals as source assets.
- [x] Provide tenant logo upload, validation, image constraints, fallback behavior, and safe tenant-owned media storage.
- [x] Apply tenant branding to storefront, restaurant dashboard, order emails, printed receipts and mobile runtime configuration.
- [x] Ensure platform Super Admin surfaces retain Cloud Bistro platform identity.
- [x] Prevent one tenant's branding/media from appearing in another tenant's pages, cache, notifications, or app configuration.

**Exit criteria:** passed. CI run [49040198123](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49040198123) passed PHP syntax, SQLite/MySQL migrations, 78 Laravel tests (1,335 assertions) on each database, the production Vite build, and Flutter static analysis for customer, delivery and kiosk apps. Native launcher icons and store artwork remain per-tenant build-time release steps.

**Implementation notes:** see [M6-WHITE-LABELING.md](M6-WHITE-LABELING.md).
### M7 — Cloud Bistro naming and project-wide identity
**Status: ✅ Done — Cloud Bistro platform/app branding implemented and verified. Flutter matrix passed in [run #40](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49114762425); the added cross-platform branding contract passed in [run #45](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49118516907).**

- [x] Set Laravel application and mail sender defaults to Cloud Bistro while keeping restaurant storefront names tenant-configurable.
- [x] Use the approved root `logo.png` and `app_logo.png` sources in all three Flutter projects; configure launcher icon and native splash generation without stretching source assets.
- [x] Set customer, delivery and kiosk Android labels and iOS display names to Cloud Bistro Customer, Cloud Bistro Delivery and Cloud Bistro Kiosk.
- [x] Align iOS `CFBundleName` metadata with the visible display names.
- [x] Set kiosk web manifest name, short name and description to Cloud Bistro.
- [x] Preserve tenant runtime branding and existing Android application IDs, iOS bundle identifiers, Firebase registrations, signing configuration and store identities.
- [x] Preserve Dart package/import names and vendor/historical identifiers where changing them would break compatibility.
- [x] Add a repeatable CI branding contract check for platform defaults, tenant-dynamic storefront title, byte-for-byte logo asset parity, Android/iOS display metadata and kiosk web manifest.
- [x] Verify Flutter dependency resolution, launcher/splash generation, static analysis and Android debug APK builds for customer, delivery and kiosk apps.

**Implementation notes:** see [M7-CLOUD-BISTRO-IDENTITY.md](M7-CLOUD-BISTRO-IDENTITY.md). The M7 workflow is `.github/workflows/m7-cloud-bistro-identity.yml`; the branding contract is `scripts/verify-m7-branding.py`.

**Exit criteria:** Cloud Bistro platform identity and app display branding are consistent across the reviewed platform and mobile surfaces; tenant branding and compatibility-sensitive store identities remain intact.

### M8 — Tenant-branded mobile builds and manual distribution
**Status: 🔄 In progress — PR #7 adds Super Admin Firebase native app configuration, selectable VPS/S3 private artifact storage, and a dedicated tenant detail page. CI and real signed build acceptance are pending. VPS local storage is the default; S3 is optional and can be enabled later from Platform Settings.**

**Final deployment decision:** Cloud Bistro builds, signs, validates and packages apps. Cloud Bistro operators download the release artifacts and publish them manually. Google Play Console and Apple Developer/App Store Connect connections and automated store submissions are not M8 requirements.

- [x] Define tenant/app/platform build configuration (tenant, API origin, app display name, logo/icon/splash, theme, environment, unique application ID/bundle ID, version/build number).
- [x] Preserve tenant #1's existing Android application IDs and iOS bundle IDs; enforce unique identifiers for additional tenants.
- [x] Implement isolated, immutable build workspaces using per-job GitHub-hosted runners; never mutate shared Flutter source between tenant builds.
- [x] Implement optional tenant-owned Firebase project selection and separate Customer/Delivery/Kiosk Android/iOS registrations; never fall back to another tenant's Firebase config.
- [x] Add Super Admin Firebase configuration management for each tenant/app/platform, validating Android google-services.json and iOS GoogleService-Info.plist and encrypting native config at rest for build-time injection.\n- [ ] Verify all six app registrations against live authorized Firebase projects and run tenant-specific release builds.
- [x] Integrate tenant runtime configuration in all three Flutter apps, including API origin, app identity, installation ID and update policy; keep server-side tenant resolution authoritative.
- [x] Implement encrypted, tenant-isolated Android keystore and iOS signing-material storage with rotation, audit and short-lived GitHub Actions payload retrieval.
- [x] Ensure Android release builds fail closed without a valid release keystore; prohibit debug signing for release artifacts.
- [x] Implement GitHub Actions Android AAB/APK and macOS/Xcode IPA build orchestration; release runner uploads artifacts through a signed Cloud Bistro endpoint to the selected private storage driver. S3 credentials are not required while VPS storage is active.
- [ ] Execute signed Android AAB/APK and iOS IPA release builds and verify uploaded artifacts on the configured GitHub Actions infrastructure (requires GitHub runner secrets and per-tenant signing material).
- [x] Implement Build Manager records, status lifecycle, logs, immutable configuration snapshot, artifact size and SHA-256 checksum.
- [x] Store artifacts on private configurable storage (VPS local disk by default; optional encrypted AWS S3 credentials in Platform Settings) and implement authorized downloads with checksum verification and audit events. Each artifact remembers its original disk so VPS artifacts remain available after switching new builds to S3.
- [x] Record manual publication separately from build/download; allow operators to record published version/date/store URL without claiming provider API verification.
- [x] Implement tenant/app-specific minimum/latest version metadata, recommended/mandatory update policy and download URL endpoint.
- [x] Integrate version/update prompts and mandatory policy in Customer, Delivery and Kiosk apps.
- [x] Implement restaurant-admin delegated Google OAuth authorization with expiring single-use state, tenant/user/permission revalidation, encrypted tenant-owned token storage, connection status, disconnect/revocation attempt and audit events.
- [ ] Verify tenant-bound auth tokens, app installation identity and server-side tenant resolution; reject cross-tenant app/config access.
- [ ] Add backend tests for build authorization, tenant isolation, signing prerequisite failures, artifact download/checksum, version policy and manual publication audit.
- [ ] Verify two test tenants across Customer, Delivery and Kiosk app builds, branding, login, catalog, cart/order, tracking, delivery and kiosk workflows.\n- [x] Add dedicated Super Admin restaurant detail page with package/feature history, due proof totals, payment history, URLs/domains, app/Firebase status, signing inventory, build artifacts and audit timeline.

**Approved onboarding and release workflow:**

1. Super Admin creates the restaurant tenant.
2. Operator configures restaurant branding, app identities and enabled app types.
3. Cloud Bistro generates a tenant-specific immutable build configuration.
4. Firebase is connected/configured only when required; each app receives its own tenant-specific config.
5. Cloud Bistro builds, signs and validates release artifacts.
6. Build Manager stores artifacts privately with checksums and release metadata.
7. Authorized Cloud Bistro operator downloads the artifacts.
8. Cloud Bistro team publishes manually outside the platform and records publication details.

**Explicitly deferred:** Google Play Console connection, Apple Developer/App Store Connect connection, automated store upload/submission, store approval workflow and store status synchronization.

**Additional owner-requested Build Manager scope (2026-12-14):**
- [x] Auto-select the central HTTPS API origin when a restaurant is selected; the registered installation ID binds mobile API requests to that tenant.
- [x] Display the selected tenant's active primary HEX color in a live swatch and make the build snapshot resolve it server-side.
- [ ] Verify API URL compatibility and branding isolation across two tenants and Android/iOS runner outputs.

**Exit criteria:** two test tenants have independently configured and verified release builds for supported app/platform combinations; tenant identity, app IDs, branding, Firebase and signing do not cross; artifacts are signed, private, downloadable only by authorized operators and checksum-verifiable; version policy is tenant/app scoped; manual publication is tracked separately. iOS acceptance requires an available macOS/Xcode runner and valid signing material.
### M9 — Automated quality gates and GitHub Actions
**Status: ⏳ Pending**

- [ ] Add GitHub Actions workflows for pull requests and pushes to the primary branch.
- [ ] Laravel checks: dependency install, PHP version alignment, formatting/static checks where configured, migrations on a disposable test database, and automated tests.
- [ ] Flutter checks for all three apps: dependency resolution, formatting, static analysis, and tests.
- [ ] Add secret-safe CI configuration and document required repository variables/secrets; never commit credentials, signing keys, or production environment files.
- [ ] Add tenant-isolation, subscription-entitlement, payment-approval, domain-resolution, and version-policy tests to the CI gate.
- [ ] Add build smoke checks for branded app variants without exposing signing material.
- [ ] Document local verification commands and required environment services.

**Exit criteria:** CI runs reproducibly and blocks merges on failing backend/app checks; security-critical multi-tenant tests are part of the required suite.

### M10 — First-tenant conversion, rollout and production readiness
**Status: ⏳ Pending**

- [ ] Implement an idempotent migration/command to convert the existing restaurant, users, settings, products, orders, media, and related records into tenant #1.
- [ ] Preserve existing IDs/relationships where practical; document any unavoidable remapping.
- [ ] Run migration against a production-like staging copy and reconcile row counts, totals, media references, and order history.
- [ ] Add backup/restore and rollback runbooks; test restore before production cutover.
- [ ] Configure production subdomain wildcard DNS/TLS and custom-domain onboarding instructions.
- [ ] Configure monitoring, error reporting, audit retention, queue isolation, scheduled tasks, and tenant-aware operational support.
- [ ] Perform security review for tenant isolation, authorization, file uploads, domain verification, payment proof access, and secrets.
- [ ] Run end-to-end acceptance tests for tenant onboarding, plan assignment, manual payment approval, storefront/domain routing, branded apps, order lifecycle, and suspension/expiry.
- [ ] Publish deployment, upgrade, tenant onboarding, support, and disaster-recovery documentation.

**Exit criteria:** existing restaurant is live as tenant #1 with verified data parity; a second tenant can onboard and operate independently; rollback and support procedures are tested.

## Cross-cutting definition of done

A task may be marked **✅ Done** only when:
1. Implementation is committed and reviewed.
2. Relevant automated tests pass.
3. Authorization and cross-tenant isolation are verified where data access is involved.
4. Documentation/configuration examples are updated.
5. No secrets or production customer data are committed.
6. The behavior is verified in the affected web/API and mobile surfaces.

## Progress tracker

| Milestone | Status | Completion evidence |
|---|---|---|
| M0 Discovery & architecture | ✅ Done | Source discovery and architecture approved by owner; production-only evidence remains a rollout gate |
| M1 Shared-database tenancy | ✅ Done | Full backend/Flutter verification passed; production backfill remains a rollout gate |
| M2 Super Admin | 🔄 Enhancement verification pending | Original control plane complete; Super Admin support login, password reset and PIN login code added; focused backend/browser checks pending |
| M3 Feature packages & manual billing | 🔄 Enhancement verification pending | Original billing verified; receiving details, revenue cards and audited plan override added; focused billing checks pending |
| M4 Domains & API identity | ✅ Done | Domain ownership, routing and API identity verification passed |
| M5 Dashboard cleanup | ✅ Done | Super Admin settings boundary and regression tests passed |
| M6 White-labeling | ✅ Done | Tenant branding isolation and CI verification passed |
| M7 Cloud Bistro naming/assets | ✅ Done | Platform defaults, three app labels/assets and branding contract updated; Flutter builds passed in run #40 |
| M8 Tenant-branded mobile builds | 🔄 In progress | Firebase/OAuth, Build Manager, signed runner handoff, private artifact integrity/download, encrypted signing vault, unique tenant app identities with Tenant #1 ID preservation, Android identity overrides, optional Firebase runtime flags and version-policy API committed; runner/iOS integration, per-app policy API/admin controls committed; Flutter client update prompts committed; Build Manager tenant URL/color auto-selection added; native asset generation and two-tenant verification remain open |
| M9 GitHub Actions | ⏳ Pending | Passing CI checks on PR |
| M10 First-tenant conversion & rollout | ⏳ Pending | Staging data reconciliation + rollout sign-off |

## Scope notes and dependencies

- Feature entitlements are the package model for this release; metered quotas, automatic recurring billing, and payment-gateway checkout are not included unless later approved.
- Manual billing requires an auditable payment-proof review flow; uploading a screenshot alone must never activate a subscription.
- Branded apps mean separate tenant-specific builds from shared source, not necessarily separate codebases. App-store account ownership, signing, and release automation need confirmation during M0.
- Custom domains apply to storefront/frontend routing. Dashboard and API remain centrally hosted unless a later architecture decision changes that.
- The repository currently contains `logo.png` and `app_logo.png` at its root. Their exact usage and dimensions must be checked before generating icon variants.
- Do not mark a milestone complete merely because its UI exists; verify the server-side enforcement and acceptance criteria.

- [ ] Audit authentication and API request boundaries for tenant isolation. *(Targeted customer auth, address, checkout/order, and public API route review found tenant-unaware email/phone login/signup/social login, global OTP lookup, address route-model ownership gaps, client-supplied checkout foreign keys/prices, and shared API-key-only public routing. Full endpoint/job audit and remediation remain open.)*
- [ ] Define trusted tenant resolution for restaurant apps, storefront hosts/custom domains, Sanctum tokens, and background jobs without changing existing branch behavior.
- [ ] Add cross-tenant negative tests for customer identity/token, addresses, orders, catalog references, coupons, branches, and notifications.


### Additional M0 audit — dashboard orders and notification dispatch

- [ ] Complete tenant ownership checks for dashboard order list/detail/status/payment/POS/table-order operations. *(Targeted OrderService review found reliance on legacy branch scope and unqualified item/tax/address/coupon lookups; client-supplied item pricing and references require same-tenant validation and server-side recalculation.)*
- [ ] Scope customer administration to the active restaurant tenant. *(Inspected customer service creates branch-zero customers and performs route-bound user operations without an explicit tenant condition.)*
- [ ] Make order events/listeners/builders tenant-aware. *(Inspected events carry order IDs without tenant context; notification builders load orders, users, branch recipients, and delivery staff globally. Branch recipient rules must be preserved within the order tenant.)*
- [ ] Scope push campaigns and recipient fan-out to the tenant; classify notification templates/settings. *(PushNotificationService uses global device-token queries for broadcast and role/user targets and does not explicitly validate tenant ownership.)*
- [ ] Finish repository-wide queue, scheduler, report/export, and background execution inventory. *(No web/app/Jobs directory was present at the inspected path; package jobs, queue configuration, scheduler commands, and other background entry points remain to be checked.)*

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), sections 15–16. This remains a targeted, read-only source audit; no application code or runtime data has been changed.


### Additional M0 audit — payments, reports, kitchen screens, and broadcasts

- [ ] Scope transaction lists/exports and payment mutations to the order's tenant. *(TransactionService filters by optional branch/order/date but has no explicit tenant condition; payment/cashback paths update order transactions and customer balance by ID.)*
- [ ] Classify payment gateway definitions/options as platform defaults or tenant-owned credentials. *(PaymentGatewayService reads/updates gateway options globally by option key; tenant credentials must be isolated.)*
- [ ] Apply tenant context to KDS, order-status screens, popular-item queries, and kitchen mutations. *(Inspected KDS/order-status services query Order/Item without explicit tenant context; status events carry order ID only.)*
- [ ] Enforce tenant ownership for route-bound order, delivery user, transaction, and analytics models before read/mutation. *(Online/POS/table/delivery controllers bind models by ID; numeric route binding is not tenant authorization.)*
- [ ] Verify tenant-safe reports, PDFs, and exports, including company/theme branding. *(Order and transaction exports reuse their services; PDF paths also load company/theme/site settings globally.)*
- [ ] Add tenant membership validation to private broadcast channels and confirm external queue/cron configuration. *(User channel currently checks only matching user ID; routes/console.php has no app schedule beyond sample command, but deployment/package schedules and workers are unverified.)*

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 17. Targeted source audit only; no application code or runtime data changed.


### Additional M0 audit — core schema and model ownership

- [ ] Complete table-by-table ownership matrix (tenant, branch-within-tenant, platform-global, shared reference). *(Selected users/orders/order_items/items/branches/settings/media/transactions/notifications/analytics/kiosk models have no explicit tenant owner in inspected schema/models.)*
- [ ] Design additive tenant-column/backfill/index/FK migration sequence using verified parent relationships. *(Transactions have no declared order FK in the inspected migration; order/item/user/branch relationships need integrity checks before constraints.)*
- [ ] Analyze per-tenant customer identifier duplicates before tenant-scoped unique constraints. *(Users currently have no tenant key or tenant-aware unique indexes; same email/phone must remain reusable across tenants.)*
- [ ] Confirm production Spatie permission teams config and deployed role schema before choosing tenant role strategy. *(Migration conditionally creates teams columns based on config at migration time; repository config/deployed schema not yet confirmed.)*
- [ ] Audit cache/lock/queue payload, media path/conversion, kiosk credential, and notification ownership conventions for tenant context.
- [ ] Inspect production migration history, DB engine/version/collation, queue/cache drivers, storage disks, and external deployment configuration from a safe environment before writing exact migration DDL.

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 18. Targeted read-only source audit; no application code, migrations, or runtime data changed.


### Additional M0 audit — catalog relationships and runtime configuration defaults

- [ ] Finish ownership classification for addresses, categories, taxes, variations, extras, add-ons, coupons, offers, dining tables, analytics, messages, subscribers, and AI data. *(Selected model relationships reviewed and provisional ownership matrix recorded in M0-DISCOVERY.md section 19; remaining feature-specific behavior needs full controller/service confirmation.)*
- [ ] Confirm production cache, queue, storage/media, database, and auth configuration. *(Repository defaults are file cache, sync queue, local filesystem, MySQL/utf8mb4 strict mode, and shared web/Sanctum User provider; these are not proof of deployed settings.)*
- [ ] Define distinct platform Super Admin identity/provider and tenant staff/customer authentication boundaries.
- [ ] Complete review of existing test coverage and define tenant-isolation/migration regression suite.
- [ ] Confirm repository CI state and required checks. *(No .github/workflows directory was found at the inspected repository paths.)*
- [ ] Complete production-only evidence before rollout: live schema/config inspection, backup-and-restore rehearsal including media, DNS/TLS/custom-domain verification, signing/store access, and production-like data reconciliation.

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 19. Repository findings and defaults are documented; production environment remains unverified. No application code or runtime data changed.


### Additional M0 audit — API route surface and test readiness

- [ ] Complete effective middleware/authorization review for every admin, frontend, table, auth, payment callback, and broadcast route. *(Route groups reviewed: auth/profile/admin/frontend/table. Admin group has no group-level Sanctum middleware in its declaration; nested/controller authorization needs full verification. Public storefront/table endpoints require tenant context.)*
- [ ] Add tenant-aware route binding and trusted tenant resolution before API model lookup/authentication.
- [ ] Build automated tenant-isolation and branch-regression tests. *(Current checked-in tests inspected are only the default root smoke test and a trivial unit assertion; phpunit uses SQLite memory, sync queue, array cache/session.)*
- [ ] Verify admin route authorization and middleware at runtime with php artisan route:list and targeted feature tests in a provisioned environment.
- [ ] Verify payment callback tenant binding, signature validation, and persisted payment context.

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 20. Route review is source-based; no runtime route execution or penetration test was performed. No application code or runtime data changed.


### Additional M0 audit — mobile API identity and release configuration

- [ ] Reconcile the three apps' hardcoded API origins and shared API-key-like headers; define one central API host plus validated per-tenant app identity. *(Historical M0 finding: customer/delivery pointed at the demo FoodKing host while kiosk pointed at a different Cloud Bistro host. M8 remains responsible for consolidating tenant-aware build configuration.)*
- [ ] Remove permissive TLS certificate callbacks and verify strict certificate validation in all mobile request paths. *(All three inspected Server classes accept bad certificates in several methods.)*
- [ ] Restrict client-visible Maps/Firebase configuration and rotate any credentials that are not appropriately restricted. *(A Google Maps key is hardcoded in customer and delivery source/config; provider restrictions were not verifiable.)*
- [ ] Define tenant-specific Android/iOS build variants, unique app identifiers, branding inputs, Firebase projects, signing and release ownership. *(No tenant flavors found in inspected Android Gradle files; current app IDs/bundle IDs are fixed. Signing/store access remains external.)*
- [ ] Align current app display names and asset strategy with Cloud Bistro platform identity and future tenant white-label builds. *(M7 has since changed customer/delivery display names to Cloud Bistro Customer and Cloud Bistro Delivery; kiosk remains Cloud Bistro Kiosk. App IDs are intentionally unchanged.)*
- [ ] Verify Firebase configuration and push delivery for each mobile target, including delivery iOS configuration. (Web worker now resolves per tenant; mobile Firebase projects/APNs and device delivery still need real-device tests.)

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 21. Source review only; no mobile source, configuration, credentials, or release artifacts changed.


### Additional M0 audit — installer safety, payment callbacks, and seeded credentials

- [ ] Design a non-destructive tenant #1 conversion; explicitly prohibit the current installer `migrate:fresh` and full demo/default seeding against an existing production database. *(InstallerService::databaseSetup runs migrate:fresh then db:seed; migrate:fresh drops existing tables.)*
- [ ] Replace the installer license stub and shared API-key mechanism with platform-level installation/app registration and tenant identity controls. *(licenseCodeChecker currently returns success directly; VITE_API_KEY is a shared application gate, not tenant identity.)*
- [ ] Convert installer finalization from side-effecting GET behavior to protected, one-time setup semantics; ensure installed marker cannot be treated as SaaS tenant state.
- [ ] Make seeders tenant-aware, idempotent, and safe for production; remove predictable default account passwords and demo operational data from production seeding. *(Current DatabaseSeeder populates branches, users, catalog, orders, transactions, settings and other sample data.)*
- [ ] Bind web payment page, gateway options, settings, currency, payment attempts and callbacks to the order tenant; validate provider signature, amount/currency, provider account, idempotency and replay protection. *(Payment routes currently use route-bound gateway/order identifiers without explicit tenant middleware.)*
- [ ] Review CSRF-exempt payment callback endpoints individually and keep exemptions as narrow as provider requirements permit.
- [ ] Review committed gateway test/demo credentials; confirm none were reused in production and rotate any real credentials exposed or reused. Never copy seeded credentials into tenant production settings.

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 22. Source review only; no installer execution, migrations, database changes, credential changes, or application implementation.


### Additional M0 audit — browser payment and middleware boundary

- [ ] Protect browser payment and receipt pages with authenticated ownership or unguessable, expiring payment/receipt capabilities; an order ID alone must not authorize access.
- [ ] Ensure payment initiation can use only a gateway enabled/configured for the order's tenant; bind amount, currency, customer, order, and gateway account server-side.
- [ ] Separate browser return URLs from provider webhooks; verify provider signatures, references, amount/currency, expiry, idempotency and replay protection in every gateway adapter.
- [ ] Ensure successful receipt routes cannot expose order details through guessed IDs.
- [ ] Add purpose-specific throttling/abuse controls for login, OTP, signup, payment initiation and callbacks; generic 120/minute middleware is not sufficient.
- [ ] Resolve tenant before auth/model lookup where necessary; validate middleware order against Sanctum and route model binding.
- [ ] Replace filesystem-only installed marker and shared x-api-key checks as SaaS identity/provisioning mechanisms; retain them only where appropriate for local installation lifecycle or defense in depth.

**Latest source review:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 23. Gateway adapter internals and production callback behavior remain unverified.


### Additional M0 audit — payment adapters, AI, and notification integrations

- [ ] Separate platform gateway definitions from tenant-owned payment gateway accounts/options/secrets. *(PaymentGatewayService updates GatewayOption by option key and gateway adapters load credentials globally by provider slug.)*
- [ ] Review every enabled payment adapter for provider signature/verification, amount/currency/merchant/order reconciliation, persisted attempt binding, idempotency and replay protection. *(Representative Stripe, PayPal, Razorpay and SSLCommerz paths show incomplete checks at the adapter method level; provider SDK and external configuration behavior still require verification.)*
- [ ] Add persisted tenant-bound payment attempts and ensure browser return URLs cannot independently mark an order paid.
- [ ] Scope AI provider credentials, default agent selection, chat history, usage and retention to tenant or an explicitly approved platform policy. *(AI provider options/default agent are global in inspected services; chat history filters by user but has no tenant column.)*
- [x] Scope Firebase/notification settings, service-account media lookups, templates and push delivery configuration to the owning tenant or approved platform policy. *(NotificationService uses the global notification settings group and polymorphic media ownership.)*
- [ ] Add cross-tenant negative tests for payment credentials, AI history/provider settings and notification credential/media access.

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 24. Targeted source review only; no provider calls, payment attempts, production credential access, schema changes or application implementation.


### Additional M0 audit — messaging and social identity integrations

- [ ] Make SMS provider credentials, sender IDs, templates, OTP configuration and provider enablement tenant-aware. *(SmsGatewayService updates global GatewayOption records by option key; SmsManagerService has no explicit tenant context contract.)*
- [ ] Replace shared `.env` SMTP mutation with tenant-aware mail transport/configuration; choose platform-managed mail or tenant-owned SMTP policy. *(MailService writes SMTP credentials and sender identity into the application .env.)*
- [ ] Finish migration of existing Firebase service-account media to private storage. (New uploads are private; `media:secure-firebase-credentials` is implemented but still must be run after a verified backup. The tracked public JSON was removed from this branch; provider revocation and Git-history cleanup remain external.)
- [ ] Make social-login provider credentials, OAuth state/callback resolution and account linking tenant-aware. *(SocialLoginSetupService updates global GatewayOption records; callback state must be bound to the initiating tenant.)*
- [ ] Add cross-tenant tests for SMTP/SMS/Firebase/OAuth secrets, templates, device-token fan-out and queued notifications.

**Latest M0 source-audit notes:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 25. Source review only; live provider consoles, credentials and deployed queue behavior remain unverified. No application code or runtime settings changed.


### Additional M0 audit — tenant context and shared infrastructure

- [ ] Add trusted tenant resolution before tenant-owned auth, route binding, catalog/settings/order/payment access and callbacks; use verified domains or registered app-installation identity, not an arbitrary tenant header.
- [ ] Keep Super Admin control-plane identity/authorization separate from restaurant tenant identities.
- [ ] Define tenant namespaces for cache entries, locks, idempotency keys, rate limits and package caches; distinguish platform-global cache deliberately.
- [ ] Propagate stable tenant context through events, queued jobs, retries, batches, notifications, exports and payment callbacks; clear context between long-lived worker jobs and fail closed when missing.
- [ ] Verify deployed queue driver, worker/supervisor configuration, scheduler/cron, retry/timeout and failed-job handling; repository defaults do not establish production runtime.
- [ ] Enforce tenant ownership on every media upload/read/replace/delete/conversion/download; a polymorphic media relation or tenant-prefixed path alone is not authorization.
- [ ] Move service-account JSON, payment evidence and other sensitive files to private storage with authorized/short-lived delivery; keep intentionally public tenant assets separate.
- [ ] Define tenant-aware storage prefixes, conversions, CDN/cache behavior, backups, deletion and tenant #1 legacy-media URL compatibility.
- [ ] Add negative tests for cache collision, cross-tenant queued work/fan-out, missing tenant context, private file access and guessed media URLs.
- [ ] Verify production cache, queue, storage, object-store policy, CDN, worker and cron configuration before rollout.

**Latest M0 source/configuration review:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 26. Defaults are source facts only; deployed infrastructure is not verified. No application code or runtime configuration changed.


### Additional M0 audit — consolidated ownership matrix and tenant #1 conversion

- [ ] Review the consolidated ownership matrix and approve explicit tenant-vs-platform classification for reference data, analytics, templates, subscribers and AI agents.
- [ ] Define tenant, verified-domain and registered-mobile-app-installation control-plane tables; keep platform Super Admin separate from restaurant users.
- [ ] Define additive tenant_id coverage and parent-child same-tenant constraints for users, branches, catalog, orders/items, addresses, coupons/offers, transactions, settings/media owners, OTPs, kiosk, AI, notifications and provider connections.
- [ ] Define tenant-local email/phone/username normalization, null/empty handling, guest/soft-delete behavior and duplicate cleanup before unique indexes.
- [ ] Inspect deployed Spatie permission schema/config before choosing team-based or explicit tenant role storage.
- [ ] Preserve tenant #1 legacy user IDs/credentials, branch IDs, branch_id=0 semantics, app package/bundle IDs, URLs and media references; do not automatically promote legacy user ID 1 to platform Super Admin.
- [ ] Prepare read-only preflight queries for duplicate identities, orphan transactions, invalid parent-child references, polymorphic owner gaps, branch mismatches and tenant backfill candidates.
- [ ] Rehearse additive tenant #1 backfill on a restored production-like database and media snapshot; compare row counts, checksums and relationships.
- [ ] Write reviewed reversible migrations, backfill ledger, ambiguity quarantine process, staged constraints and rollback plan only after production schema verification.
- [ ] Never run current installer migrate:fresh or full demo/default seeder on the existing production database.
- [ ] Validate tenant isolation and branch regression across web, mobile, POS, table ordering, delivery, KDS, kiosk, payments, reports, cache, queues, media and notifications before enforcing non-null tenant keys.

**Latest M0 design consolidation:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 27. This is an architecture blueprint, not an executable migration or production sign-off. No application/schema/runtime data changed.


### Additional M0 audit — tests, CI and exit gates

- [ ] Build tenant-resolution tests for verified domains, unknown hosts, suspended tenants, registered app identities and spoofed tenant headers.
- [ ] Test independent same-email/phone customer identities, OTP, guest conversion, password reset, social login, Sanctum/device tokens and tenant-bound authentication.
- [ ] Add negative cross-tenant authorization tests for nested records, route binding, bulk operations, reports, exports, media and payment objects.
- [ ] Add branch regression tests for branch_id=0, active/default branch, POS, table orders, delivery, KDS, kiosk and reports.
- [ ] Test tenant-specific provider credentials, signed callbacks, amount/currency/reference validation, idempotency/replay, receipts, refunds and cashback.
- [ ] Test cache namespaces/locks/rate limits, queued tenant context, retries/batches, worker cleanup, scheduled jobs and notification fan-out.
- [ ] Add migration rehearsal tests on disposable MySQL matching production version, including duplicate/orphan detection, idempotent backfill, checksums, media preservation and rollback.
- [ ] Add mobile contract/release tests for app registration, tenant-bound tokens, strict TLS, multipart uploads, package/bundle continuity and Firebase/APNs routing.
- [ ] Add CI workflows for PHP/Laravel, frontend build, customer/delivery/kiosk Flutter analysis/build, MySQL migration tests and required tenant-isolation suite.
- [ ] Keep production credentials/signing material out of CI logs/artifacts and exclude destructive installer/demo seeding from production workflows.
- [ ] Review M0 architecture/ownership/tenant #1 blueprint and explicitly approve or revise it before M1 implementation.
- [ ] Complete live operational prerequisites (backup/restore, DB/config, DNS/TLS, provider consoles, queue/storage/CDN, mobile signing) before production rollout.

**Test/CI source review:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 28. Only the repository test tree and workflow directory presence were inspected; no test suite or build was executed.


### Additional M0 gap sweep — provider settings, payments and AI

- [ ] Split global payment provider definitions from tenant-owned merchant accounts/options; tenant-scope gateway list/update and validate polymorphic owner type.
- [ ] Allow-list payment adapter/request classes; do not build class names directly from arbitrary request input.
- [ ] Bind payment attempts and transactions to tenant/order/gateway/amount/currency/provider reference; verify callbacks and enforce idempotent paid/refund/cashback transitions.
- [ ] Ensure cashback balance updates resolve the customer in the same tenant as the order.
- [ ] Tenant-scope AI agent selection, prompts, credentials, usage/metering, chat history and route-bound history updates; verify authenticated user + tenant ownership.
- [ ] Replace global .env SMTP mutation with tenant-owned encrypted mail settings and tenant-aware transport selection.
- [ ] Tenant-scope SMS, social login, Firebase/push credentials and recipient fan-out; keep sensitive files private and mask secrets.
- [ ] Classify every Settings key as platform-global or tenant-owned and ensure Settings facade access always has trusted tenant context.
- [ ] Add negative isolation tests for gateway settings, payment transactions, AI history, mail/SMS/social/Firebase credentials, notification campaigns and recipients.

**Service-level gap review:** [M0-DISCOVERY.md](M0-DISCOVERY.md), section 29. Provider adapters and production credentials still require individual verification.


### Additional M0 confirmed service-level gaps

- [ ] Enforce authenticated-user + tenant ownership when updating AI chat history by route-bound ID; scope AI agent and usage configuration.
- [ ] Scope push campaign list/show/delete/export to tenant; validate role/user/branch and select push recipients within tenant before applying existing branch targeting.
- [ ] Replace global mail Settings/.env mutation with tenant-owned encrypted SMTP credentials and tenant-aware mail transport.
- [ ] Scope SMS/social-login/AI provider options by tenant + provider model type + provider ID; reject ambiguous option-name-only updates.
- [ ] Enforce address owner on update/delete as well as list/store; checkout address must belong to authenticated customer and active tenant.
- [ ] Rebuild order totals/prices/taxes/discounts server-side and validate every item, branch, variation, extra, coupon and address against the same tenant.
- [ ] Ensure transaction list/export use one tenant-scoped service query; scope role route binding and prevent restaurant access to platform roles.
- [ ] Add negative tests for AI history IDs, address IDs, push campaign/recipient IDs, provider option IDs, role IDs and order/catalog references across tenants.


### M0 service-level staff, branch and catalog audit

- [x] Review staff, branch, role/permission and catalog/promotion service read/write paths; record concrete tenant-boundary gaps in section 31 of `M0-DISCOVERY.md`.
- [ ] Design tenant-scoped staff CRUD and validate staff branch/role assignments while preserving branch-zero behavior.
- [ ] Scope branch CRUD, default-branch settings and service-area zone lookup by tenant.
- [ ] Decide tenant-role strategy after confirming deployed Spatie teams schema/config; separate platform roles and permissions.
- [ ] Scope item/category/tax/attribute/variation/extra/addon CRUD, sorting, translations and media by tenant.
- [ ] Enforce same-tenant item/category/tax/attribute/addon and offer/item associations, including variation IDs updated inside ItemService.
- [ ] Scope coupon/offer lookup, CRUD, date checks, coupon usage limits and offer overlap checks to tenant; make coupon-code uniqueness tenant-local.
- [ ] Add cross-tenant negative tests for staff, branches, roles, catalog, coupons and offers, plus existing branch regression coverage.


### M0 route authentication audit

- [x] Inspect API route middleware, admin controller middleware and shared API-key behavior; record the missing universal admin authentication boundary in section 32 of `M0-DISCOVERY.md`.
- [ ] Add universal Sanctum/session authentication to restaurant admin API routes before controller execution and route-model binding.
- [ ] Separate public storefront/table/customer routes from restaurant admin and platform Super Admin routes.
- [ ] Enforce tenant-bound staff membership and per-action permissions consistently across admin read/write/export endpoints.
- [ ] Create separate platform Super Admin authentication and authorization; deny restaurant identities access to platform routes.
- [ ] Demote the shared API key to a secondary app gate; introduce registered app/tenant identity without trusting arbitrary tenant headers.
- [ ] Test anonymous access, permission denial, cross-tenant access, platform-vs-tenant role separation and all intentionally public endpoints.
- [ ] Audit refresh-token, installer, payment callback, broadcast and health routes for explicit identity/signature/tenant requirements.


### M0 public endpoint and payment boundary audit

- [x] Review payment browser routes/callbacks, table ordering, token refresh, installer routes and broadcast channels; record findings in section 33 of `M0-DISCOVERY.md`.
- [ ] Add tenant-scoped persisted payment attempts, signed/verified provider callbacks, amount/currency matching, idempotency and replay protection.
- [ ] Add tenant-bound table capabilities; validate table/branch/customer/catalog/coupon/address relationships and recalculate all order totals server-side.
- [ ] Implement tenant/app-bound Sanctum refresh rotation, revocation, expiry, reuse detection and rate limits.
- [ ] Bind device tokens and user sessions to tenant/app installation; validate logout/deactivation revocation boundaries.
- [ ] Disable production installer routes or gate them behind deployment-only authorization; convert finalization to protected POST and prohibit destructive fresh migration/seeding on existing databases.
- [ ] Add tenant-aware broadcast channel membership and payload authorization.
- [ ] Add negative tests for payment, table ordering, token refresh, installer re-entry and broadcast cross-tenant access.


### M0 file, cache and operations audit

- [x] Review filesystem/media, representative imports/exports, cache configuration, console commands and scheduler entry points; record findings in section 34 of `M0-DISCOVERY.md`.
- [ ] Define tenant-aware media ownership, public/private collection policy, tenant-prefixed storage keys and signed access for private media.
- [ ] Inspect and remove/rotate any real service-account credential committed under the public web root; verify repository history and deployment copies.
- [ ] Tenant-scope import matching, validation, writes, exports, reports and download authorization.
- [ ] Namespace tenant cache keys, locks, rate limits, idempotency and permission/settings caches.
- [ ] Guard/remove destructive order seeding command in production; add explicit environment and operator safety checks.
- [ ] Propagate tenant context through queued jobs, events, listeners, retries and worker lifecycle; fail closed without required context.
- [ ] Verify deployed storage/CDN/bucket, cache/session/queue, scheduler/cron, backup and secret-management settings.
- [ ] Add cross-tenant upload/import/export/cache/job tests and production command safety tests.


### M0 final configuration and repository hygiene sweep

- [x] Review auth/Sanctum/CORS/session/queue/database config, package manifests, test harness, Git ignore rules and deployment/CI tree; record findings in section 35 of `M0-DISCOVERY.md`.
- [ ] **URGENT — Revoke/rotate the tracked Google service-account private key; audit provider activity and deployed copies; remove it from public web root and coordinate Git-history cleanup.**
- [ ] Add repository secret scanning and prevent service-account/private key material from being committed.
- [ ] Establish tenant-aware Super Admin guard/provider and customer/staff authentication policy.
- [ ] Define token expiration, tenant/app binding, revocation and refresh rotation policy.
- [ ] Review CORS and HTTPS-only session cookie settings for platform subdomains, custom domains and branded app/API use cases.
- [ ] Capture resolved Spatie permission configuration and deployed permission schema before designing tenant role migration.
- [ ] Add real feature/unit tests for tenant isolation, customer identity per restaurant, branch regression, authorization, payments, jobs, cache, media, imports/exports and migration.
- [ ] Add MySQL/Redis/async queue/broadcast/storage integration test stages and CI workflows; assess dependency vulnerabilities with Composer and frontend package tooling.
- [ ] Record production runtime, CI/CD, deployment, DNS/TLS, object storage, backup/restore and provider configuration evidence as rollout gates.



### M0 mobile signing and generated-artifact exposure

- [x] Inspect recursive Git tree for signing files, native build outputs, CI workflows and deployment recipes; record confirmed exposure in section 36 of `M0-DISCOVERY.md`.
- [ ] **URGENT — Determine whether tracked customer/delivery/kiosk Android keystores and customer signing credentials are active; audit repository access/history and execute the supported recovery/rotation plan without breaking app update continuity.**
- [ ] Move release signing keys/passwords to protected signing infrastructure; remove local signing credentials and keystores from Git after establishing secure backups and release continuity.
- [ ] Add repository secret scanning for current content and history; block private keys, signing credentials and service-account files from future commits.
- [ ] Remove tracked generated Android CMake/NDK build trees and add correct Flutter/Gradle/CMake ignore rules; verify clean builds from fresh clones.
- [ ] Add protected CI workflows for Laravel/Vue and all three Flutter apps; isolate signing from pull-request jobs and require approval for production release.
- [ ] Document release artifact provenance, signing ownership, backup/recovery, app-store identity and tenant-specific build configuration.


### M0 consolidated readiness and owner approval

- [x] Consolidate confirmed product decisions, target architecture, isolation blockers, tenant #1 migration principles, test acceptance criteria and production evidence gates in `M0-READINESS.md`.
- [x] Owner reviewed and approved `M0-READINESS.md` on 2026-12-12; no architecture corrections requested.
- [ ] Record containment/recovery status for exposed Google service-account and mobile signing material.
- [x] Owner approved the M0 tenant ownership, authentication, and tenant #1 migration architecture on 2026-12-12.
- [x] M0 source-discovery phase closed by owner approval on 2026-12-12; production-only evidence remains mandatory before rollout.
- [x] Owner explicitly authorized M1 on 2026-12-12; implementation proceeds on `m1/shared-database-tenancy`.


### M1 initial implementation progress — 2026-12-12

- [ ] Additive control-plane migration for `tenants`, `tenant_domains`, and `tenant_app_installations` has been committed on `m1/shared-database-tenancy`; migration execution and MySQL/SQLite compatibility are not yet verified.
- [ ] Add `Tenant`, `TenantDomain`, and `TenantAppInstallation` models with UUID public identifiers, normalized domain hashing, hashed verification/installation credentials, relationships, and lifecycle helpers.
- [ ] Add focused unit tests for domain normalization and one-way credential hashing; tests have not yet been executed.
- [ ] Review generated schema and model behavior, run PHP syntax checks and unit tests in a provisioned checkout, then proceed to trusted tenant context.
- [ ] Do not add tenant_id to legacy business tables or backfill tenant #1 until the production schema and restored backup evidence are available.

**Current implementation branch:** `m1/shared-database-tenancy`. Initial schema/models/tests are committed but remain unverified; M1 is not complete.


### M1 trusted tenant context — implementation progress

- [x] Add scoped tenant context with explicit set/current/require/clear lifecycle.
- [x] Add verified-domain resolver and registered app-installation UUID selector; reject inactive, unknown and mismatched identities.
- [x] Register the resolver middleware alias without applying it globally to legacy routes.
- [ ] Define and implement route partitioning for platform, restaurant admin, customer auth/storefront, table capability and payment callback surfaces.
- [ ] Update mobile configuration/API clients to send each restaurant's registered installation public UUID; treat it only as tenant selection, never as authentication.
- [ ] Add middleware integration tests for verified domain, active app registration, revoked/unknown installation, suspended tenant, host/header mismatch and missing context.
- [ ] Bind authenticated customer/staff membership and Sanctum tokens to the resolved tenant before enabling protected tenant routes.
- [ ] Run PHP syntax checks and Laravel unit/feature tests in a provisioned checkout; no runtime tests have yet been run.


### M1 authentication boundary — implementation progress

- [x] Add nullable tenant ownership and lookup indexes to users and OTP records (existing data remains unassigned pending Tenant #1 backfill).
- [x] Scope password login, customer registration, guest conversion, social login, OTP operations and signup uniqueness validation to the resolved tenant.
- [x] Add tenant membership middleware for authenticated users and apply it to protected admin/storefront/profile API routes.
- [x] Require Sanctum authentication and tenant membership on the restaurant admin API group and all protected API subgroups.
- [x] Automatically assign newly created User records to the current tenant when a trusted tenant request context exists.
- [x] Validate refresh tokens against the resolved tenant and rotate the prior token.
- [x] Add unit tests for same-tenant access and cross-tenant/legacy-unassigned user rejection.
- [ ] Update customer, delivery and kiosk app API configuration to send registered installation public UUIDs; this is tenant selection, not authentication.
- [ ] Build Tenant #1 identity/domain/app registration and backfill plan against a restored production-like database before rollout.
- [ ] Add end-to-end tests for login/signup/guest/social/OTP/token refresh, tenant A vs tenant B, and all admin/storefront routes.
- [ ] Apply tenant scoping to every tenant-owned resource, route binding, relationship, query, job, media object, export and payment flow; user membership alone is not full data isolation.
- [ ] Execute PHP syntax checks, migrations and test suites in a provisioned checkout. No runtime verification has been completed.


### M1 customer address isolation — implementation progress

- [x] Add nullable tenant ownership to customer addresses with FK and tenant/user index.
- [x] Derive address tenant and customer ownership from trusted request context and authenticated user.
- [x] Scope address list and label uniqueness to tenant/customer.
- [x] Enforce tenant + owner checks for address show, update and delete.
- [ ] Add feature tests for cross-tenant and cross-customer address ID substitution.
- [ ] Tenant-scope orders, order items, order address snapshots, branches, catalog, coupons, transactions, payment attempts, reports, notifications and queued work.
- [ ] Backfill existing addresses only after restored Tenant #1 data reconciliation.
- [ ] Execute migrations and tests in a provisioned checkout.


### M1 order ownership — implementation progress

- [x] Add nullable tenant ownership and tenant/user, tenant/branch, tenant/order indexes to orders and order_items without changing branch_id semantics.
- [x] Add tenant ownership fields to Order, FrontendOrder and OrderItem models.
- [x] Derive customer/POS/table order and bulk-created order-item ownership from trusted TenantContext.
- [x] Scope customer checkout address snapshots to the active tenant and authenticated customer.
- [x] Guard order status/payment changes, table-token updates, delivery assignment/completion and deletion against cross-tenant route-bound orders.
- [x] Resolve trusted tenant context for browser payment initiation, provider return/fail/cancel routes and receipt pages; reject cross-tenant order IDs.
- [x] Bind PaymentService transaction lookup and cashback customer-balance update to the active tenant's order/customer.
- [x] Add tenant ownership columns/indexes for branches, catalog items and taxes; assign new records from trusted tenant context.
- [x] Scope checkout item/tax resolution and branch reference validation to the active tenant for customer, POS and table orders.
- [ ] Backfill existing branch/item/tax rows to Tenant #1 only after verified ownership reconciliation; until then legacy NULL rows are intentionally rejected by checkout.
- [x] Bind customer order listing, checkout ownership, address snapshot lookup and customer order show/cancel checks to trusted tenant/customer identity.
- [x] Require trusted tenant context for restaurant order listings, delivery-person order listings and route-bound order detail helpers; reject mismatched-tenant orders.
- [ ] Add cross-tenant order/order-item/address ID substitution tests and branch_id=0 regression coverage.
- [ ] Tenant-scope restaurant admin, POS, table, delivery, KDS and kiosk order workflows and related child records.
- [ ] Validate catalog, branch, variation, extra, coupon and payment relationships within the same tenant; recalculate totals server-side.
- [ ] Propagate tenant context to order events, queued notifications and payment callbacks.
- [ ] Backfill legacy orders/order_items only after restored Tenant #1 data reconciliation.
- [ ] Execute migration and tests in a provisioned checkout; not yet verified.


## M1 implementation notes — catalog and branch isolation

- ✅ Added tenant ownership column and trusted creation assignment for item categories.
- ✅ Scoped item/category/tax/branch service lists and item reporting/featured/popular reads to the active tenant.
- ✅ Added tenant ownership checks to catalog and branch detail/mutation operations.
- ✅ Validated item category and optional tax references within the active tenant; scoped item/category name uniqueness by tenant.
- ✅ Constrained item variation updates/deletes to the owning item.
- ⚠️ Existing catalog/branch records still require the verified Tenant #1 backfill before tenant-aware operations can be enabled in production.
- ⚠️ PHP/Laravel tests and migration execution have not yet been run in this environment.


## M1 implementation notes — item modifiers and attributes

- ✅ Added tenant ownership and trusted creation assignment for item attributes.
- ✅ Scoped item attribute list/detail/mutations/translations and name uniqueness by tenant.
- ✅ Validated item variation parent and attribute ownership.
- ✅ Validated item extra/add-on parent-child ownership and add-on target ownership.
- ⚠️ Existing item attributes require verified Tenant #1 backfill before tenant-aware modifier operations can be enabled in production.
- ⚠️ No PHP test suite or database migration has been run yet.


## M1 implementation notes — offers and coupons

- ✅ Added tenant ownership to offers, coupons, and order coupon usage records.
- ✅ Scoped offer/coupon reads, public listings, coupon checks, usage counts, and management mutations to the active tenant.
- ✅ Scoped coupon code/name and offer name uniqueness per tenant.
- ✅ Validated offer-item assignments and checkout coupon ownership.
- ⚠️ Existing offer/coupon/order-coupon records require verified Tenant #1 backfill.
- ⚠️ PHP tests and database migrations remain unexecuted.


### M1 restaurant settings isolation — implementation progress

- [x] Verify the installed settings package's polymorphic owner behavior and use Tenant as the settings owner.
- [x] Add TenantSettings requiring trusted TenantContext; no global-settings fallback.
- [x] Scope company, site, theme, notification and combined storefront settings reads/writes to the active tenant.
- [x] Scope theme and notification uploaded-setting media lookups by tenant morph owner.
- [x] Stop company/site settings updates from writing restaurant-specific values into shared process-wide .env configuration.
- [ ] Reconcile/copy existing global settings into Tenant #1 after backup and restored-database verification.
- [ ] Scope mail and SMS credentials and runtime transport selection per tenant.
- [x] Add tenant-owned encrypted payment gateway options and tenant-specific admin configuration/status while keeping provider definitions platform-owned.\n- [ ] Switch all payment runtime adapters/status checks to tenant-owned credentials and activation; migrate legacy values safely.
- [ ] Audit every settings consumer, notification worker, media URL and cache key for tenant context.
- [ ] Add cross-tenant settings and media tests; run PHP syntax checks, migrations and Laravel tests in a provisioned checkout.


### M1 payment gateway isolation — implementation progress

- [x] Add tenant-owned encrypted payment gateway option storage with unique tenant/provider/option keys.
- [x] Keep provider catalogue definitions platform-owned and move restaurant gateway configuration writes away from shared provider rows.
- [x] Return tenant-specific gateway options and activation status from the restaurant management service.
- [ ] Update every payment adapter and status check to load only the active tenant's encrypted credentials and activation state.
- [ ] Remove runtime reads of legacy shared gateway option values; migrate/reconcile existing credentials into Tenant #1 only after secure backup and restore rehearsal.
- [ ] Add tenant-aware payment attempt, callback signature/amount/currency validation, idempotency and replay protection.
- [ ] Apply the same tenant-owned configuration pattern to SMS gateways and tenant-aware delivery workers.
- [ ] Add cross-tenant provider credential/status tests and execute migrations, PHP syntax checks, Laravel tests and provider sandbox tests.


### M1 payment runtime resolver — implementation progress

- [x] Add a common active-tenant gateway option/status resolver.
- [x] Convert Stripe, PayPal, Razorpay, Flutterwave and Paystack constructors/status checks to tenant-owned configuration.
- [ ] Convert all remaining payment provider adapters; audit callbacks, currency and process-global SDK configuration.
- [ ] Add tests proving tenant A cannot load tenant B's credentials or activation state.
- [ ] Reconcile existing platform-shared credentials into Tenant #1 only after secure backup and restore rehearsal.
- [ ] Run PHP syntax checks, Laravel tests, migrations and provider sandbox tests in a provisioned checkout.


### Payment runtime isolation progress (continued)

- [x] Convert bKash, Cashfree, Easypaisa, Iyzico, Mercado Pago, Midtrans, Mollie, MyFatoorah, Paytm, Pesapal, PhonePe, SenangPay, Skrill, SSLCommerz, Telr and 2Checkout to tenant-owned options/status.
- [x] Make Credit payment activation tenant-specific.
- [ ] Manually audit anomalous Payfast.php (contains a Paystack-named class/configuration).
- [ ] Audit every provider for missing-option failures, tenant currency/settings and process-global SDK configuration.
- [ ] Add isolation and provider callback verification tests; run PHP syntax checks and payment sandbox tests.


### Easypaisa focused hardening

- [x] Require tenant-owned activation and complete credentials before Easypaisa reports enabled.
- [x] Fail closed on payment initiation when Easypaisa is disabled or tenant credentials are incomplete.
- [x] Remove the hard-coded FoodKing callback host from SDK configuration.
- [ ] Verify official production endpoint and SDK mode behavior with Easypaisa documentation/provider.
- [ ] Verify callback signature/authenticity and exact paid amount/currency before recording payment.
- [ ] Add tenant-isolation tests and run PHP syntax plus sandbox payment tests.

### M1 report and notification isolation follow-up

- [x] Scope delivery-person delivered/returned aggregate counts by active tenant.
- [x] Scope sales report overview and its totals by active tenant.
- [x] Stop tenant notification settings updates from rewriting the shared public Firebase service-worker asset.
- [x] Design tenant-aware Firebase web configuration delivery and update the service worker to fetch config from the verified tenant origin.
- [ ] Continue the M1 background-job, export/report, media/storage, and complete endpoint ownership audit.
- [ ] Run the backend test suite, migrations on a disposable MySQL database, and tenant A/B integration tests before M1 can be marked complete.

### M1 promotional push notification follow-up

- [x] Add tenant ownership to push notification history.
- [x] Restrict push notification list/detail/delete operations to the active tenant.
- [x] Restrict broadcast and targeted push recipients to users belonging to the active tenant.
- [ ] Backfill legacy push notification history to Tenant #1 after reconciliation.
- [ ] Tenant-scope order notification listeners/builders and notification-alert templates.
- [x] Implement tenant-aware Firebase runtime config delivery and load service-account credentials from tenant-owned media paths.

### M1 order notification isolation follow-up

- [x] Add tenant ownership and uniqueness to notification alert templates.
- [x] Scope notification alert settings reads and updates by tenant.
- [x] Scope customer order mail, push and SMS builders to tenant-owned orders, customers and templates.
- [x] Scope new-order admin/branch-manager mail, push and SMS recipients to the order tenant while preserving branch targeting.
- [x] Scope delivery-person assignment notifications to the order tenant and tenant-owned delivery person/template.
- [ ] Reconcile/copy legacy notification alert templates to Tenant #1 and provision defaults for newly created tenants.
- [ ] Verify tenant context propagation through all queue/listener execution paths.
- [ ] Run notification integration tests against two tenants and confirm no cross-tenant recipient or template leakage.

### M1 customer, transaction and report follow-up

- [x] Scope customer administration list/export by tenant.
- [x] Enforce tenant and customer-role ownership for customer detail and mutation actions.
- [x] Scope transaction history/export through tenant-owned parent orders.
- [x] Scope item report delivered-order aggregates and existence checks by tenant.
- [ ] Audit all remaining report, export, dashboard aggregate and relationship queries for tenant ownership.
- [ ] Add regression tests for customer, transaction and item-report cross-tenant access.

### M1 dashboard, staff and messaging follow-up

- [x] Scope dashboard metrics, customer rankings and menu-item counts by tenant.
- [x] Scope user, employee, administrator, delivery-person, waiter and chef directories by tenant.
- [x] Enforce tenant and expected-role ownership for route-bound staff detail/mutation operations.
- [x] Add tenant ownership to messages and message histories.
- [x] Scope message list/detail/delete/read-state and history deletion by tenant.
- [x] Validate tenant ownership of message participants and branch references.
- [ ] Backfill legacy message/history rows to Tenant #1 after reconciliation.
- [ ] Audit remaining role, staff, chat and dashboard query paths and add two-tenant regression tests.

### M1 SMS, Firebase and mail follow-up

- [x] Store SMS provider values and activation per tenant using encrypted tenant gateway options.
- [x] Update SMS provider adapters to load tenant credentials and fail closed when required options are missing.
- [x] Resolve default SMS provider from tenant-owned site settings.
- [x] Resolve Firebase project configuration and service-account media through tenant-owned settings.
- [x] Stop mail settings updates from writing shared .env credentials.
- [x] Store tenant SMTP credentials in encrypted tenant gateway options and build isolated per-tenant SMTP mailers without mutating global mail configuration.
- [x] Route order-status, new-order administrator/branch-manager, and delivery-person assignment mail builders through tenant SMTP.
- [x] Convert custom email-verification and password-reset event listeners to tenant SMTP with trusted tenant context.
- [ ] Audit Laravel framework notifications and any remaining direct Mail facade senders.
- [x] Reconcile legacy payment, SMS, social-login and SMTP settings into encrypted Tenant #1 gateway options in the backfill command.
- [ ] Reconcile Firebase service-account media and verify tenant-aware Firebase web configuration.
- [ ] Test SMS, Firebase and mail delivery across two tenants and long-lived workers.

- [x] Ensure tenant SMS settings and adapters never fall back to legacy shared GatewayOption credential values.

### M1 follow-up — analytics and payment-page isolation

- [x] Add tenant ownership to analytics integrations and sections, including Tenant #1 backfill allowlist entries.
- [x] Make customer payment gateway availability tenant-specific and remove shared gateway-option credential exposure from the payment page.
- [x] Make payment-page company settings, currency and theme-setting lookups tenant-owned.
- [x] Confirm email-verification listener already restores tenant context and sends through TenantMailService.
- [ ] Verify these changes with PHP lint, disposable-MySQL migrations, route tests and two-tenant integration tests.

### M1 mobile API tenant selector follow-up

- [x] Add build-time `TENANT_INSTALLATION_ID` support to customer, delivery and kiosk API clients.
- [x] Send `X-Tenant-Installation` on JSON and multipart API requests, with no hard-coded tenant UUID.
- [ ] Register and verify each tenant/app installation record, then build and test each branded app with its matching installation UUID.
- [ ] Run `flutter analyze`, release builds and cross-tenant token rejection tests for all three apps.

### M1 verification gate — 2026-12-12

- [x] Add a GitHub Actions workflow for PHP syntax checks, disposable SQLite migrations, Laravel tests, and Flutter static analysis across all three apps.
- [ ] Confirm the workflow actually runs and resolve every failure; the repository currently reports no workflow runs for this branch.
- [ ] Run disposable MySQL migrations and two-tenant integration tests; SQLite CI is not a substitute for MySQL compatibility.
- [ ] Complete provider-specific payment callback verification (authenticity, transaction/order binding, amount, currency, idempotency/replay protection) before enabling live gateways. Easypaisa and SSLCOMMERZ callbacks are specifically not yet verified.
- [ ] Finish full table/model/query/media/cache/queue/export ownership audit and verify storage/media access under two tenants.
- [ ] Rehearse Tenant #1 backup/restore and row-count/media reconciliation; do not execute production backfill until evidence and rollback are approved.
- [ ] Register tenant app installations and build each restaurant's customer/delivery/kiosk apps with its own `TENANT_INSTALLATION_ID`.

### CI test corrections — 2026-12-12

- Corrected the tenant-scope unit test to assert Spatie's configured `team_id` column for roles.
- Made the tenant middleware test use a concrete HTTP response rather than relying on an unbootstrapped response facade.
- Updated the smoke test to exercise the installer route in the uninstalled CI environment.
- Flutter analysis now reports existing info/warning backlog without treating those informational diagnostics as build-breaking; analyzer errors remain fatal.
- A rerun of an earlier GitHub Actions run checks its original commit only. A fresh workflow run on the latest branch commit is required to validate these fixes.
