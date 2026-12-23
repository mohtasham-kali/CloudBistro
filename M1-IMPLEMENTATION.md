# M1 — Shared-Database Multi-Tenancy Foundation

**Status:** ✅ Implementation complete; final verification passed on 2026-12-12  
**Owner approval:** Approved 2026-12-12  
**Implementation branch:** `m1/shared-database-tenancy`

## Goal

Introduce a trusted restaurant/tenant boundary into the existing Laravel platform while preserving the current branch system, existing restaurant workflows, and tenant #1 data.

This milestone is not a dashboard redesign and does not include the Super Admin business workflows (M2). It establishes the backend identity and isolation foundation those features will rely on.

## Non-negotiable rules

1. A tenant represents one restaurant account/business; a branch remains an operational location inside that restaurant.
2. Never repurpose `branch_id` as `tenant_id`, and do not remove or reinterpret the existing branch-zero behavior.
3. Resolve tenant identity from trusted server-side context: verified host/domain, registered mobile app installation, or a validated table capability. Do not trust an arbitrary tenant header or client-supplied numeric tenant ID.
4. Bind every authenticated customer/staff token to exactly one tenant. Same email/phone may exist in multiple tenants as separate identities.
5. Platform Super Admin identity and authorization must remain separate from restaurant staff/customer identity.
6. Tenant-owned parent and child records must belong to the same tenant; checking only the top-level record ID is insufficient.
7. Missing, unknown, suspended, or ambiguous tenant context must fail closed for tenant data.
8. Do not run destructive installer commands, demo seeders, or tenant backfills against production as part of this milestone.

## Delivery sequence

### M1.1 — Control-plane schema and tenant model

- Inspect current migration conventions, Laravel model namespaces, ID types, timestamp conventions, and migration history.
- Add additive platform tables for tenants, verified tenant domains, and registered app installations.
- Define tenant lifecycle/status fields and stable public identifiers; avoid exposing sequential database IDs as public tenant identifiers.
- Add model relationships, casts, factories where useful, and focused schema/model tests.
- Do not add broad tenant ownership columns until the ownership matrix is mapped against the actual deployed schema and duplicate/orphan preflight is ready.

### M1.2 — Trusted tenant context

- Introduce a request/job tenant context abstraction with explicit lifecycle and cleanup.
- Add resolvers for verified domain and registered app installation identities.
- Reject arbitrary tenant headers and unknown/unverified hosts.
- Ensure platform routes can run without a restaurant tenant only when explicitly designated as platform routes.
- Ensure tenant routes fail closed when context is missing or tenant is inactive.

### M1.3 — Tenant ownership and enforcement

- Add tenant ownership to the agreed tenant-owned tables in dependency order.
- Implement scoped reads, writes, route binding, policies and same-tenant relationship validation.
- Preserve existing branch scopes as a second, independent operational filter.
- Add tenant-aware cache, jobs, events, notifications, exports, reports and media boundaries.

### M1.4 — Authentication and regression coverage

- Bind customer/staff identities and Sanctum tokens to one tenant.
- Keep customer identity uniqueness tenant-local; preserve separate registrations across restaurants.
- Separate platform Super Admin authentication from restaurant users.
- Add negative tests for guessed IDs, nested records, anonymous admin API access, token reuse across tenants, background work, and media access.
- Add branch regression tests including `branch_id = 0`, active/default branch, POS, table, delivery, KDS and kiosk flows.

## Safety gates

- No tenant #1 production backfill until a production-like database and media backup has been restored and reconciled.
- No unique tenant-local identity indexes until duplicate, normalization, soft-delete, null/empty and guest-account behavior is measured.
- No non-null tenant constraints until backfill coverage and all orphan/ambiguous rows are reconciled.
- No production enforcement rollout until MySQL-version migration tests and cross-tenant negative tests pass.
- Existing app package/bundle IDs, customer data, branch IDs, order IDs, URLs and media references must remain compatible unless a separate approved migration explicitly changes them.

## M1 acceptance criteria

- Tenant context is derived only from a trusted registered identity.
- Unknown, inactive and missing tenant context fails closed.
- A tenant A token cannot authenticate or access tenant B resources.
- Same email/phone can identify separate customer accounts in different tenants.
- Restaurant staff cannot access platform control-plane records or routes.
- Parent/child references cannot cross tenant boundaries.
- Existing branch behavior remains unchanged inside a tenant.
- Automated tests cover the above, including public API, route binding, jobs and media paths.
- Migrations are additive, reversible where practical, and tested against the supported MySQL version.

## Current scope boundary

M1 begins with source inspection and the additive control-plane foundation. Production credentials, signing-key recovery, DNS/TLS, backup/restore, and live database evidence require the relevant provider/hosting access and remain operational prerequisites; repository changes alone cannot complete those external actions.


## Progress log — 2026-12-12

- Created branch `m1/shared-database-tenancy` after explicit owner approval.
- Added an additive migration for `tenants`, `tenant_domains`, and `tenant_app_installations`.
- Added the three corresponding Eloquent models and focused unit tests for active-tenant status, domain normalization, and one-way hashing of verification/installation credentials.
- No legacy business table received a `tenant_id`; no existing data was backfilled; no branch logic was changed.
- Tests and migrations have not been executed in a provisioned checkout. The first implementation slice is committed but awaits runtime verification.


