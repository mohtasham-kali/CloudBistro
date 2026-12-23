# M5 — Restaurant dashboard boundary and settings cleanup

## Working branch and scope

- Working branch: `m5/dashboard-settings-boundary`, based on the existing M6 white-labeling branch so the already-completed M6 work is preserved.
- M5 implementation and verification are complete. This document records the ownership audit, server-side boundaries, regression coverage, and CI evidence.
- M5 was verified in [PR #1](https://github.com/ShaheenDevs/Cloud-Bistro/pull/1), merged into `m6/tenant-white-labeling-brand-assets` as commit `b417d18e4eca36400514f28b9572dcb617db1965`.

## Initial source audit

The application stores restaurant settings in tenant-owned polymorphic settings rows. `TenantSettings::group()` requires the active tenant and `SettingService::list()` returns only tenant-owned company, site, theme, OTP, social-media, order-setup, notification and cookies groups. M6 also moved tenant brand identity into tenant-owned theme settings and keeps the Cloud Bistro platform logo separate.

The platform control plane already has a distinct web route group protected by `platform.host` and `platform.admin`. Its current platform settings allowlist is defined in `PlatformControlPlaneController::SETTINGS` and includes platform name, support email, default timezone, maintenance mode, tenant provisioning, default app release channel, billing currency and manual billing enablement. Platform package/domain management is already under the Super Admin route group.

### Settings ownership classification

| Area / setting | Classification | Current evidence and required boundary |
|---|---|---|
| Company name/contact details | Tenant-operational | `SettingService` reads the tenant-owned `company` group. |
| Storefront/site defaults, tenant default language/currency, locale behavior | Tenant-operational | `site` group is read through `TenantSettings`; currency/language catalogue entries are shared reference data. |
| Logo, favicon, app logo, display name, tagline, theme colors | Tenant-branding | M6 stores these on tenant-owned `theme` settings and uses private/no-store tenant config responses. |
| Opening hours, order setup, delivery/order behavior, taxes | Tenant-operational | Order setup and tax APIs are restaurant-facing and must remain available under tenant authorization. |
| Notification preferences/templates, OTP, social media, cookies | Tenant-operational | Settings use `TenantSettings` or tenant-owned models; writes stay within the active tenant boundary. |
| Payment gateway credentials and social-login provider credentials | Tenant-operational, encrypted and tenant-owned | M1 notes state gateway/social-login options are encrypted tenant options. Never move restaurant merchant credentials into a shared platform row. |
| SMTP/mail and SMS credentials | Tenant-operational, encrypted and tenant-owned | Tenant mail and SMS adapters load credentials from encrypted tenant gateway options and do not fall back to shared global credentials. |
| Currency catalogue and language catalogue mutations/editor | Platform-wide reference data | Catalogue reads needed for tenant default selection remain available; create/update/delete and language-editor file listing/text reads require an active Super Admin with no tenant context. |
| Global license/API-key configuration | Platform-wide security configuration | **Initial audit gap, now remediated:** the tenant `/api/admin/setting/license` route was removed; global license read/write now lives at `/platform/license` behind the Super Admin control plane, with request- and service-level active Super Admin checks. |
| Platform name, support email, platform timezone, maintenance mode, new-tenant provisioning, app release defaults, billing currency, manual billing toggle | Platform-wide | Already exposed only under the Super Admin platform settings web route protected by `platform.admin`. |
| Plans, subscriptions, global domains, tenant provisioning, platform audit/security | Platform-wide | Already located in Super Admin routes/controllers; retain this separation. |
| Tenant plan and feature availability | Tenant-visible read-only status | M3 provides the tenant subscription endpoint and feature-aware menu/API enforcement. Keep plan status visible to restaurant owners/admins without exposing platform controls. |

## Confirmed server-side controls already present

- Restaurant API routes are wrapped by tenant resolution, Sanctum authentication and tenant-membership middleware.
- Currency and language catalogue create/update/delete operations require both an empty tenant context and an active `super_admin` session; tenant-context attempts return 403 from the API controllers. Language-editor file listing and file-text reads/writes also require the same platform authorization. Read-only catalogue endpoints needed for tenant currency/language selection remain available.
- Platform web routes are grouped under `platform.host`; privileged pages are further protected by `platform.admin`.
- M3 feature entitlements are enforced by API middleware, not only hidden navigation.
- M6 branding uses tenant-owned theme settings and private/no-store responses.

## M5 implementation completed

1. [x] Remove the global license/API-key read and write endpoints from the restaurant API surface and expose management through the Super Admin control plane. The platform operator is the only principal with a route to read or change global license/security values.
2. [x] Audit the primary settings services and ownership paths for SMTP, SMS, payment gateway, social login, language/currency, notification, OTP, site, company, theme, cookies, order setup, and taxes. Tenant mail and gateway options are keyed by tenant and encrypted; tenant settings use `TenantSettings` and require a trusted tenant context. Currency/language catalogue writes remain blocked in tenant context; the authorization and route regression suite passes.
3. [x] Remove platform-only currency, language, and license pages/components from the restaurant Vue router and filter their menu entries. Language-editor file listing/text reads now have the same Super Admin service guard as writes.
4. [x] Preserve operational controls: delivery/order setup, taxes, tenant default currency/language selection, tenant notifications, and tenant-owned mail/SMS/payment/social-login integrations. Existing hours/branch scheduling controls remain tenant-side.
5. [x] Keep tenant plan/feature visibility in the restaurant dashboard; the subscription page now explains that disabled features require a plan upgrade and that no feature access is granted until a pending subscription is approved.
6. [x] Execute authorization regression tests proving platform license access is Super Admin-only, the tenant license API is absent, tenant catalogue writes are denied, and language-editor file reads are platform-only. Existing tenant isolation regressions also pass.
7. [x] Update `TASKS.md` after implementation and successful verification.

## Implementation progress

- Removed `GET` and `PUT/PATCH /api/admin/setting/license` from the tenant API route group.
- Added Super Admin-only `GET/PUT /platform/license` routes inside the existing `platform.host` + `platform.admin` middleware group.
- Added a platform license controller and a password-style license-key form; the key is not echoed back into the page.
- Added defense-in-depth authorization in `LicenseRequest` and `LicenseService`; only an active Super Admin can validate, read or update the global license. This also prevents the request validator's environment-file side effect from running for non-platform users.
- Added a License link to the platform navigation and filtered the `license` setting menu entry from restaurant settings navigation.
- Existing tenant currency/language catalogue write guards and platform settings controls were strengthened. Duplicate authorization catches in the currency/language controllers were removed.

## Verification status

- GitHub source reads confirmed the tenant license API route is absent and the platform license routes are present.
- Source-level re-review found and fixed missing Super Admin guards on language-editor file listing/text reads, restored the accidentally overwritten currency controller, normalized PHP namespaces, added direct-route regression coverage, and removed duplicate authorization catches. Full CI passed on PR #1, run [49054724197](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49054724197): PHP syntax checks; SQLite and MySQL migrations; Laravel test suite on both databases (88 tests, 1,362 assertions per database); production Vite build; and Flutter static analysis for customer, delivery, and kiosk apps.
- CI was triggered at the owner's request to verify and finish M5. All five workflow jobs passed.
- M5 acceptance criteria are met. DNS/TLS, production secrets, live payment-provider checks, and deployment remain operational rollout gates outside this dashboard-boundary milestone.
