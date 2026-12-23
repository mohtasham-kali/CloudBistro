# Cloud Bistro — M0 Readiness Review

**Status:** M0 discovery substantially complete; implementation approval pending  
**Scope:** Repository-verifiable architecture, isolation, migration, security and delivery readiness  
**Important:** This document is a review and decision record. It does not authorize implementation or production changes.

## 1. Executive decision

The repository audit has established a coherent target architecture and identified the principal code paths that must change to make the existing restaurant application a SaaS platform. The work is sufficiently understood to prepare an implementation plan, but M0 should not be marked closed until the owner reviews and approves this design and the urgent repository credential exposure is contained.

No application code, database schema, migration, runtime configuration, production record or credential has been changed by this audit. Documentation-only commits have been made.

### Readiness by area

| Area | Assessment | Reason |
|---|---|---|
| Product and tenant model | Defined | Shared database; restaurant is tenant; branch remains operational |
| Customer identity | Defined | Customer account is restaurant-specific |
| Existing UI/UX | Defined | Preserve current dashboard/mobile patterns; tenant branding only |
| Tenant ownership inventory | Substantially mapped | Models, services, APIs, settings, media, jobs and reports reviewed |
| Authentication and authorization | Not implementation-ready | Admin API lacks universal auth boundary; tenant identity not bound consistently |
| Data migration | Plan outlined; evidence pending | Production schema, duplicate/orphan analysis and restore rehearsal unavailable |
| Payment and public APIs | Not implementation-ready | Payment attempt, table capability and tenant checks required |
| Mobile tenant identity | Not implementation-ready | No verified tenant/app-installation identity contract |
| Security hygiene | Urgent remediation required | Tracked service-account private key and Android signing material |
| Tests and CI | Not ready | Only example Laravel tests; no CI workflow found |
| Production operations | Evidence pending | Live storage, cache, queue, DNS, TLS, backups and signing access unavailable |

## 2. Approved product decisions

The following decisions have been confirmed by the project owner and are treated as design constraints:

1. Use a shared database with logical tenant isolation.
2. Sell/enable features through tenant packages or entitlements.
3. Use manual billing: tenant submits transaction proof; Super Admin approves or rejects.
4. Support platform subdomains and tenant custom domains.
5. Produce separately branded mobile app builds for each restaurant and applicable app type.
6. Convert the existing installation and its data into tenant #1.
7. Rename the product/project identity to Cloud Bistro across projects.
8. Reuse the existing root `logo.png` and `app_logo.png` assets.
9. Preserve the current branch system and workflows. A branch is never a tenant.
10. Customer accounts are restaurant-specific. Registering in Restaurant A does not create an account in Restaurant B. The same email/phone may exist as separate customer identities in multiple tenants.
11. Staff and restaurant roles are tenant-scoped. Platform Super Admin identity and permissions are separate.
12. Preserve existing restaurant dashboard UI/UX and mobile interaction patterns. Do not redesign screens as part of SaaS conversion.

## 3. Target architecture

### Platform control plane

Platform-owned records and capabilities:

- Super Admin identities, roles and permissions.
- Tenant registry and tenant lifecycle/status.
- Tenant domains and domain verification.
- Tenant app installations and app identity registrations.
- Feature packages, entitlements and subscription/billing records.
- Manual payment proof, review decision and billing audit history.
- Platform-level operational audit and support access controls.

These records must not be mixed with restaurant staff roles or tenant-owned settings.

### Restaurant data plane

Each restaurant tenant owns its operational data:

- Restaurant staff, restaurant administrators, chefs, delivery staff and customer accounts.
- Roles, permissions and branch assignments.
- Branches and service zones.
- Menu items, categories, taxes, variations, extras, addons and promotions.
- Orders, order items, transactions and customer addresses.
- Restaurant settings, theme/branding and tenant-owned provider configuration.
- Restaurant notifications, campaigns, device registrations, reports and media.

Every tenant-owned query and mutation must be constrained by trusted tenant context. Relationships must be validated across the entire chain: for example tenant → branch → order → order item, and tenant → item → variation/addon.

### Tenant resolution and request identity

Resolve tenant identity from a trusted, registered source before tenant-owned model binding or business logic:

- Web dashboard: verified host/domain mapping.
- Storefront: verified host/domain or registered storefront installation.
- Mobile app: registered app installation/build identity, not an arbitrary client-supplied tenant ID.
- Kiosk/table ordering: tenant plus registered device/table capability.
- Background jobs: explicit tenant identity carried in job payload/context and revalidated at execution.

A shared API key, branch ID, numeric record ID, email address or untrusted tenant header is not a tenant identity or authorization boundary.

### Branch compatibility

Tenant resolution must happen before existing branch filtering. Preserve branch selection, default branch and branch-zero semantics, while ensuring branch records are first constrained to the active tenant. Audit the existing ungrouped `orWhere` in BranchScope so branch-zero behavior cannot weaken other predicates. Do not repurpose `branch_id` as `tenant_id`.

## 4. Customer, staff and platform identity rules

- A customer identity belongs to exactly one restaurant tenant.
- The same normalized email or phone can be reused in another tenant as a distinct account.
- Signup, login, guest conversion, OTP, password reset, social login, device tokens and Sanctum tokens must all be tenant-bound.
- Customer addresses, history, saved details and orders must not cross tenant boundaries.
- Staff accounts and role assignments belong to a restaurant tenant.
- A staff member's branch assignments must reference branches belonging to the same tenant.
- Super Admin authentication must use a separate platform identity/guard and must not rely on legacy restaurant user ID 1.
- Preserve the existing tenant #1 administrator as a restaurant administrator unless a separately approved migration explicitly says otherwise.

## 5. High-priority implementation blockers

These are not optional enhancements; they are security or data-integrity prerequisites.

### P0 — Contain exposed credentials

- Revoke/rotate the tracked Google service-account private key with the provider.
- Audit provider activity and all deployed copies.
- Determine whether the tracked customer, delivery and kiosk Android keystores are active signing/upload keys; assess repository access and history.
- Recover/rotate signing credentials only through the appropriate store-supported process, preserving app update continuity.
- Remove secret material from public web paths and Git after secure replacement/backup; history cleanup does not replace revocation.
- Add secret scanning and protected signing infrastructure.

### P0 — Establish trusted identity and authorization

- Add tenant resolution before route-model binding and tenant-owned service execution.
- Add universal authenticated staff boundary to restaurant admin APIs.
- Separate public storefront, customer, table/kiosk, restaurant admin and platform Super Admin routes.
- Enforce tenant membership and per-action permissions for read, show, list, write, export and delete operations.
- Bind tokens, sessions and app installations to tenant and application identity.
- Remove reliance on the shared embedded API key as user or tenant authorization.

### P0 — Close known cross-tenant object access paths

Prioritize address update/delete, AI history update, push campaign recipient fan-out, provider option updates, staff/role CRUD, catalog relationships, coupons/offers, order checkout, payment callbacks, table ordering, reports/exports, media and broadcasts. Every route-bound or client-supplied ID must be resolved inside the active tenant and checked against the authenticated actor's ownership/permission.

### P0 — Protect payment and checkout integrity

- Persist a payment attempt with tenant, order, gateway, amount, currency, provider reference, state and idempotency identity.
- Verify provider signatures/state; enforce amount/currency match, replay protection and idempotency.
- Never treat a redirect or existence of any transaction as proof of settlement.
- Recalculate item prices, taxes, discounts and totals server-side.
- Validate customer, branch, catalog, variation, extra, coupon and address relationships against the same tenant.
- Table/kiosk order status access requires an opaque capability tied to a registered tenant/table/order context.

### P0 — Preserve tenant #1 data

- Take verified database and media backups and rehearse restoration.
- Capture production DB engine/version, schema, migration history, SQL mode, collation and table engines.
- Inventory duplicates, orphans, polymorphic owners, branch relationships, token records, transactions and media references.
- Add tenant tables and nullable tenant ownership columns before backfill.
- Backfill tenant #1 only through verified ownership mapping; never infer tenant solely from branch_id.
- Quarantine ambiguous/orphan records rather than silently assigning them.
- Compare row counts, checksums and relationships; test branch workflows and tenant isolation before constraints/cutover.
- Preserve existing primary IDs, URLs, media and mobile app identifiers unless a separately approved compatibility plan changes them.

## 6. Tenant ownership and migration principles

### Platform-owned tables

Expected platform concepts include tenants, tenant domains, app installations, feature packages, entitlements, subscriptions/manual billing records, platform users/roles and platform audit records.

### Tenant-owned records