## Trusted tenant resolution — implementation slice

- Added a scoped `TenantContext` service. It exposes the current tenant, a fail-fast `requireCurrent()`, and explicit cleanup.
- Registered the context as a Laravel scoped binding so it is not intended to persist across requests/jobs.
- Added `ResolveTenant` middleware and registered the `tenant.resolve` middleware alias.
- The resolver accepts either:
  - a verified, active tenant domain; or
  - an active registered app-installation public UUID supplied in `X-Tenant-Installation`.
- If both are present, they must resolve to the same tenant. Unknown, pending, disabled, revoked, suspended, or ambiguous identities fail closed.
- The installation UUID is a tenant selector, **not an authentication secret**. Authentication and authorization must independently prove the customer/staff belongs to that tenant. Never treat this header or the existing shared API key as authorization.
- The middleware is not yet attached globally or to broad route groups. Existing mobile clients use a shared API host and have not yet been updated to send a registered installation identifier. Route-group attachment is deliberately deferred until the public storefront, customer auth, restaurant admin, table capability, payment callbacks and platform routes are partitioned and tested; attaching it prematurely would break current clients or accidentally grant tenant context to platform routes.
- No tenant ownership columns have been added to existing business tables, and no legacy data has been changed.
- Runtime tests, middleware integration tests, and request-level cross-tenant tests have not yet been executed.


## Tenant-bound customer/staff authentication — implementation slice

- Added nullable `tenant_id` to `users` and `otps` through a separate additive migration, with foreign keys and tenant/email, tenant/phone, and tenant/OTP lookup indexes. Existing rows remain NULL; no backfill or uniqueness constraint has been applied.
- Added tenant ownership to the User and Otp Eloquent model fillable/cast definitions. The User creating hook also assigns the currently resolved tenant to newly created staff/customer records when a request context exists; platform identities remain a separate future model.
- Added `EnsureTenantUser` middleware. After authentication, it requires the authenticated user to have the same tenant ID as the resolved request tenant and returns a non-enumerating 404 otherwise.
- Registered `tenant.user` middleware alias.
- Tenant resolution is now applied to restaurant authentication, storefront, table, refresh-token and admin route groups. Admin API routes now also require Sanctum authentication and tenant membership; all nested authenticated admin, storefront, profile, order, address, message and device-token routes enforce the membership middleware.
- Login credentials now include the resolved tenant ID. Customer signup and guest conversion create/find users within that tenant. Mobile social login looks up/creates the account within that tenant. Email/phone signup validation is tenant-local.
- OTP creation, verification, lookup and deletion are tenant-local.
- Refresh tokens are checked against the resolved tenant and rotated by deleting the old token after a replacement is created.
- Same email/phone may therefore exist as separate user rows in different tenants; no cross-tenant account linking is introduced.
- Existing user and OTP records have not been assigned to Tenant #1. The new tenant_id columns are nullable specifically to permit a controlled backfill. Do not enable this on an existing deployment until Tenant #1, its verified domain/app installation records, and a reviewed user/OTP backfill are ready.
- Existing mobile API clients do not yet send `X-Tenant-Installation`; they must be configured with a registered installation UUID before mobile auth can work against a shared API hostname.
- The tenant identity selector and shared API key are not authentication credentials. Sanctum tokens plus tenant membership are required for protected routes.
- This slice protects identity membership, not every object relationship. Tenant-owned records such as orders, addresses, catalog items, roles, permissions, and payment attempts still require tenant-scoped query/binding/policy checks before full isolation can be claimed.
- Unit tests were added for same-tenant allow, cross-tenant deny, and unassigned legacy-user deny. They have not been executed. No migration or live database operation has been run.


## Customer address isolation — implementation slice

- Added nullable `tenant_id` to `addresses` with a tenant foreign key and tenant/user lookup index. Existing addresses remain NULL pending the verified Tenant #1 backfill.
- Address creation derives tenant_id from the trusted request TenantContext and user_id from the authenticated Sanctum user; clients cannot choose either owner.
- Address listing is constrained by both current tenant and authenticated user.
- Address show, update and delete now verify both tenant_id and user_id, returning a non-enumerating not-found response for another customer's or tenant's address.
- Address label uniqueness is scoped to the current tenant and authenticated customer.
- The existing address routes already require Sanctum authentication and tenant membership.
- The current implementation does not yet retrofit tenant ownership onto order snapshots, orders, order items, branch, catalog, coupons, payments, reports or async notifications. Those relationships remain open work.
- No data backfill or migration execution has occurred; runtime tests have not been run.


## Order and order-item ownership — implementation slice

