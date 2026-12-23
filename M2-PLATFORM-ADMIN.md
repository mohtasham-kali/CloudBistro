# M2 — Super Admin platform control plane

## Status

M2.1–M2.7 implementation is committed on `m2/super-admin-control-plane`. CI and GitHub Actions are intentionally deferred until the milestone is complete, per project-owner instruction. Tests have been added but have not been executed.

## Platform entry points

- Super Admin sign-in: `/platform/login`
- Platform overview: `/platform`
- Restaurant management: `/platform/restaurants`
- Platform-wide settings: `/platform/settings`
- Privileged audit log: `/platform/audit`
- Restaurant owners/admins: `/platform/restaurants/{tenantId}/administrators`

Platform identities live in `platform_admins`, authenticate through the separate `platform_admin` session guard, and must have the active `super_admin` role. Restaurant users cannot authenticate through this guard. All platform control-plane routes (overview, settings, audit, tenant lifecycle and administrator management) are inside the `platform.admin` middleware group. Public invitation and recovery URLs are capability-token flows, not management endpoints. There are no Super Admin endpoints in `routes/api.php`.

## First Super Admin provisioning

There is no public Super Admin registration route. On the deployed Laravel app:

```bash
php artisan migrate --force
php artisan platform-admin:create --name="Cloud Bistro Operator" --email="operator@example.com"
```

The command prompts for a password and confirmation (minimum 12 characters). Never put passwords in command-line arguments or source control.

## Platform-wide settings

`platform_settings` stores Super Admin-only controls separately from restaurant settings:
- Platform name and support email
- Default timezone
- Platform maintenance-mode setting
- New restaurant provisioning switch (enforced by the restaurant creation endpoint)
- Default app release channel
- Platform billing currency and manual-billing workflow switch

Every settings change is recorded in `platform_audit_logs`.

## Tenant overview and metadata

The overview reports restaurant status, assigned plan label, subscription-state metadata/end date, domain verification state, app registrations, release channel/minimum app version and recent audit activity.

The plan/subscription fields on the tenant are **administrative overview metadata only**. The full package catalogue, subscription lifecycle, manual payment proof and approval workflow belong to M3; this milestone does not pretend those billing workflows are already implemented.

Domain and app installation records are included in the overview. Domain/app model changes performed during an authenticated Super Admin session are automatically audited.

## Audit trail

`platform_audit_logs` records actor, tenant, action, subject, metadata, IP address and user agent. M2 records:
- Tenant creation, edit, activation, suspension and archive
- Tenant plan/subscription metadata changes (before and after)
- Owner/admin invitation, resend, cancellation, access changes and recovery requests
- Platform settings and billing settings changes
- Domain and app installation updates/deletions made by a platform operator

The audit log is viewable only by Super Admins and supports tenant/action filtering. No platform UI exposes update/delete operations for audit records.

## Owner/admin lifecycle

Platform operators send tenant-specific owner/admin invitations. Invitation tokens are stored hashed, expire after 48 hours and are single-use. Recipients set a password (minimum 12 characters). Recovery tokens are hashed, expire after 30 minutes, reset the password and revoke existing Sanctum tokens.

## Operational requirements and verification

- Configure Laravel's outbound mail transport before sending invitations or recovery links.
- Configure the application cache store for one-time recovery token storage.
- Run migrations before opening platform screens.
- Feature coverage: `web/tests/Feature/Tenancy/PlatformTenantManagementTest.php`.
- CI / GitHub Actions are intentionally not run until M2 is complete.


## Support access and restaurant credential management (December 2026 enhancement)

- The restaurant administrator screen now provides **Login as Restaurant** for an active Owner/Admin. It issues a tenant-bound Sanctum support token with a 60-minute expiry, keeps the Super Admin's platform session intact, and displays a persistent support-mode banner with an explicit exit action.
- Starting and ending support mode are written to the platform audit log. Exiting revokes the temporary Sanctum token and clears the selected tenant/support session state.
- Super Admins can set/reset passwords for any restaurant user without the previous password (minimum 12 characters, confirmation required), set/reset a tenant-unique six-digit PIN, and enable/disable restaurant users while protecting the last active Owner. Credential resets revoke the account's existing Sanctum tokens. The PIN is never displayed or recoverable; only its password hash and tenant-scoped keyed lookup digest are stored. Support impersonation is restricted to an active Owner/Admin account.
- Restaurant PIN authentication uses the same tenant-aware `/auth/login` API contract as email/password, with six-digit validation and IP-based throttling/temporary lockout. The sign-in screen exposes Email & Password and PIN tabs only on the central restaurant portal; customer storefront login remains email/password.
- New migration: `2026_12_14_000000_add_restaurant_login_pins.php`. Apply only through the normal reviewed migration/deployment process after backup and staging rehearsal.
- **Verification still required:** PHP lint, migration rollback/forward on SQLite and MySQL, PIN lockout and tenant isolation tests, support-token expiry/revocation, support-mode refresh/exit browser test, and cross-tenant negative tests. These enhancements are not marked verified until those checks pass.
- **Verification:** PHP syntax, SQLite migration execution, and targeted credential/route regression tests passed in PR #5. Remaining manual/security acceptance: PIN brute-force and cross-tenant tests, support-token expiry/revocation, and support-mode refresh/exit browser tests. These enhancements are not marked verified until those checks pass.