Add explicit tenant ownership to tenant-owned roots and sensitive records. Use tenant-aware uniqueness for identities and business keys only after duplicate/normalization/soft-delete analysis. Add composite relationship enforcement where practical so child and parent cannot belong to different tenants.

### Polymorphic records

Settings, media, notifications and provider options use polymorphic ownership or shared tables. Do not blindly rewrite morph types or IDs. Define ownership resolution and tenant metadata/validation for each model type, and classify public branding assets separately from private customer/staff/provider documents.

### Migration order

1. Backup and restore rehearsal.
2. Production schema and data profiling.
3. Create platform control-plane tables.
4. Add nullable tenant ownership columns and indexes.
5. Create tenant #1 and a verified backfill ledger.
6. Backfill roots and dependent records using explicit mappings.
7. Quarantine unresolved rows and reconcile counts/references.
8. Add tenant-aware application reads/writes and negative isolation tests.
9. Validate branch regression and payment/customer workflows.
10. Add non-null, unique and foreign-key constraints only after data validation.
11. Cut over with feature flags/rollback plan and post-deployment reconciliation.

Exact DDL, index strategy, lock duration, downtime and rollback must be finalized against a restored production-like MySQL database.

## 7. UI/UX and white-label boundaries

- Retain current dashboard layout, sidebar/navbar, forms, tables, buttons, modals, alerts, colors, typography, spacing, responsive behavior and theme patterns.
- Do not replace or redesign restaurant workflows merely to introduce SaaS.
- Add tenant branding through existing settings/theme mechanisms where possible.
- Platform Super Admin may have a separate interface because it is a new platform control plane; it must not alter restaurant dashboard behavior.
- Mobile apps keep existing screen flows; tenant-specific names, logos, colors, API endpoint and app identity are build-time/configuration concerns.

## 8. Test and release acceptance criteria

M1 should not be accepted without automated proof of the following:

- Tenant host/domain/app installation resolves only the expected tenant.
- Restaurant A and B can register separate accounts using the same email/phone.
- A token/customer/staff identity from A cannot access B and vice versa.
- Branch selection/default/branch-zero behavior remains correct inside each tenant.
- Cross-tenant numeric IDs fail closed for addresses, orders, catalog, coupons, roles, payments, media, reports and exports.
- Checkout totals are server-calculated and references are same-tenant.
- Payment callbacks are verified, idempotent and replay-safe.
- Table/kiosk capabilities cannot be reused across tenants.
- Queue jobs, events, notifications, cache, locks and rate limits retain tenant boundaries and clear context between jobs.
- MySQL migration/backfill and rollback are rehearsed on production-like data.
- All three Flutter apps build from a clean checkout; signing is protected and release identity is preserved.
- CI runs Laravel/PHP, frontend and Flutter checks plus MySQL/Redis/async integration tests as appropriate.

The current PHPUnit harness uses SQLite, in-memory/array services and synchronous jobs; only example tests are present. It cannot substitute for the above acceptance suite.

## 9. Evidence that remains outside source discovery

These are production/owner-access checks, not reasons to keep repeating source review:

- Live DB version/configuration, data profiling and backup/restore rehearsal.
- Actual deployed cache/session/queue/broadcast/storage drivers and worker/scheduler configuration.
- DNS ownership, custom-domain verification, TLS certificate automation and routing.
- Object-store/CDN policies, private media access, encryption and backup retention.
- Provider console key revocation/activity audit and payment provider callback configuration.
- App-store account ownership, signing recovery status, Firebase/APNs registrations and release access.
- Production deployment, rollback and incident response procedures.

## 10. Approval gate and next milestone

**Recommendation:** Keep M0 open for owner review. Do not begin M1 code changes until the owner approves the architecture, tenant ownership/migration strategy, security boundary, and sequencing.

M0 can close as a source-discovery milestone when:
1. The owner accepts or corrects the decisions and architecture in this document.
2. The urgent credential exposure has a documented containment/recovery owner and status.
3. The tenant ownership matrix, route authorization matrix, migration/rollback plan and test acceptance criteria are approved.
4. Production-only evidence is clearly assigned to the rollout gate rather than treated as source-verifiable.

Once approved, M1 should begin with the tenant registry, trusted tenant resolution, tenant context lifecycle and foundational isolation tests—not broad feature work. No schema or application implementation is authorized by this readiness review alone.