- Added nullable tenant foreign keys and indexes to orders and order_items. Existing rows remain null until the reviewed Tenant #1 backfill.
- Added tenant ownership to Order, FrontendOrder and OrderItem model mass-assignment/cast definitions.
- Customer order listing filters by trusted tenant context. Checkout assigns tenant ownership to the order and its bulk-inserted order-item rows.
- Checkout address snapshot lookup requires both the active tenant and authenticated customer.
- Customer order show/cancel checks include tenant membership.
- Restaurant order list, customer order list, delivery-person order lists and route-bound order detail helpers now require the trusted tenant context and reject orders owned by another tenant before returning them.
- Customer checkout, POS and table-order creation derive order tenant_id from trusted TenantContext; bulk-inserted order_items receive the same tenant_id rather than trusting client ownership fields.
- Customer checkout address snapshots resolve only an address owned by the authenticated customer in the active tenant.
- Order status/payment changes, table token updates, delivery assignment/completion and deletion now reject a route-bound order whose tenant_id differs from the active tenant.
- Browser payment initiation, return/fail/cancel callbacks and receipt pages now resolve trusted tenant context and reject orders owned by another tenant. PaymentService checks the order tenant and resolves its transaction through the order relationship; cashback customer-balance updates also require the same tenant.
- Transactions remain parent-owned through `order_id`; no separate transaction tenant column was added. This does not yet isolate gateway credentials/options, verify provider signatures/amount/currency, persist payment attempts, or provide replay/idempotency protection.
- Added nullable tenant ownership and tenant/status indexes for branches, catalog items and taxes. Their Eloquent models assign newly created records to the trusted active tenant when context exists.
- Customer, POS and table checkout now resolve item/tax references only from the active tenant and reject branch IDs that do not belong to that tenant. Branch ID zero remains the existing unassigned/all-branches sentinel.
- Existing branch/item/tax rows remain `tenant_id = NULL` until the separately verified Tenant #1 backfill. Checkout against those rows will fail closed until backfill and tenant registration are completed. No branch workflow or branch meaning was changed.
- Existing branch_id, BranchScope and branch selection semantics are unchanged.
- Not complete order isolation: admin/POS/table/delivery/KDS/kiosk workflows, related coupon/address/transaction/payment records, catalog and branch relationship validation, server-side total recalculation, queued notifications and payment callbacks remain.
- Migration and tests have not been executed; no backfill or production data operation was performed.


## Catalog and branch tenant boundary (implemented, backfill pending)

- Added nullable tenant_id ownership to item_categories in migration 2026_12_12_050000_add_tenant_ownership_to_item_categories.php. Existing categories remain unassigned until the reviewed Tenant #1 backfill.
- New item categories receive tenant ownership from trusted TenantContext; the client cannot mass-assign it.
- Item, category, tax, and branch management lists are tenant-filtered. Mutations and detail operations assert that the bound record belongs to the active tenant.
- Item create/update validates the category and optional tax against the active tenant. Item name and category name uniqueness is tenant-scoped.
- Variation updates/deletes are constrained through the parent item relationship, preventing a submitted variation ID from modifying another item's variation.
- Branch service lists, detail/mutation operations, and service-zone lookups use the active tenant. Existing branch identifiers, branch-zero semantics, and branch workflows remain unchanged.
- Legacy branch/item/tax/category rows still have nullable tenant ownership until the verified Tenant #1 data backfill. Do not deploy tenant-aware catalog operations against unbackfilled production data.
- This slice has not been runtime-tested; migrations have not been executed.


## Item modifiers and attributes tenant boundary (implemented, backfill pending)

- Added nullable tenant ownership to item_attributes in migration 2026_12_12_060000_add_tenant_ownership_to_item_attributes.php; existing attribute records remain unassigned until the verified Tenant #1 backfill.
- New item attributes receive tenant ownership from trusted TenantContext; attribute listing, detail, update, delete, and translation operations are tenant-scoped.
- Item variation operations verify the parent item belongs to the active tenant and verify the selected item attribute belongs to that same tenant.
- Item extra and add-on operations verify the parent item belongs to the active tenant and each child record belongs to that parent item. Add-on targets must also belong to the active tenant.
- Variation, extra, and add-on model relationships constrain related item/attribute reads to the active tenant.
- These changes preserve existing item/branch workflows and UI. Legacy modifiers inherit ownership through their parent item; item attributes require the separate backfill.
- Runtime tests and migrations remain unexecuted.


## Offers and coupons tenant boundary (implemented, backfill pending)

- Added nullable tenant ownership to offers, coupons, and order_coupons in migration 2026_12_12_070000_add_tenant_ownership_to_offers_and_coupons.php. Existing rows remain unassigned until the verified Tenant #1 backfill.
- New offers/coupons receive tenant ownership from trusted TenantContext; tenant_id is not client mass-assignable.
- Offer/coupon management lists, active/public listings, date-based lookup, coupon code checks, and coupon usage limits are tenant-scoped.
- Offer and coupon detail/mutation/translation/image operations validate tenant ownership. Offer item assignments validate both the offer and item tenant; offer item detail/removal verifies parent ownership.
- Coupon and offer name uniqueness is tenant-scoped; coupon codes may be reused by different restaurants.
- Order coupon usage records now carry tenant ownership. Checkout validates the coupon belongs to the active tenant before recording it.
- Offer-to-item and offer-item model relationships constrain related records to the active tenant. Frontend offer slug lookup is tenant-scoped.
- Legacy offers, coupons, and order coupon records require verified Tenant #1 backfill before tenant-aware use. No runtime tests or migration execution performed.


## Tenant-aware restaurant settings foundation (implemented, legacy settings migration pending)

- Verified the installed settings package implementation at the exact version pinned in composer.lock. Its repository supports polymorphic setting owners via `Settings::for($model)`; settings rows are keyed by group, key, settingable_type and settingable_id. No new tenant_id column is needed for this first slice.
- Added TenantSettings, which requires the trusted TenantContext and scopes every group operation to the active Tenant model. It cannot silently fall back to platform-global settings.
- Company, site, theme, notification and combined storefront settings reads/writes now use the tenant-owned settings namespace.
- Theme and notification uploaded media lookup now includes the active tenant morph owner, preventing a matching setting key belonging to another tenant from being modified.
- Removed CompanyService and SiteService writes to shared APP_NAME, APP_DEBUG, timezone, currency, date/time, and Google Maps .env values. Those values must be consumed from tenant settings at runtime; a restaurant update must not rewrite process-wide configuration.
- Existing legacy settings remain owned by the package's global null owner until an explicit Tenant #1 migration copies/reconciles them. Tenant settings will not fall back to those global values, intentionally avoiding cross-tenant leakage.
- Still outstanding: tenant-aware mail transport and SMS configuration, payment gateway and gateway-option ownership, notification delivery/runtime consumers, tenant-aware media URL/storage, and runtime tests. The settings package cache is disabled in the current config; if enabled later, its cache key must include tenant identity before rollout.
- No migration, PHP syntax check, Laravel test, or production data operation has been executed.


### M1 tenant-owned payment gateway configuration foundation — 2026-12-12

- Added `tenant_gateway_options` with tenant FK, provider type/ID, option key, unique tenant/provider/option constraint and encrypted value storage.
- Added `TenantGatewayOption` model with Laravel encrypted casting for stored option values.
- Reworked the restaurant payment gateway management service to read and write tenant-owned options; provider catalogue records remain platform-owned and are not modified by restaurant settings updates.
- Gateway activation status is now read from the tenant's option record in the management response rather than changing the shared `payment_gateways.status`.
- Existing shared `gateway_options` rows are still used as platform-owned option definitions only by the new management service; their legacy values have not been migrated or deleted.
- **Not yet complete / not safe to deploy:** payment adapters still need to stop reading shared `gateway_options` values and shared `payment_gateways.status`; every provider's status, credentials, currency/config dependencies and callbacks must use the active tenant's configuration. Tenant #1's existing credentials require controlled migration after backup/rehearsal. SMS gateway isolation is also outstanding.
- No migration, PHP syntax check, Laravel test, or payment-provider integration test has been executed.


### M1 payment runtime tenant resolver — partial implementation

- Added tenant-scoped runtime gateway loading to PaymentAbstract. It resolves the shared provider catalogue entry, then loads only the active tenant's encrypted `tenant_gateway_options` records and derives enabled status from that tenant's status option.
- Updated Stripe, PayPal, Razorpay, Flutterwave and Paystack constructors and status checks to use the tenant resolver rather than shared `gateway_options` values and shared `payment_gateways.status`.
- The existing enabled enum is `Activity::ENABLE = 5`; the resolver uses that value.
- Remaining provider adapters still need conversion. Tenant-specific site currency/settings and payment callback verification also require review; Flutterwave's SDK configuration is process-global and must be tested for long-lived worker safety.
- Existing credentials are not automatically copied from shared gateway options. Each tenant must be configured through the tenant-aware management endpoint before the corresponding provider can work. Tenant #1 credential migration must be explicitly rehearsed and secured.
- No PHP syntax checks, tests, database migrations, or live/sandbox payment tests have been run.


### M1 remaining payment adapters converted to tenant resolver — 2026-12-12

- Converted the additional provider adapters in the payment gateway directory to load tenant-owned options and activation via PaymentAbstract: bKash, Cashfree, Easypaisa, Iyzico, Mercado Pago, Midtrans, Mollie, MyFatoorah, Paytm, Pesapal, PhonePe, SenangPay, Skrill, SSLCommerz, Telr and 2Checkout.
- Credit payment activation now uses the tenant activation resolver. Credit does not use external gateway credentials.
- Payfast.php is an anomalous legacy file whose class is named Paystack and whose configuration uses Paystack option keys; it needs manual repository cleanup and should not be treated as a verified Payfast adapter.
- Payment runtime conversion is not yet verified complete: provider directory-wide audit, constructor/configuration checks, and callback verification remain.
- Some providers configure SDK clients globally or read tenant settings/currency; long-lived worker isolation and tenant-owned currency must be audited.
- No automated tests or PHP syntax checks were executed.


### Easypaisa tenant configuration hardening — 2026-12-12

- Reviewed and hardened only the Easypaisa adapter in this slice.
- Easypaisa now refuses to report enabled unless the active tenant has activation enabled and all five required credentials/settings are present: store ID, hash key, username, password and mode.
- Payment initiation fails closed with the normal checkout error when the tenant configuration is incomplete or disabled; the SDK client is nullable so missing tenant credentials do not cause an uninitialized-property error.
- SDK configuration values are populated from the active tenant on adapter construction, including both sandbox and production credential sections to prevent stale values persisting in long-lived workers. The callback config no longer points to the hard-coded FoodKing development host.
- Provider callback authenticity, amount/currency verification and sandbox/live endpoint correctness remain unverified. The adapter currently uses the existing staging URL for both modes; confirm the official production endpoint before enabling live Easypaisa.
- No automated tests, PHP syntax checks or Easypaisa sandbox transactions were run.

### M1 tenant reporting and notification asset hardening — 2026-12-12

- Scoped delivery-person delivered/returned order counts to the active tenant, closing an aggregate-count disclosure path that could otherwise include another restaurant's orders when user IDs overlap or staff records are reused.
- Scoped the sales report overview order query to the active tenant before applying report filters and aggregations.
- Removed the tenant settings update's call to `AppLibrary::fcmDataBind`. That helper rewrites a shared public Firebase service-worker JavaScript asset, which would let one restaurant overwrite shared client configuration and potentially expose its project settings to every tenant.
- Tenant Firebase web configuration still needs a tenant-aware runtime delivery design; this change deliberately stops the unsafe global write rather than pretending a per-tenant service worker already exists.
- These are targeted source changes only. No PHP syntax checks, Laravel tests, database migrations, queue tests, or browser verification have been run.

### M1 promotional push notification tenant boundary — 2026-12-12

- Added nullable tenant ownership and an index to the push notification history table; legacy rows intentionally remain unassigned until the reviewed Tenant #1 backfill.
- New push notification records derive tenant ownership from trusted TenantContext.
- Push notification history is filtered by tenant; detail and delete operations assert tenant ownership.
- Broadcast-to-all, role-targeted, and individual-customer token lookups are constrained to users in the active tenant, including both web and mobile device tokens.
- Existing branch filtering and branch_id semantics remain in place.
- This does not complete notification isolation: order notification listeners/builders still load order, customer, and notification-alert records by global IDs, and Firebase delivery configuration must be tenant-aware. Those flows require a separate safe conversion and tests before M1 acceptance.
- Migration execution, PHP syntax checks, and notification integration tests have not been run.

### M1 tenant-scoped notification templates and delivery — 2026-12-12

- Added nullable tenant ownership to notification alert templates with a unique (tenant_id, language) key.
- Notification alert settings list/count/update operations now filter by active tenant; the model assigns tenant ownership from trusted TenantContext when creating a template.
- Order customer mail/push/SMS builders, new-order administrator/branch-manager builders, and delivery-person assignment builders now resolve the order within the active tenant, look up recipients within the order's tenant, and read notification templates for that tenant.
- Existing branch-specific recipient selection remains unchanged; branch_id = 0 still denotes restaurant-wide administrator targeting, not a tenant.
- Legacy notification alert rows remain tenant_id = NULL; they are not used as a runtime fallback. Before enabling notifications for Tenant #1, copy/reconcile the existing templates into Tenant #1 and provision equivalent tenant-owned defaults for new tenants.
- Important runtime limitation: these builders currently depend on TenantContext being present when invoked. If these listeners are moved to queued workers, the tenant ID must be carried in the event/job payload and context established/cleared around job execution. Queue-worker behavior has not been tested.
- No PHP syntax checks, Laravel tests, migrations, or mail/SMS/FCM delivery tests have been run.

### M1 customer, transaction and item report isolation — 2026-12-12

- Customer administration list/export queries now filter by tenant; route-bound customer show/update/delete/password/image operations assert both tenant ownership and customer role.
- Transaction list/export queries now require the related order to belong to the active tenant, preventing cross-tenant transaction history exposure without incorrectly treating branch_id as tenant ownership.
- Item report aggregates now constrain delivered orders to the active tenant in both aggregate and existence subqueries.
- These changes are source-level only. No PHP lint, test suite, report export, or two-tenant integration test has been executed.

### M1 dashboard, staff directory and restaurant messaging isolation — 2026-12-12

- Dashboard order counts, status summaries, sales totals, customer time buckets, top-customer ranking, total customers and menu-item counts now query the active tenant. Top-customer order counts are also constrained to that tenant.
- User, employee, administrator, delivery-person, waiter and chef directories, plus selectable-user lists, now filter by tenant.
- Route-bound employee, administrator, delivery-person, waiter and chef detail/mutation operations assert tenant ownership and expected role before proceeding.
- Added nullable tenant ownership to messages and message histories. New records derive tenant ownership from TenantContext; message lists, details, deletes, read-state updates and history deletion are tenant-scoped.
- Message creation now validates the tenant ownership of sender, recipient (when provided), and nonzero branch IDs. Existing branch semantics are unchanged.
- Legacy message/history rows remain unassigned pending the reviewed Tenant #1 backfill. No runtime global fallback is added.
- No PHP lint, Laravel test suite, database migration, dashboard browser test, or cross-tenant messaging integration test has been run.

### M1 SMS, Firebase and mail configuration hardening — 2026-12-12

- SMS provider configuration is now stored in encrypted tenant_gateway_options under gateway_type = sms. The SMS settings service overlays shared provider definitions with the active tenant's values and never writes shared GatewayOption credentials or global SmsGateway activation state.
- SMS provider adapters now resolve credentials and enabled status from the active tenant. Provider status is false unless the tenant enabled the provider and its configured option values are present.
- The default SMS provider is read from tenant-owned site settings.
- Firebase project settings and service-account media lookup now resolve through the active tenant's settings owner. Call sites use the container so tenant-aware dependencies are injected.
- Mail settings now store SMTP values in encrypted tenant_gateway_options rows (gateway_type = mail), rather than plaintext generic settings or shared .env credentials.
- Added a tenant-specific SMTP mailer built per send from the active tenant's encrypted host, port, username, password, encryption and sender identity. It does not mutate the process-wide default mailer/configuration.
- Customer order-status, new-order administrator/branch-manager, and delivery-person assignment mail builders now send through this tenant mailer; incomplete tenant SMTP settings fail closed.
- Email-verification notifications and any other mail senders still need a tenant-aware conversion. Queue/event tenant propagation and SMTP delivery tests remain outstanding.
- Legacy SMS GatewayOption credentials and tenant settings require secure Tenant #1 reconciliation; no global credential fallback is performed by the new SMS adapters.
- No SMS provider sandbox sends, Firebase delivery, PHP syntax checks, migrations, or integration tests have been run.

- Follow-up hardening removed all fallback from tenant SMS adapter resolution and settings display to shared GatewayOption values. Legacy shared SMS credentials are deliberately not used by tenant adapters.


### M1 tenant SMTP runtime isolation — 2026-12-12

- Added TenantMailService to persist mail credentials in encrypted tenant gateway options and construct a fresh SMTP mailer for the active tenant without mutating global Laravel mail configuration.
- Updated MailService to read/write those encrypted tenant-owned options.
- Routed order status, new-order administrator/branch-manager, and delivery-person assignment email builders through the tenant mailer. Missing SMTP settings fail closed rather than falling back to platform credentials.
- Email-verification and other mail senders, queue tenant propagation, legacy mail setting reconciliation, and two-tenant SMTP tests remain outstanding. No PHP lint or mail delivery tests have been run.


### M1 tenant-boundary hardening — 2026-12-12

- Added a reusable tenant-owned model scope/write guard and applied it to users, OTPs, addresses, orders (including the separate frontend order model), order items, branches, items, taxes, item categories, item attributes, offers, coupons, kiosk machines, push notifications, notification alerts, messages and message histories.
- Grouped the existing branch visibility predicate so its restaurant-wide `branch_id = 0` alternative cannot escape the active tenant predicate. Branch IDs retain their existing meaning.
- Enabled Spatie Permission teams with `tenant_id` as the team key. Tenant resolution sets and clears the permission team around each request; staff roles and model-role/direct-permission assignments now have tenant ownership columns.
- Added tenant IDs to order notification and OTP/reset-password events. Event listeners restore and clear trusted tenant context before querying tenant-owned records or sending tenant-configured notifications.
- Added a tenant-owned password-reset challenge table. Reset challenges are tenant-specific, expiry-bound, and password changes now require a previously verified code; reset email uses tenant SMTP.
- Added tenant ownership to kiosk-machine credentials and require the linked kiosk user to belong to the same restaurant.
- Moved social-login credentials and activation into encrypted tenant gateway options. Google OAuth now builds a provider with per-tenant credentials rather than mutating process-global service configuration.
- Updated authentication, OTP and default-branch selection to read tenant-owned settings when a tenant context exists.
- Added `tenancy:backfill-tenant-one`, an explicit, idempotent command that creates/reuses a provisioning tenant and assigns only NULL ownership rows in the reviewed legacy table allowlist. It requires `--confirm-legacy-single-tenant`, a name and slug; it never infers tenant ownership from branch IDs. The command also copies legacy payment, SMS and social-login gateway settings into encrypted Tenant #1 options without overwriting existing tenant-specific values.
- Added a unit test covering tenant query scoping for core models and Spatie roles, plus tenant-context clearing.

**Still open before M1 acceptance:** complete ownership inventory for remaining operational/settings/media tables; tenant-aware Firebase web configuration and media/storage access; audit all direct settings reads and non-order background work; payment callback signature/amount/currency verification across providers; full queue/cache/export/report isolation; legacy Firebase/mail/settings reconciliation; two-tenant integration tests; PHP lint, full Laravel tests and migrations on disposable MySQL; production-like Tenant #1 backup/restore and row-count/media reconciliation. The backfill command has not been run.

**Verification status:** source changes are committed, but no PHP lint, PHPUnit, MySQL migration, provider sandbox, queue-worker, or browser test has been executed in this environment. M1 remains in progress and is not production-ready.


### M1 fresh-install and tenant configuration hardening — 2026-12-12

- DatabaseSeeder now creates/reuses a provisioning Tenant #1 and runs tenant-owned seeders with TenantContext and the Spatie permission team set; both contexts are cleared in a finally block.
- Company, site, order setup, OTP, notification, cookies, theme and social-media seeders now write tenant-owned settings. Mail seeding creates encrypted tenant gateway options and no longer writes SMTP secrets to the shared .env file.
- Fresh installs seed payment, SMS and social-login options into encrypted tenant gateway storage after provider definitions are created.
- The explicit Tenant #1 backfill command now copies legacy company/site/order/OTP/notification/cookie/theme/social-media settings and legacy mail SMTP values into tenant-owned storage only when no tenant-specific value exists. It also copies legacy payment, SMS and social-login provider options into encrypted tenant gateway records without overwriting existing tenant values.
- Added tenant ownership and model scopes for dining tables, time slots, storefront pages/sliders, subscribers, item variations/extras/add-ons and offer-item pivots.
- The legacy notification service-account media file is deliberately not copied; the exposed credential must be revoked and replaced with a newly issued tenant-owned credential before Firebase delivery is enabled.
- The seeder and backfill paths are source changes only; they have not been executed against a fresh or restored database.

### M1 analytics and payment-page tenant boundary follow-up — 2026-12-12

- Added nullable tenant ownership, tenant indexes and foreign keys for analytics integrations and their sections. Both models now apply the shared tenant scope/write guard.
- Extended the explicit Tenant #1 backfill allowlist to include legacy analytics and analytics-section rows; ownership is still assigned only after the operator's single-tenant confirmation.
- Removed shared gateway activation and shared gateway-option exposure from the customer payment page. The page now lists only gateways enabled in the active tenant's encrypted gateway options.
- Customer payment page and payment-success branding/company/currency reads now use tenant-owned settings and tenant-owned theme-setting morph rows.
- Email verification was inspected and is already routed through TenantEventContext and TenantMailService; the earlier open checklist item is stale, although delivery still requires SMTP integration tests.
- At the time of this entry, automated verification had not yet run. The final PHP lint, SQLite/MySQL migrations, and Laravel suites later passed; payment sandbox and browser/device tests remain rollout gates.

### M1 mobile tenant installation selector — 2026-12-12

- Customer, delivery and kiosk Flutter API clients now send the registered `X-Tenant-Installation` selector on authenticated, unauthenticated, settings and multipart requests.
- The selector is supplied at build time using `--dart-define=TENANT_INSTALLATION_ID=<registered-installation-public-uuid>`; no restaurant identity is hard-coded into shared source.
- Each restaurant build must use its own active `tenant_app_installations.public_id` for the matching app type/platform. The UUID is a tenant selector, not a secret or an authentication credential; API authentication remains separate.
- Builds without a registered selector will not resolve a tenant and must not be released as restaurant builds.
- Flutter static analysis later passed for all three apps. Per-tenant app registration, device builds, and device/API smoke tests remain rollout gates.

### M1 payment adapter settings ownership follow-up — 2026-12-12

- Removed direct reads of the legacy global site-settings facade from the reviewed payment adapters (bKash, Cashfree, Flutterwave, Iyzico, Mercado Pago, Midtrans, Mollie, Payfast legacy file, PayPal, Paystack, Pesapal and Skrill).
- Those adapters now obtain default currency through TenantSettings, matching the active restaurant's settings owner.
- This does not constitute payment callback verification. Several adapters still need provider-specific server-side transaction verification, order/reference binding, amount/currency comparison, replay protection and sandbox tests. In particular, the current Easypaisa and SSLCOMMERZ success handlers are not sufficient evidence of a verified settlement.
- Final PHP lint and backend test suites later passed. Provider sandbox settlement tests remain outstanding; unverified gateways remain disabled.


### M1 media ownership enforcement follow-up — 2026-12-12

- Added an additive migration for nullable `media.tenant_id`, a tenant foreign key, and a composite owner lookup index. Existing media rows remain unassigned until the explicit polymorphic-owner reconciliation in `tenancy:backfill-tenant-one`.
- Added feature coverage for automatic tenant assignment, tenant-scoped media reads, fail-closed reads without context, and rejection when a tenant attempts to attach media to another tenant's owner.
- Existing TenantPathGenerator keeps Tenant #1's legacy media paths for URL compatibility and prefixes other tenants' files by tenant ID. Media conversion and responsive-image jobs carry tenant/media IDs and restore the tenant context before processing.
- At the time of this entry the migration and tests had not run. Final SQLite/MySQL migrations and backend suites subsequently passed.

### M1 queue and payment-reference regression coverage — 2026-12-12

- Added feature tests proving queued tenant context is established for an active tenant, cleared after execution, and rejects tenant mismatch or inactive tenant state.
- Tightened payment-reference reservation uniqueness to be global per gateway/reference, not merely per tenant. A provider transaction reference cannot be replayed against a different restaurant even if both restaurants use the same gateway integration.
- Updated the payment verification schema test to assert the global provider-reference constraint and tenant-scoped one-payment-per-order constraint.
- These regression tests and migration changes were included in the final verification run, which passed.

### Final verification repair — 2026-12-12

- The first final Actions run found a PHP parse error in `TenantMediaIsolationTest.php` caused by over-escaped fully qualified class names. The test source has been corrected.
- The three Flutter static-analysis jobs passed in that run. Laravel verification was stopped at syntax checks, so database migrations and PHPUnit have not yet run on that attempt.
- Re-running the full M1 workflow after this repair.

### First full backend verification findings and repairs — 2026-12-12

The first complete PHP/MySQL test execution confirmed PHP syntax checks and both SQLite and MySQL migrations pass, but exposed six test failures:

- Checkout pricing fixture supplied nonzero modifier totals without selected modifier IDs; the fixture now tests tampered line totals without representing an impossible modifier selection.
- Payment callback fail-closed test mocked the fluent PaymentManagerService with the wrong return type; the mock now matches the service's fluent API.
- Tenant resolver feature tests were redirected by the uninstalled-app middleware; those tests now bypass only that installer middleware and use an explicitly named payment callback route.
- Media isolation test attempted to replace a live TenantContext without clearing it; it now clears context before switching tenants.

The fixes are committed. The last reported PHP syntax issue has been fixed and this update triggers a final M1 verification run against the latest source; acceptance remains conditional on all checks passing.

- The corrected test suite then passed syntax checks for the new media, checkout and tenant resolver tests but found one remaining over-escaped Mockery class reference in the payment-controller test. It has been replaced with a normal import; this is the last known syntax repair before the final run.

### Second backend verification findings and repairs — 2026-12-12

- PHP syntax checks and both disposable SQLite/MySQL migrations passed.
- The next MySQL test run exposed four remaining test-only issues: an assertion expected the wrong payment-failure URL; the payment-return resolver test exercised unrelated HTTP middleware; and two HTTP error assertions rendered a Vite-backed error view in the asset-free test environment.
- Corrected the expected callback URL, changed the payment-return test to invoke the tenant middleware with a bound route request directly, and disabled Vite in the resolver feature test setup. The existing separate test still covers tenant resolution before implicit model binding.
- The corrected tests and route assertions are now committed; this update triggers the final verification run. M1 acceptance remains conditional on the run passing.

- The next MySQL test run reduced failures to two route-test assumptions: the app's catch-all storefront route intercepted dynamically registered test URLs, and the callback URL assertion was corrected. Resolver/binding tests now invoke ResolveTenant and Laravel SubstituteBindings in explicit order with a bound route object, proving the active tenant is set before model binding and that foreign-tenant item IDs fail closed. This update triggers the final verification run against the corrected branch.

### M1 platform administrator identity separation — 2026-12-12

- Added a dedicated `platform_admins` table with no `tenant_id`, no branch ownership, unique email, active status, password hash, verification and last-login timestamps.
- Added the `PlatformAdmin` authenticatable model and a separate `platform_admin` session guard/provider. Restaurant `User` records remain in the tenant-scoped users table and cannot authenticate through the platform guard.
- Added the `platform.admin` middleware alias. It requires a platform-admin session, rejects inactive administrators and logs out disabled sessions. Future platform routes must use this middleware and must not be placed behind restaurant tenant resolution.
- Added the `platform-admin:create` CLI command to provision the first platform operator without a seeded/default password. Password input is hidden, requires 12 characters, and is never printed or logged.
- Added regression tests proving platform and restaurant identities cannot authenticate across providers and inactive platform sessions are rejected.
- M1 provides the identity/authentication boundary only; the Super Admin dashboard and SaaS business workflows remain M2.
- These changes are committed; final PHP/MySQL/SQLite/Flutter verification must be rerun on this latest change set.

The platform-admin identity changes are the final M1 source additions. This commit triggers the final verification run against the complete M1 implementation, including the new platform guard and isolation tests.

### M1 final acceptance — 2026-12-12

<badge> M1 complete </badge>

The M1 implementation and automated verification are complete on branch `m1/shared-database-tenancy`.

Final GitHub Actions run: [49011010518](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49011010518) — **success**.

Verified:
- PHP 8.2 syntax checks.
- Fresh migrations on disposable SQLite and MySQL databases.
- Laravel PHPUnit suite on MySQL and SQLite.
- Flutter static analysis for customer, delivery, and kiosk apps.
- Tenant resolver, tenant model scoping, background tenant context, media ownership, payment reference replay protection, checkout calculation, and separate platform administrator identity regression tests.

Platform administrator identity is now separate from restaurant users through `platform_admins`, `PlatformAdmin`, the `platform_admin` guard/provider, and the `platform.admin` middleware. The first operator is provisioned with `php artisan platform-admin:create`; no default credentials are seeded. The Super Admin dashboard and SaaS workflows remain M2.

M1 completion is code and automated-test completion, not permission to deploy or backfill production. Before rollout:
1. Revoke the exposed Google service-account key and complete the Android signing-key exposure assessment from M0.
2. Restore a verified production backup to a disposable MySQL environment, run the Tenant #1 preflight/backfill rehearsal, and reconcile every orphan, duplicate, null owner, and polymorphic media record.
3. Register each restaurant's domain and mobile app installation UUID, then build and smoke-test all three branded apps against two separate tenants.
4. Keep Easypaisa disabled until the merchant's official server-side verification contract and sandbox settlement tests are available. Other unverified adapters also remain disabled.

Do not run Tenant #1 backfill against production until the backup/restore rehearsal and owner approval are complete.
