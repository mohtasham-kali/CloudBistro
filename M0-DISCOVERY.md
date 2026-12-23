# M0 Discovery Notes — Cloud Bistro SaaS

**Status:** In progress  
**Branch reviewed:** `main`  
**Production database (user-confirmed):** MySQL  
**Scope:** Read-only repository discovery. No application code, schema, or runtime behavior has been changed in this pass.

## 1. Confirmed repository baseline

| Area | Findings |
|---|---|
| Web | Laravel 12 / PHP 8.2 application in `web/`; API and web routes are in `web/routes/api.php` and `web/routes/web.php`. |
| Dashboard UI | Vue application mounted by `web/resources/views/master.blade.php` through `DefaultComponent.vue`. |
| UI foundations | Backend shell is composed from `layouts/backend/BackendNavbarComponent`, `BackendMenuComponent`, and the AI sidebar. Styling is defined in `web/resources/css/app.css` and `web/public/themes/default/css/`. |
| Web modules | Vue admin components, router modules, and Vuex stores are organized by feature under `resources/js/components/admin`, `resources/js/router/modules`, and `resources/js/store/modules`. |
| Customer app | Flutter project at `customer-app/foodking-customer-app`; package name `foodking`, version `1.0.10+19`; app icon points to `assets/images/app_logo.png`. |
| Delivery app | Flutter project at `delivery-app/foodking-delivery-app`; package name `foodking_delivery_boy`, version `1.0.3+13`; app icon points to `assets/images/app_logo.png`. |
| Kiosk app | Flutter project at `kiosk-app/kiosk-app`; package name `foodking_kiosk`, version `1.0.0+4`; launcher icon points to `assets/images/app_logo.png`. |
| Branding | Root-level `logo.png` and `app_logo.png` already exist. |
| Database | Existing migrations define a single shared restaurant operational schema with branches, users, menu/catalog, orders, settings, permissions, transactions, and related records. |

## 2. Existing branch scope is not SaaS tenancy

- `branches` is an existing operational entity with address/contact/location/status fields.
- `users` has a nullable/default-zero `branch_id`.
- `orders` and `order_items` have required `branch_id` columns; many other records must be audited for branch ownership and relationships.
- `User` and `Order` register the existing `BranchScope`.
- `BranchScope` filters by the selected/default branch and includes rows with `branch_id = 0`.
- `DefaultAccessModelTrait` resolves a user's active/default branch.
- `MultiTenantModelTrait` currently has no effective tenant filtering logic.

**Architecture consequence:** branch and tenant must remain distinct concepts. A tenant represents a restaurant account; a branch remains a location/operating unit belonging to that restaurant. The current branch scope is not a security boundary for SaaS tenant isolation. Do not repurpose `branch_id` as `tenant_id`.

## 3. Existing UI/UX system to preserve

- The web shell switches between frontend, backend, and table experiences based on route metadata.
- The backend layout has reusable navbar and sidebar components.
- Admin screens are feature-organized Vue components with matching router and Vuex modules.
- CSS uses Tailwind layers and existing `db-*` layout/component classes, a 260px sidebar, shared spacing patterns, Rubik/Public Sans typography, and CSS-variable-driven primary color.
- Existing theme settings already feed dynamic primary color and media-backed logo/favicon/footer-logo values.

**Design rule:** Super Admin should be a distinct permission/navigation surface built from the existing backend shell, components, typography, spacing, colors, forms, tables, modals, and responsive behavior. No visual redesign is part of the SaaS conversion.

## 4. Existing settings and permissions

- Settings are stored in a polymorphic settings table (`group`, `key`, JSON `payload`, and `settingable` morph columns).
- Existing setting groups include company, site, theme, and other operational/integration settings (full ownership classification remains in progress).
- Spatie permissions are customized with permission titles, URLs, and parent navigation metadata.
- The dashboard already has role/permission-driven navigation patterns; Super Admin should use explicit platform authorization and must not inherit restaurant permissions by accident.

## 5. Preliminary tenant architecture

1. Introduce a first-class restaurant/tenant record with a stable immutable identifier.
2. Keep `branches` as locations nested under a tenant; existing branch IDs and branch selection continue to work within the tenant.
3. Add explicit tenant ownership to every tenant-owned record, with indexes and foreign keys where safe and appropriate.
4. Keep truly global platform configuration and platform operators outside tenant-owned settings/data.
5. Resolve tenant context at trusted request boundaries: authenticated dashboard session, explicit API tenant identity, and validated storefront hostname mapping.
6. Centralize tenant scoping and fail closed when tenant context is missing or invalid. Never trust a tenant identifier supplied by a client without authorization/host validation.
7. Preserve a central API host and support platform subdomains/custom domains for storefront resolution.
8. Convert the current installation to tenant #1 through a rehearsed, transactional migration on a production-like database copy. Existing rows must not be reassigned by guesswork.

This is a preliminary direction, not a final schema. Complete model/migration/API/job/media inventory before M1.

## 6. Flutter/API integration findings

- Customer and delivery app API clients live in `lib/app/data/api/server.dart`; kiosk API client lives in `lib/app/core/server.dart`.
- API endpoints are composed through per-app API-list/config files; each app persists an auth token locally and sends a license/API-key header. There is no verified tenant identity/configuration contract in the inspected API client code yet.
- Android application IDs currently differ by app: `com.inilabs.foodking`, `com.inilabs.foodking.delivery`, and `com.inilabs.foodking.kiosk`. Android release signing reads local `key.properties`; repository inspection does not establish that production signing is configured.
- Customer and delivery projects include Firebase Android configuration files; customer and delivery iOS Runner folders include Firebase plist files. Kiosk includes Firebase initialization options in Dart. These configurations must be reviewed for per-tenant Firebase/project strategy before white-label build automation.
- All three Android HTTP clients inspected set `badCertificateCallback` to accept invalid TLS certificates in at least several request paths. This is a security issue to address before production SaaS rollout; do not preserve certificate bypasses in production builds.
- App versions and launcher icon paths are known, but display-name/splash configuration, iOS bundle IDs, signing, flavors, and store-release processes remain to be inventoried.

## 7. High-risk areas requiring deeper inventory

- Models without branch scopes or tenant ownership, and relationships that load nested records.
- API routes that accept IDs or branch IDs from clients.
- Static/global settings, polymorphic settings, theme/media records, and uploaded files.
- Queued jobs, scheduled commands, notifications, broadcasts, exports, reports, and cache keys.
- Authentication, Sanctum tokens, Spatie role/permission team configuration, and user membership across tenants.
- Public storefront requests and custom-domain host validation, TLS, CORS, cookies, and canonical URL behavior.
- All three Flutter apps: API URL construction, tenant identity persistence, app IDs/bundle IDs, Firebase configuration, build flavors, signing, and update mechanisms.
- Production DB engine/version, data volumes, current live schema drift, storage topology, and backup/restore procedures.

## 8. Migration safety plan (to validate before implementation)

1. Obtain a fresh database backup and verify a restore, including uploaded media/files and relevant environment/configuration.
2. Build a staging copy representative of production data and schema.
3. Inventory row counts, foreign-key relationships, branch distributions, global/default rows, orphaned references, and duplicate identifiers.
4. Define deterministic mapping: existing restaurant -> tenant #1; existing branches -> branches owned by tenant #1; existing restaurant-owned users and records -> tenant #1.
5. Add tenant schema in backward-compatible steps; backfill and validate before enabling tenant enforcement.
6. Compare pre/post row counts and critical aggregates (orders, order items, customers, catalog, transactions, settings, media).
7. Run cross-tenant isolation tests and existing regression tests before switching traffic.
8. Prepare a rollback plan that restores both database and uploaded assets; do not rely on reversing destructive data migrations.

## 9. Open questions / evidence still required

- Confirm the exact production MySQL version, SQL mode, collation, table engine, and deployment topology (web/API host, DNS, reverse proxy, TLS, storage, queue/cache drivers). The production engine is confirmed as MySQL; version/configuration remain unknown.
- Inspect every model/migration and all route/controller/service paths to build the tenant ownership matrix.
- Confirm the actual production tenant/restaurant identity and how many branches currently exist.
- Inspect Flutter Android/iOS project files for application IDs, Firebase files, signing, build configurations, and update behavior.
- Review all settings keys and media collections to classify platform-global vs tenant-owned.
- Run the web and Flutter test/build suites in an available environment; repository inspection alone is not a passing test.

## 10. Current conclusion

M0 is **not complete**. The production engine is confirmed as MySQL. The most important architectural boundary is now clear: a restaurant tenant must be separate from an operational branch. Initial Flutter API-client and Android application-ID findings are recorded, including TLS certificate-validation bypasses that must be resolved before production rollout. The current branch scope, permission system, settings store, Vue backend shell, and three independent Flutter apps must all be included in the full inventory before designing M1 migrations.


## 11. Expanded API and backend inventory (repository review)

- The Laravel API route file currently contains approximately **413 route-definition statements** grouped into **96 route prefix/middleware groups**. This is a broad surface area: authentication and account lifecycle, restaurant administration/settings, POS and orders, catalog, reports, public storefront, customer/delivery/kiosk workflows, and integrations must be mapped to tenant boundaries before enforcement.
- The API is not uniformly protected by one tenant-aware middleware today. The route file uses combinations of `installed`, `apiKey`, `localization`, `auth:sanctum`, and `verify.api`; tenant resolution and authorization must be designed per route family, including unauthenticated storefront and login/bootstrap routes.
- The current model directory contains **53 entries**, including business entities such as branches, users, orders, order items, transactions, catalog, settings, payment gateways, notifications, and supporting scope classes. Model names alone do not establish ownership; each model's relationships, query paths, and write paths still require classification.
- The migrations directory currently contains **65 migration files**. It includes core business tables (branches, orders, order items, catalog, transactions, settings, media), authentication/permissions, queue/cache infrastructure, and later feature additions. Existing migrations must remain historical; SaaS schema changes should be additive and introduced through new migrations.
- Existing middleware inventory includes API-key validation, installation gating, localization, authentication, host/proxy trust, CSRF, and request normalization. No dedicated tenant-context middleware was identified in this middleware directory.
- API-key validation is not a substitute for tenant identity. Mobile apps currently share the product API integration pattern; the SaaS contract must bind each request to a tenant using a trusted tenant identifier or validated storefront/app configuration, then independently authorize the authenticated principal and resource.
- The 413 route-definition count is a static source count, not a verified runtime route:list count; conditional registration, framework route caching, and dynamically registered routes may affect the runtime surface.

### Next audit slice

The next pass must classify route families and inspect their controllers/services for client-controlled IDs, branch selection, public endpoints, nested resource access, and cross-tenant relationships. In parallel, build a table-by-table ownership matrix from all migrations, including polymorphic media/settings, queue payloads, cache keys, and notification/report/export paths. No tenant migration should be designed from model names or route declarations alone.


## 12. Model-level isolation findings (targeted source inspection)

| Area | Current behavior | SaaS implication |
|---|---|---|
| `Order` | Has a global `BranchScope`; stores `branch_id`; relationships load order items, user, address, branch, coupon, transaction and dining table. | Branch filtering is not tenant isolation. Related records and lookups must be constrained to the same tenant and authorized branch. |
| `OrderItem` | Stores `order_id` and `branch_id`, but the inspected model has no tenant or branch global scope. | Direct order-item queries and nested item access need explicit tenant/parent-order authorization. |
| `User` | Uses `BranchScope` and `MultiTenantModelTrait`; fillable fields include `branch_id`, but no tenant identifier. It also contains a special update rule for user ID 1. | User membership/ownership must be modelled explicitly; legacy primary-user assumptions must be reviewed before multi-tenant onboarding. |
| `Branch` | Stores operational contact/address/location/status fields and has no tenant ownership field in the inspected model. | Branches must become child locations of a tenant, not tenant identities themselves. |
| `BranchScope` | Applies only outside console and when `Auth::check()` is true; filters by selected branch or `branch_id = 0`. | This is a legacy convenience scope, not a security boundary. Console/background and unauthenticated/public requests do not receive it. Its ungrouped `orWhere` warrants query-level review so later constraints cannot be weakened by boolean precedence. |
| `ApiKeyMiddleware` | Compares `x-api-key` to one environment value (`VITE_API_KEY`). | This is a shared application gate, not per-tenant authentication, tenant resolution, or resource authorization. |

### Security and data-integrity consequences

1. Do not extend `BranchScope` and call it tenant isolation. Tenant context must be mandatory and independently enforced for tenant-owned query/write paths, including public API requests and background jobs.
2. Treat `branch_id` as a location relationship only. Validate that a requested branch belongs to the resolved tenant before accepting its ID.
3. For nested resources such as order items, validate the complete parent chain (tenant -> branch -> order -> order item) rather than trusting an ID supplied by the client.
4. Replace the single shared API-key concept as a tenant identity mechanism with trusted tenant resolution, while retaining platform API authentication where needed.
5. Review the legacy user-ID-1 special case and console scope bypasses before introducing platform operators, tenant owners, and queue workers.

These are targeted source findings, not a complete audit of controllers, all relationships, or runtime SQL behavior. The table-by-table ownership matrix and route/controller tracing remain open.


## 13. Confirmed tenant account and branch behavior

The product owner confirmed the following SaaS behavior:

- A customer account belongs to one restaurant tenant. Registering in Restaurant A does not create an account in Restaurant B.
- If the same person downloads Restaurant B's separately branded customer app, they register there as a separate Restaurant B customer. Authentication, customer profile, addresses, tokens, order history, and other customer-owned data must remain tenant-specific.
- Staff/users and their roles are also managed within their restaurant tenant; platform Super Admin identities and permissions are separate.
- The existing branch system and its workflows must remain unchanged in meaning: branches are operational locations within a restaurant. Existing branch selection and branch-level behavior are to be preserved.
- SaaS tenancy is an additional isolation/control layer above the restaurant system. It must not replace branch IDs or reinterpret `branch_id` as tenant identity.

**Implementation consequence:** the data model and authentication contract must bind each customer identity and token to exactly one tenant. A request made through Restaurant B's app must not authenticate a Restaurant A customer token or expose Restaurant A customer/order data. Within the resolved tenant, the existing branch rules continue to determine location-level behavior. Any changes needed to make branch scoping safe must preserve its intended existing behavior and be covered by regression tests.

This decision confirms the account-isolation behavior; it does not waive the remaining model, route, controller, settings, media, and background-job audit required before M1.


## 14. Settings, media, permissions, and notification ownership audit (targeted)

### Settings

- The settings migration creates a polymorphic `settingable` owner (nullable morph columns) alongside `group`, `key`, and JSON `payload`.
- `SettingService::list()` reads the company, site, theme, OTP, social-media, order-setup, notification, and cookies groups through the settings facade. `NotificationService` reads/writes the notification group through the same facade.
- `ThemeSetting` uses Spatie Media Library on the `settings` table and exposes logo, favicon, and footer-logo collections. The actual settings facade/repository configuration and the concrete settingable owners still need tracing.
- The schema supports polymorphic ownership, but this alone does not prove settings are tenant-scoped. The service calls inspected do not explicitly pass a tenant or owner context.

**Risk:** company/theme/notification values may currently behave as installation-wide settings. Before SaaS rollout, classify every key as platform-global, tenant-operational, or tenant-branding and ensure reads/writes select the correct tenant-owned setting record. Do not copy global secrets or integration credentials into every tenant by default.

### Media and uploaded files

- The media migration uses Spatie's polymorphic `model_type/model_id` ownership and collection names; it has no explicit tenant column.
- `config/media-library.php` defaults to the `public` disk, the default path generator, and a 10 MB maximum media file size. The media table records disk and conversion disk.
- Inspected models use media collections for user profiles, theme logos, notification service-account files, and push-notification images.
- Because media ownership is polymorphic, tenant isolation must validate the owning model and its tenant before returning a media URL or serving a file. Public-disk URLs and generated conversions require particular review; adding a tenant ID to a parent model does not automatically secure an already-public file.
- Media conversion jobs and any remote disk configuration also need tenant-safe storage/path and authorization review.

### Roles and permissions

- The permission migration supports Spatie's optional teams mode through configuration, but the repository's `web/config` directory does not contain a published `permission.php` configuration file. The effective runtime setting therefore depends on package defaults or deployment-provided configuration and has not been proven from repository source alone.
- The inspected `RoleService` creates/updates roles and lists roles globally; `PermissionService` loads all permissions and synchronizes permissions to a role by ID.
- The migration's non-team path uses globally unique role names per guard and global role-permission mappings. If teams mode is not enabled at runtime, restaurant roles are currently structurally global.
- Permission records include custom title, URL, and parent navigation metadata. Platform Super Admin permissions must be separated from tenant role permissions; merely adding a Super Admin role name is not a sufficient boundary.

**Required follow-up:** confirm effective Spatie teams configuration in the deployed environment and decide whether tenant roles are isolated with teams or an explicit tenant-owned role model. Platform permissions must remain inaccessible to restaurant operators.

### Notifications

- The custom `notifications` table stores generic `model_type/model_id` recipient ownership and has no tenant column.
- `NotificationAlert` stores language-specific mail/SMS/push templates without an explicit tenant owner in its model or migration.
- `PushNotification` stores `role_id`, `user_id`, and `branch_id`, uses the legacy `BranchScope`, and attaches an image through media collections.
- `PushNotificationService` selects recipients by role or user and sends device tokens through Firebase. Its all-recipient path selects every user with a web/device token through the current User query; the intended tenant boundary must be guaranteed before fan-out.
- Branch scope remains a location filter only. Notification recipient selection, stored notification records, template settings, queued delivery, and media attachments all need tenant context.

### Ownership classification (provisional)

| Data area | Provisional ownership | Evidence / remaining check |
|---|---|---|
| Restaurant company/site/order setup settings | Tenant-owned | Settings facade calls are group-based; identify concrete settingable owner and keys. |
| Theme logo/favicon/footer logo | Tenant-owned branding | ThemeSetting media collections; verify settingable owner and storage URL privacy. |
| OTP/social/notification integration credentials | Likely tenant-owned or platform-global by key | Key-by-key decision required; avoid accidental sharing of secrets. |
| Platform packages, subscriptions, domains, Super Admin identity | Platform-global | New SaaS control-plane records; not represented by current operational settings. |
| User profile media | Tenant-owned | User polymorphic media; enforce tenant ownership before URL/file access. |
| Push notification image and campaign | Tenant-owned | Existing branch field and recipient fan-out require tenant boundary. |
| Notification recipient rows | Tenant-owned by recipient | Polymorphic model ownership; resolve recipient tenant before access. |
| Notification templates/alerts | Undetermined | Existing language-based rows have no visible tenant owner. |
| Roles and permissions | Split platform-global / tenant-scoped | Effective Spatie teams setting not confirmed; services currently query global collections. |
| Setting menu/navigation metadata | Likely platform/application-global | Current model has no tenant owner; distinguish feature menu metadata from tenant-configurable navigation. |

These are targeted source findings, not a complete audit of all setting keys, media-producing models, notification dispatch paths, or deployed package configuration. No runtime data or production configuration was available in this pass.


## 15. Customer authentication, API, address, and order request audit

Targeted controller/service/request review confirms several critical pre-existing single-installation assumptions that must be resolved before tenant enforcement.

### Authentication and customer identity

- `SignupController::register()` finds guest customers by phone only; the query has no tenant predicate. New customers are created with `branch_id = 0`. OTP lookup/deletion is also keyed by phone only.
- `GuestSignupController` finds an existing user by phone only, then logs that user in and issues a Sanctum token. A shared phone number across two restaurant tenants could therefore reuse the same customer identity unless tenant context is added to the lookup and token issuance path.
- `LoginController::login()` authenticates by email/status through the web guard and creates a Sanctum token. There is no tenant constraint in the inspected credential query.
- `MobileSocialLoginController` finds users by email only and creates a customer when absent; it does not visibly constrain lookup or creation to a restaurant.
- The customer-specific identity requirement therefore needs tenant-aware uniqueness rules and tenant-bound login, signup, guest conversion, OTP, password reset, social login, and token validation. A customer's account must be distinct per restaurant even when email or phone is reused.
- Platform Super Admin authentication must use a separate platform authorization boundary and must not be allowed to inherit restaurant customer/staff access by role-name coincidence.

### Customer addresses and model binding

- `AddressService::list()` filters by the authenticated user ID, and `store()` assigns the authenticated user ID rather than trusting the request.
- However, `show()` returns the route-bound Address directly, while `update()` and `destroy()` mutate the route-bound Address without checking that it belongs to the authenticated user. `Address` has no tenant or user global scope.
- This is an existing object-level authorization gap. Tenant rollout must scope address lookup to the authenticated user and resolved tenant, not merely add tenant filtering to list queries.
- Address IDs supplied during checkout must be validated against the authenticated customer and tenant.

### Customer order creation and access

- `FrontendOrderService::myOrder()` filters orders by authenticated user ID, which is a useful ownership check, but it relies on the global `FrontendOrder` model and does not visibly constrain tenant context.
- `show()` and `changeStatus()` compare the order's `user_id` with the authenticated user, but tenant ownership is not checked independently.
- `myOrderStore()` creates the order with the authenticated user ID, but accepts validated client order attributes including `branch_id`; it decodes client-provided item JSON and persists each item's supplied `branch_id`, `item_id`, quantity, price, discounts, extras, and totals. It then loads catalog items/taxes without explicit tenant constraints.
- Checkout also resolves `address_id` with a global `Address::find()`; coupon lookup/attachment and order notification dispatch need to be checked against tenant ownership.
- The existing `BranchScope` is not a tenant boundary and its OR branch must not be treated as one. Tenant resolution must happen first; within that tenant, existing branch selection/workflows should remain intact.
- Required server-side validation includes tenant ownership of the selected branch, each item/variation/extra, address, coupon, dining table, and any other referenced record; totals and prices should be derived/revalidated server-side rather than trusted from the app payload.

### Route boundary observations

- Public auth routes, frontend storefront routes, and table/kiosk routes share the same `apiKey` middleware configured around one application API key. This is an application gate, not a tenant identity.
- Frontend authenticated routes use Sanctum, but the inspected route groups do not establish a tenant context before authentication or route model binding.
- Route model binding for orders, addresses, customers, and other tenant-owned entities must be tenant-aware, or each service must perform an explicit tenant-scoped lookup and ownership check before access.
- Public catalogue, branch, settings, coupon, offer, time-slot, and table endpoints also need storefront-host/app tenant resolution. A customer app's static shared API key alone cannot identify which restaurant it represents.

### High-priority tenant security requirements

1. Resolve the tenant from a trusted, validated source for every request (restaurant app identity/configuration, validated storefront host/custom domain, or authenticated tenant-bound session). Never accept a raw tenant ID from an untrusted body as authority.
2. Bind Sanctum tokens and customer/staff identities to one tenant. Restaurant B must not authenticate Restaurant A's account/token; repeated email/phone across restaurants must be allowed as separate tenant identities.
3. Make OTP, guest upgrade, password reset, social login, and device-token registration tenant-aware.
4. Scope route model binding and every read/write of tenant-owned records; specifically close the Address show/update/delete ownership gap.
5. Validate all checkout foreign references against the same tenant and selected branch while preserving current branch semantics.
6. Ensure order notifications/jobs resolve the tenant from the order record, not from whichever request or global settings happen to be active when the job executes.
7. Add negative isolation tests for cross-tenant customer login, token reuse, address IDs, order IDs, item IDs, coupon IDs, branch IDs, and notification/device tokens.

No code or runtime data was changed in this audit. Findings are based on inspected repository source; remaining auth flows, admin controllers, background jobs, and all API service paths still require systematic review.


## 16. Restaurant-dashboard order operations and notification dispatch (targeted)

### Order queries and writes

- `OrderService::list()` builds dashboard order lists from `Order::with(...)` and relies on the existing Order model scope/branch behavior; it does not explicitly constrain results to a restaurant tenant. The current BranchScope is conditional on authenticated web requests and is not a tenant boundary.
- Customer/delivery order list methods filter by user or delivery-boy IDs, but tenant ownership still needs to be enforced independently of those IDs. Background and public contexts cannot rely on the authenticated branch scope.
- `OrderService::myOrderStore()` loads all Items and Taxes through unqualified model queries, accepts item/branch/pricing/discount/variation/extra values from decoded request JSON, and resolves an address with `Address::find()`. It creates coupon/order relations from submitted IDs without a demonstrated same-tenant validation in this service. The existing checkout integrity risks therefore extend beyond authentication: tenant, branch, catalog, address, coupon, and all price components must be validated/recalculated server-side.
- POS and table-order write paths also need explicit tenant ownership validation for customer, branch, item, table, and related records. Existing branch selection and POS/table workflows remain intact, but every branch must first be proven to belong to the resolved restaurant tenant.

### Restaurant customer administration

- The inspected customer service creates customer users with `branch_id = 0`, assigns the customer role, and updates/deletes route-bound User records. There is no explicit tenant identifier or tenant ownership check in the inspected service methods.
- In SaaS, a tenant's customer administration must only list or mutate customers belonging to that tenant. The legacy branch-zero convention may continue to mean tenant-wide within a restaurant, but it must never mean platform-wide across all restaurants.

### Order notification events and builders

- Order notification events carry an `order_id` (and sometimes status) in a generic info array; listeners instantiate builders using that ID. No explicit tenant identifier is carried in the event payload.
- The inspected order mail/push builders load the order through `FrontendOrder::find()`, then load recipients with global User queries. New-order notification builders select platform-looking admins at `branch_id = 0` plus branch admins/managers by branch ID, but do not constrain any of these recipients to the order's restaurant tenant.
- Delivery-boy notification builders load the assigned delivery user globally by ID. Customer order notification builders load the order and customer globally by ID. Notification template lookups use language keys without an explicit tenant owner.
- `PushNotificationService::store()` saves the supplied branch ID and, for broadcast/role/user targeting, queries User device tokens without an explicit tenant condition. The all-recipient path can therefore become a cross-restaurant fan-out risk after data is shared. The list/show/delete paths also need tenant ownership checks for the campaign record.
- No `web/app/Jobs` directory was present at the inspected path. The inspected notification pipeline is event/listener based; queue configuration, listener queue behavior, scheduler commands, and any package-defined jobs still require a repository-wide audit.

### Required implementation controls

1. Resolve and persist tenant identity at order creation; derive it from trusted request context, never from an untrusted client field.
2. For every order event, carry a stable tenant identity or reload the order through a tenant-constrained repository; fail closed if the order/tenant relationship is missing or inconsistent.
3. Resolve customer, branch, delivery staff, restaurant admins, and managers only within the order tenant. Preserve existing branch-specific recipient rules inside that tenant.
4. Scope notification templates/settings and push campaigns to the correct tenant or explicitly classified platform scope; never use branch ID zero as a cross-tenant broadcast selector.
5. Tenant-scope all order list/detail/status/payment operations, customer administration, exports/reports, and all nested relations. Keep the current branch workflow as a second, narrower operational filter.
6. Recalculate checkout and POS item totals from tenant-owned catalog/variation/extra/tax data; validate submitted branch, address, coupon, dining table, customer, and delivery assignment against the same tenant.

These are targeted source findings, not runtime behavior verification. Full dashboard-controller, all order mutation, queue/scheduler, report/export, and recipient/template ownership inventories remain open. No application code or production data was changed.


## 17. Payment, reporting, kitchen screens, and remaining background/broadcast paths (targeted)

### Payment gateways and transactions

- `PaymentGatewayService::list()` reads all payment gateway records and related gateway options. `update()` finds GatewayOption by option key and updates its value, then resolves the gateway through the option's model ID. No tenant ownership is present in these service paths. These records currently behave like installation-wide integration configuration; SaaS must explicitly decide which gateway definitions are platform defaults and which credentials/status/options are tenant-owned. Tenant credentials must never be shared between restaurants.
- `TransactionService::list()` queries transactions and optionally filters through the related order's branch ID, serial number, and date. It has no explicit tenant predicate. Since transaction export reuses this service, the same omission affects exported financial data. Tenant isolation must be applied through the owning order and independently validated for any direct transaction access.
- `PaymentService::payment()` and `cashBack()` create/update transaction and order payment state and, for cashback, load the user by ID to update balance. These operations need to verify that order, transaction, and customer all belong to the same tenant before changing financial state. Gateway callbacks must resolve the order under the correct tenant/payment context rather than trusting an order ID alone.

### Order status and kitchen screens

- `OrderStatusScreenOrderService::list()` and `mostPopularItems()` query orders/items without explicit tenant context. `KitchenDisplaySystemOrderService::list()` and `OrderItems()` do the same; its `changeStatus()` dispatches mail/SMS/push events with order ID only. KDS and order-status screens therefore need tenant context as well as the existing branch/operational filters, and event dispatch must retain tenant identity.
- The dashboard online/POS/table order controllers accept route-bound Order models for show, status, payment status, delivery assignment, token creation, and delete operations. Route model binding by numeric ID is not tenant authorization. The same is true of delivery-boy order detail routes that bind both User and Order. Every bound object and relationship must be resolved under the active tenant before read or mutation.

### Reports, exports, PDFs, and analytics

- Sales reports, online/POS/table order exports, transaction exports, and PDFs delegate to the same order/transaction services. Tenant-safe service queries are therefore the critical boundary for both on-screen reports and generated files; exports must not become an alternate unscoped path.
- PDF generation reads company details, theme logo, and site copyright through shared settings lookups. These branding/company values need the same platform-vs-tenant classification as dashboard settings so one restaurant's details/logo cannot appear in another restaurant's report.
- Item reports and credit-balance reports use ItemService/UserService. Their underlying queries and exported variants still need explicit tenant ownership review. Analytics records and analytic sections are read/created/updated/deleted through direct model queries and route-bound models without an explicit tenant owner in the inspected service.

### Broadcast and scheduled/background execution

- `routes/channels.php` authorizes private `App.Models.User.{id}` channels by checking only that the authenticated user's ID matches the requested ID. This is an identity check, not a tenant membership check. Once identities are tenant-scoped, channel authorization must also verify the user's active tenant/session and prevent cross-tenant channel subscriptions.
- `EventServiceProvider` maps order events to notification listeners and disables event auto-discovery. Event/listener fan-out is explicitly registered. No scheduled application task was declared in `routes/console.php` (only the sample inspire command); the inspected Console Commands directory contains only `FreshOrderSeed`. This does not prove there are no deployment-level cron entries, package schedules, queue workers, or externally configured recurring tasks.
- The targeted repository paths did not expose a dedicated Jobs directory. Confirm queue driver, worker command, failed-job behavior, package jobs, and deployment cron/worker configuration before tenant enforcement. Every queued notification/payment/report task must carry or securely reload tenant context and fail closed when it is unavailable.

### Required controls

1. Make financial transaction queries, payment callbacks, refunds/cashback, and balance changes tenant-safe through the owning order/customer chain.
2. Classify payment gateway configuration by ownership; isolate tenant credentials and never expose secrets in tenant lists or exports.
3. Apply tenant context to KDS, order-status screens, popular-item queries, and kitchen status mutations while preserving branch and kitchen workflow semantics.
4. Enforce tenant ownership for route-bound models before controller/service reads or mutations; numeric IDs are not authorization.
5. Ensure all report, PDF, and export services use tenant-constrained source queries and tenant-owned company/theme settings.
6. Add tenant membership checks to private broadcast channel authorization and carry tenant context through queued listeners and gateway callbacks.
7. Verify deployment cron/queue configuration separately; absence of in-repository schedules is not evidence of no recurring background work.

These are targeted source findings, not runtime verification. Payment gateway ownership, report query internals, all item/user report paths, external cron/queue configuration, and complete controller coverage remain open. No application code or runtime data was changed.


## 18. Core model and schema ownership review (targeted)

### Schema-level findings

- The inspected initial `users` table has email/phone/username fields but no tenant key or tenant-scoped unique indexes. It includes `branch_id` defaulting to zero; this is an operational branch convention and must not be reused as tenant identity.
- The inspected `orders` table has required user and branch references but no tenant key. `order_items` stores order, branch, and item IDs but no tenant key. The `items` table itself has no branch or tenant owner column in its base migration; it references category/tax. Catalog ownership must therefore be added as restaurant ownership without assuming existing branch-specific catalog semantics.
- The inspected transaction migration stores `order_id` as an unsigned bigint without a declared foreign key. Transaction ownership must be derived and validated through its order, and migration preflight must identify orphan transaction rows before adding constraints.
- The settings table is polymorphic (`settingable_type/id`) and has no explicit tenant key or unique group/key/owner constraint in the inspected migration. Tenant settings need an explicit owner strategy and duplicate-key behavior that does not collide across restaurants.
- Media is polymorphic through `model_type/id` with no tenant key. Media access/path generation must validate the owning model's tenant; storage paths and conversion jobs should be tenant-aware without breaking existing media URLs during migration.
- Laravel cache, cache locks, jobs, job batches, and failed jobs tables exist. The earlier absence of a dedicated application Jobs directory does not mean the framework queue infrastructure is absent. Cache keys, locks, queued payloads, and failed-job inspection need tenant-aware conventions where data is tenant-specific.
- The permission migration conditionally supports Spatie teams, but the migration's actual schema depends on deployed `permission.teams` config at migration time. Since the repository's published permission config was not found in the earlier audit, deployed schema/config must be inspected before choosing teams-based tenant roles. Permissions themselves are created globally in this migration; platform permissions and tenant role assignments need deliberate separation.

### Model-level findings

- `Branch` has no tenant owner relationship/column in the inspected model. It is currently a location record; the SaaS foundation must add tenant ownership and validate all branch lookups against the active tenant.
- `User` uses both `MultiTenantModelTrait` and `BranchScope`, but the inspected model has no tenant field in fillable/casts. The user ID 1 update hook forcibly keeps that account active, a legacy assumption that must be reviewed when introducing a separate platform Super Admin identity.
- `Order` uses BranchScope and relations to customer, branch, delivery user, order items, transaction, coupon, and dining table. Its related `OrderItem` model has no global tenant/branch scope. Tenant enforcement must validate the entire order relationship graph, not only the parent order query.
- `Item` and its category/tax/variation/extra/addon/offer relationships are not explicitly tenant-scoped in the inspected model. Catalog tenant ownership must propagate through all dependent records and media; an item from one restaurant must not be attachable to another restaurant's order.
- `Transaction` has no tenant field/scope and belongs to an order. `KioskMachine` carries branch/user IDs but no tenant context; machine credentials and branch association must be validated inside the tenant.
- `SettingMenu`, `Analytic`, and `AnalyticSection` have no explicit tenant ownership in the inspected models. Decide whether menu/navigation definitions are platform-global or tenant-configurable; analytic dashboards/data must not leak across restaurants.
- The inspected `Notification` model is polymorphic by model type/ID only. Message/history, OTP, device tokens, and notifications require ownership through the intended user/tenant context; global phone/token lookup is not safe for restaurant-specific identities.

### Migration and rollout implications

1. Tenant columns and constraints must be introduced in additive, backward-compatible stages; do not add non-null constraints before deterministic backfill.
2. Build a table-by-table ownership matrix before migration: tenant-owned, branch-owned (within tenant), platform-global, or explicitly shared reference data.
3. For existing rows, derive tenant #1 ownership from verified parent relationships and known installation data; do not infer tenant from branch zero or blindly copy IDs.
4. Add tenant-aware unique constraints for customer identifiers (email/phone/username as appropriate) only after duplicate analysis; same email/phone must be reusable in different tenants.
5. Validate composite relationship integrity across order->user/branch, order item->order/item/branch, transaction->order, kiosk->branch/user, and media->owner before cutover.
6. Inspect the actual production migration history, deployed Spatie permission config/schema, database engine/version/collation, queue/cache drivers, and storage disks from a safe environment before selecting exact DDL and migration strategy.

This is a targeted review of selected core models/migrations, not a complete schema/relationship audit. No application code, migration, or runtime data was changed.


## 19. Remaining core relationships, runtime configuration defaults, and M0 boundary

### Catalog and customer relationship graph

- `Address` belongs to `User` but has no tenant field/scope. It must be authorized by both tenant and authenticated customer; route-bound address IDs must not bypass ownership checks.
- `ItemCategory` has no tenant field/scope and owns items; `Tax` has no tenant field/scope and is referenced by items. Categories, taxes, items, and their media must be owned by the same restaurant. Existing global catalog behavior must be classified before migration.
- `ItemVariation`, `ItemExtra`, and `ItemAddon` point to items (and in the variation case an item attribute). Add-on item references must be constrained to the same tenant as the parent item. Variations/extras must not be independently attached across tenants.
- `Coupon`, `Offer`, and `OfferItem` are not explicitly tenant-owned in the inspected models. Coupon redemption, per-user limits, offer-item membership, and coupon/order pivots must be scoped to the order tenant.
- `DiningTable` has BranchScope and branch_id; `FrontendDiningTable` maps the same table without BranchScope. This difference is important: frontend/table-token routes need explicit tenant and branch validation rather than assuming the dashboard scope applies.
- These relationships reinforce that tenant ownership should be established at the restaurant boundary, while the existing branch relationship remains an operational filter within that tenant.

### Configuration defaults observed in source

- `config/database.php` defaults to MySQL, utf8mb4, strict mode, and a configurable collation (default utf8mb4_unicode_ci). This describes application defaults only; it does not establish the live server version, SQL mode, collation, or storage engine.
- `config/cache.php` defaults to the file cache store. `config/queue.php` defaults to the synchronous queue driver; database/Redis/SQS and other drivers are available. The checked-in `.env.example` also specifies file cache and sync queue. Actual production drivers remain unknown until the deployed environment is inspected.
- `config/filesystems.php` defaults to the local disk; public and S3 disks are configured. `.env.example` specifies local filesystem and `MEDIA_DISK=public`. Actual production storage and media disk remain unverified.
- `config/auth.php` defines web/session and Sanctum guards using the same User model/provider. No separate platform Super Admin provider/guard is present in the inspected config; a distinct platform identity/control plane will need explicit design.
- `MultiTenantModelTrait::bootMultiTenantModelTrait()` contains an empty authenticated/non-console branch; it currently adds no tenant filter. The trait name must not be mistaken for an implemented tenancy boundary.
- `ApiKeyMiddleware` validates one shared `VITE_API_KEY` header. It authenticates neither a restaurant tenant nor a specific mobile app installation.
- `bootstrap/app.php` registers API/web middleware aliases and Sanctum broadcast auth, but no tenant-context middleware is registered in the inspected bootstrap configuration.
- No `.github/workflows` directory was present at the inspected repository paths. CI workflows are therefore a planned M9 deliverable, not an existing verification gate.
- The repository contains Laravel feature/unit test directories, but the existence of tests alone is not evidence that tenant isolation, tenant-scoped identity, or migration safety tests currently exist. Test coverage needs targeted review and new tests after implementation.

### Provisional ownership matrix (source-based; validate against full application behavior)

| Data family | Provisional ownership | Required boundary |
|---|---|---|
| Restaurant profile, branches, operational settings | Tenant-owned; branches remain children/locations | Tenant -> branch validation; preserve branch selection |
| Staff and customers | Tenant-owned identities | Tenant-scoped credentials, roles, tokens, profile, address, balance |
| Catalog, category, tax, variation, extra, addon, offer, coupon | Tenant-owned | All references and pivots same tenant |
| Orders, order items, order addresses, transactions, dining tables | Tenant-owned, with branch association where applicable | Validate complete parent/child graph and branch membership |
| Payment gateway credentials/options | Tenant-owned secrets; provider definitions may be platform defaults | Never expose credentials cross-tenant; separate defaults from secrets |
| Theme/logo/media and user profile media | Owner's tenant | Validate polymorphic owner and tenant before serving/mutating |
| Roles and role assignments | Tenant-owned roles; platform roles separate | Confirm deployed Spatie teams schema before implementation |
| SaaS plans, entitlements, subscriptions, tenant domains, Super Admin | Platform-global | Platform-only authorization and audit trail |
| Shared language/currency/reference data, if any | Candidate platform-global or tenant-overridable | Explicit policy per table/key; do not assume global by current query shape |
| Analytics, notification templates, messages, subscribers, AI agents/history | Undetermined until feature behavior reviewed | Classify owner and retention before migration; default to no cross-tenant sharing |

### M0 completion boundary

M0 can be closed for repository discovery when the source inventory, ownership matrix, trusted tenant-resolution design, customer/branch rules, migration/backfill plan, mobile build/API contract, UI/UX constraints, and security test plan are documented and reviewed. Production-only evidence (live schema/config, verified backup restore, DNS/TLS/domain ownership, real app signing/store access, and production-like data reconciliation) must remain explicit rollout prerequisites and must not be represented as repository-audit completion.

No source code, schema, migration, runtime configuration, production database, or customer data was changed during this discovery pass.


## 20. API route surface and test-readiness review

### Route topology findings

- `routes/api.php` contains 871 source lines and approximately 49.7 KB of route declarations/imports. The top-level groups include auth, profile, admin, frontend, and table APIs.
- The auth group uses installed + shared API key + localization middleware; Sanctum is applied to selected authenticated actions. Signup, guest signup, login, social login, forgot-password, and kiosk login are public API surfaces and need tenant context before identity lookup/creation.
- The profile group explicitly uses Sanctum, but the admin group declaration itself uses installed + shared API key + localization and does not show a group-level Sanctum middleware. Some nested groups add Sanctum (for example message and transaction); the remaining admin route/controller authorization must be exhaustively verified. Do not assume every admin route is protected simply because it is under an admin prefix.
- The frontend group is public by default behind installed + shared API key + localization. Address, order, message, device-token, and delivery-boy-order subgroups add Sanctum. Public branch, settings, catalog, offers, coupon checks, pages, sliders, time slots, and social-login configuration still need tenant context independent of user authentication.
- The table group is public behind installed + shared API key + localization. Dining table and order endpoints require a trusted tenant/table/branch context; a shared API key is not a restaurant identity.
- Web payment callback routes are under the central web host and use route-bound payment gateway/order identifiers. Callback handling must resolve the order's tenant safely from a trusted persisted payment context, verify gateway signature/reference, and never trust a tenant identifier supplied only by callback input.
- Private broadcast channel authorization currently checks only that the authenticated user's ID equals the channel ID. It does not explicitly check tenant membership or active tenant context.
- `routes/console.php` contains only Laravel's sample inspire command. This is source evidence for this route file only, not proof that production has no cron entries, supervisor workers, container schedules, or package-managed tasks.

### Test readiness

- The checked-in Feature test suite contains only the default root-success smoke test. The Unit suite contains only a trivial true assertion. No tenant-isolation, authorization, migration, customer identity, branch-regression, payment approval, domain resolution, or mobile API contract tests were found in the inspected test files.
- `phpunit.xml` configures an in-memory SQLite test database, array cache/session, synchronous queue, and null broadcasting. This is useful for isolated automated tests but does not validate MySQL-specific DDL, production collation/unique-index behavior, Redis/file/S3 integration, or real asynchronous queue execution.
- Composer scripts provide `composer test` -> Laravel artisan test, and `composer setup` runs install, key generation, migrations, npm install, and Vite build. The web package has Vite build/dev scripts; no web CI workflow was found at inspected workflow paths.
- The repository's test baseline is insufficient to certify the planned SaaS security boundary. M1 must add tenant-isolation and legacy branch-regression tests before any tenant-enforcement rollout; M0 should record this gap as a release-blocking prerequisite.

### Route review priorities for implementation

1. Add trusted tenant resolution before public API model lookup, customer authentication, route binding, or controller execution.
2. Audit every admin route's effective auth/role/permission middleware and enforce tenant membership at controller/policy/service boundaries.
3. Keep public storefront/table endpoints tenant-resolved by trusted host/app identity; never infer tenant from branch ID, a client-provided arbitrary ID, or the shared API key.
4. Bind Sanctum tokens and device tokens to one tenant; enforce tenant context on profile, customer address, order, delivery, and message operations.
5. Validate tenant ownership on every route-bound model and nested relation, including payment callbacks and table QR flows.
6. Add negative tests for guessed IDs, cross-tenant tokens, same email/phone in two tenants, cross-tenant catalog/coupon references, branch mismatch, background notification fanout, exports, and media access.

This is a route/test-readiness review, not a runtime route:list, middleware execution, penetration test, or exhaustive controller-by-controller authorization proof. No application code or runtime data was changed.


## 21. Flutter API identity, release configuration, and transport review

### API configuration findings

- Customer and delivery API-list files hardcode the same demo FoodKing host and the same license/API-key-like value. Kiosk hardcodes a different Cloud Bistro-branded host and a different value. This is material configuration drift: three apps do not currently share one centrally governed tenant/API configuration contract.
- Mobile API clients send a shared `x-api-key` value for public and authenticated requests. It is embedded in distributable client source/binaries and must be treated as extractable, not as a secret or tenant authorization. It cannot prove which restaurant installation is making a request.
- API clients persist bearer tokens locally, but inspected request headers do not send tenant identity or tenant-scoped app-installation identity. Customer/delivery/kiosk currently depend on one static base URL each; no per-restaurant build-time tenant configuration mechanism was observed in these API-list files.
- Customer and delivery client source sets use different API-list filename casing (`api-list.dart`); kiosk uses `api_list.dart`. Preserve existing paths/imports during any shared configuration refactor.
- Customer API configuration hardcodes a Google Maps key in Dart and Android manifest; delivery hardcodes the same Maps key in Android manifest. These are public client keys and need provider-side application/API restrictions, quota controls, and rotation policy. No key values are reproduced here.

### Transport/security findings

- Customer, delivery, and kiosk `Server` classes set `HttpClient.badCertificateCallback` to accept every certificate in several request methods. This disables normal certificate validation for those paths and exposes login/session/API traffic to interception on hostile networks. Remove the bypass and require valid TLS before production; add tests that invalid certificates are rejected.
- The apps create an `HttpClient` with the permissive callback but call top-level `package:http` methods rather than injecting that client into requests in the inspected code. The callback may therefore not govern actual request transport consistently. Regardless, the explicit permissive callback is unsafe and must not be retained; validate actual runtime transport behavior when fixing it.
- Multipart uploads also send the static API key and bearer token; customer/kiosk multipart code manually sets `Content-Type: multipart/form-data`. Confirm boundary handling and tenant ownership on upload endpoints during implementation.

### Build and release configuration findings

- Android `applicationId` values and iOS bundle IDs currently identify FoodKing customer, delivery, and kiosk packages. These are published app identities and should not be changed casually: tenant-specific distribution needs a deliberate identifier strategy that avoids collisions and preserves upgrade paths for existing installs.
- Android Gradle files define one default configuration and one release signing configuration loaded from local `key.properties`; no product flavors or tenant build variants were found in inspected build files. Actual keystore availability and signing ownership cannot be verified from repository source.
- Customer and delivery iOS projects include existing Apple development team identifiers and fixed bundle identifiers; kiosk uses automatic signing and its fixed bundle identifier. This is configuration evidence only, not proof that certificates, profiles, App Store Connect access, or release rights are valid.
- Initial discovery found customer and delivery display names using FoodKing while kiosk already displayed Cloud Bistro Kiosk. M7 now sets the customer and delivery display names to Cloud Bistro Customer and Cloud Bistro Delivery; kiosk remains Cloud Bistro Kiosk. Android application IDs, iOS bundle identifiers, and signing configuration remain unchanged.
- Customer and delivery include Firebase Android configuration files; customer includes an iOS Firebase plist, while the delivery iOS plist was not found at the inspected conventional path. Kiosk configures Firebase differently through Dart options. Verify each tenant's Firebase project, APNs credentials, package/bundle registrations, and push routing before per-tenant releases. Firebase client config is not a substitute for server authorization.
- Flutter launcher icon/splash settings reference each app's local asset paths. Tenant branding must be generated as build inputs and must not overwrite source artwork or break current app identity.

### Recommended mobile contract

1. Each branded build receives a non-secret immutable tenant/app-installation identifier and environment-specific central API origin through build-time configuration; no tenant secrets are embedded in the binary.
2. The server validates that app identity is active and maps it to exactly one tenant and allowed app type (customer, delivery, kiosk). A client-supplied tenant slug alone is not trusted.
3. Authentication issues tokens bound server-side to tenant, user, and role/app type. Replaying a token against another tenant or app type is rejected.
4. Customer identity remains restaurant-specific. The same email/phone can be registered independently in each tenant, and customer data/tokens cannot cross restaurant boundaries.
5. The app may send tenant/app identity on every request for routing, but the server validates it against registered app configuration and token; an arbitrary header must never switch an authenticated session to another tenant.
6. Keep API host central as agreed; subdomain/custom-domain resolution applies to storefront routing, while mobile app builds identify their tenant through the registered app identity contract.
7. Preserve current package/bundle IDs for existing tenant #1 builds unless an explicit store migration/parallel-app decision is approved. New restaurant builds need unique identifiers and independent signing/release records.
8. Remove certificate-validation bypasses, restrict public Maps/Firebase keys by app identity and API scope, rotate exposed credentials where appropriate, and keep server secrets exclusively server-side.

This section is based on source configuration, not successful mobile builds, TLS interception tests, signing validation, Firebase delivery tests, or app-store account verification. No mobile source, configuration, credentials, or release artifacts were changed.



## 22. Installer, first-tenant preservation, payment entry points, and seeded credentials

### Installer and destructive migration behavior

- The installer is exposed through public `/install` routes until the `storage/installed` marker exists. The middleware redirects installed instances, but this is a filesystem marker, not a SaaS tenant lifecycle or administrative authorization boundary.
- `InstallerService::databaseSetup()` writes the submitted database connection values, runs `migrate:fresh --force`, and then runs `db:seed --force`. `migrate:fresh` drops all existing tables before rebuilding them. This installer path is therefore destructive and cannot be used to convert the current live restaurant into tenant #1 or to onboard additional restaurants into the shared SaaS database.
- `InstallerService::licenseCodeChecker()` currently returns a successful result directly rather than validating against a licensing service. The installer stores the submitted value as `VITE_API_KEY`; the shared API-key middleware later compares requests against that single environment value. This is not a reliable licensing, tenant registration, or app-installation identity mechanism.
- `finalStore()` is a GET route that writes the installed marker, creates the storage symlink, changes environment values, and clears caches. Side-effecting setup should not be treated as a safe repeatable read operation.
- `DatabaseSeeder` seeds global menus, roles/permissions, company/site/theme and integration settings, branches, users, catalog, orders, transactions, notifications, and other operational sample records. `UserTableSeeder` creates a predictable default administrator and customer credentials; demo mode creates further sample identities and records. Running these seeders against a live tenant database risks injecting default/demo accounts and duplicate operational data unless seeders are redesigned to be idempotent and tenant-aware.
- The branch and user seeders create sample operational branches/users, but the current installer seeds from an empty schema. They do not provide a deterministic, safe mapping of an already-running production installation to tenant #1.

**Non-negotiable migration rule:** preserve the existing database and uploaded assets. Tenant #1 conversion must use a separately designed additive migration/backfill against a verified backup/restore copy. Do not run the installer, `migrate:fresh`, or the current full `DatabaseSeeder` on the existing production database as part of SaaS conversion.

### Web payment routes and callback context

- The web payment routes accept route-bound `Order` and `PaymentGateway` models and are registered under `installed`, without an explicit customer authentication or tenant middleware in the route group.
- The payment page loads enabled gateways, company/theme settings, currency, and the order's customer balance using installation-wide settings/model lookups. In SaaS, the order, gateway configuration, company/theme settings, and currency must all resolve inside the order's tenant.
- Payment submission delegates to a gateway class selected from the submitted `paymentMethod`; success/fail/cancel handlers delegate using the route-bound gateway slug and order. Each gateway implementation must be reviewed for signature verification, amount/currency/reference matching, idempotency, and trusted tenant resolution. A route ID or callback payload alone is not proof of tenant ownership or payment authenticity.
- Bootstrap globally exempts several gateway callback URL patterns from CSRF. That may be required by provider callbacks, but each exempt endpoint must independently enforce provider signature/authenticity and replay protection. Keep exemptions as narrow as provider requirements allow.
- Payment callback routing currently has no demonstrated persisted tenant/payment-attempt context. Implementation should persist tenant, order, gateway account/config version, amount, currency, and provider reference when creating a payment attempt; callbacks should resolve from that record and validate the expected provider account before changing order/transaction state.

### Seeded integration credentials and repository hygiene

- The payment gateway data seeder contains numerous provider test/demo credential values in source. They appear in a seeder intended to populate gateway options; no live credential status can be inferred from source.
- Treat all committed integration values as public. Never copy these values into tenant production settings. Verify whether any were ever reused outside sandbox; revoke/rotate any real credential that was reused or exposed. New tenant gateway credentials must be encrypted at rest, masked in UI/logs, scoped to a tenant, and excluded from exports/backups shared with other tenants unless protected appropriately.
- The repository audit did not inspect deployed environment files or provider dashboards; it cannot determine whether production secrets are safe or whether callback signatures are currently configured correctly.

### M0 implications

1. Create a separate, non-destructive tenant #1 conversion path; explicitly prohibit installer `migrate:fresh` and demo seeders on existing installations.
2. Design tenant-aware, idempotent platform/tenant seeders with safe defaults and no predictable production passwords.
3. Separate platform installation/bootstrap/license concepts from tenant onboarding and per-app registration.
4. Make payment attempts and gateway credentials tenant-bound; test callback signature, replay, wrong-tenant order, wrong amount/currency, duplicate callback, and disabled gateway cases.
5. Add operational safeguards and an explicit production deployment checklist before any live migration.

This is a targeted source review of installer, seeder, web payment route/controller, and middleware behavior. No installer was run; no database, credentials, application source, or runtime data was changed.


## 23. Browser payment access, installer middleware, and API gate verification

### Browser payment surface

- `routes/web.php` exposes payment page, payment submission, gateway success/fail/cancel, and successful-result routes under only the `installed` middleware. No explicit customer authentication, signed-order URL, payment-attempt token, or tenant middleware is declared on this route group.
- The payment page accepts a route-bound `Order`, lists enabled `PaymentGateway` records globally, reads company/theme settings globally, and resolves currency from the global site settings. It uses the order's related customer balance. This creates both a tenant-context gap and an order-discovery/authorization concern: an order identifier alone must not grant access to payment details or allow payment submission.
- The payment POST accepts a gateway name from request input, checks gateway status, dynamically instantiates a gateway request class, validates gateway-specific fields, and delegates payment using the route-bound order. Validate that the selected gateway is enabled for that tenant, the order is payable and belongs to that tenant, the amount/currency are server-derived, and the payment attempt is bound to the intended customer/order/gateway.
- Success/fail/cancel routes accept both a slug-bound gateway and an order model, then delegate directly to gateway-specific handlers. The source route/controller does not itself demonstrate callback signature verification, replay protection, idempotency, expected amount/currency validation, or a persisted payment-attempt-to-tenant binding. These may exist in individual gateway implementations, which require provider-by-provider review; do not assume they are present or absent based only on this controller.
- The successful-result page also resolves an order by route ID and checks whether it has a transaction, without a demonstrated signed receipt token or ownership check. A completed order's receipt/details must not be exposed by guessing an ID.
- The route group allows GET and POST for success/fail/cancel callbacks. The global CSRF exception list includes selected provider paths. Keep provider-specific callback handling separate from browser return URLs: browser returns are not proof of payment, and server-to-server webhook authenticity must be verified.

### Installer and API middleware confirmation

- The `installed` middleware checks only whether `storage/installed` exists; if not, it redirects to `/install`. It does not verify a platform installation record, tenant lifecycle, installer lock integrity, or SaaS provisioning state.
- The `apiKey` middleware checks only whether the request's `x-api-key` equals the single `VITE_API_KEY` environment value, returning HTTP 400 otherwise. This confirms it is a shared installation-wide gate, not tenant authentication, app registration, customer authorization, or a durable license check.
- Laravel bootstrap appends a common 120-per-minute throttle to both web and API middleware groups. This is a generic per-request baseline, not a provider-specific webhook replay/idempotency control, login/OTP abuse policy, or tenant-aware rate limit. Sensitive endpoints need purpose-specific throttling and abuse controls.
- The API middleware group is registered centrally in Laravel bootstrap. Tenant resolution must be introduced in the correct middleware order so it runs before API controller model resolution/authentication wherever required; a middleware added after Sanctum or route model binding would be too late for identity lookups and route-bound objects.

### Required payment and access design

1. Use unguessable, expiring payment/receipt capabilities or authenticated customer ownership for browser payment pages; never rely on an auto-increment order ID as authorization.
2. Persist a payment-attempt record containing tenant, order, gateway account/config identity, amount, currency, expected provider reference, state, and expiry.
3. Verify provider signatures and callback source according to each gateway's documented protocol; validate amount/currency/order/reference; make processing idempotent and replay-safe.
4. Resolve order, gateway credentials, settings, currency, customer balance, transaction, and receipt under one trusted tenant context.
5. Distinguish browser redirect/return from provider webhook confirmation. A browser GET must never independently mark an order paid.
6. Add targeted throttles for login, OTP, guest signup, payment initiation, and callbacks; add tenant-aware limits where abuse isolation requires it.
7. Test guessed order IDs, cross-tenant payment links, disabled/foreign gateway selection, forged callbacks, duplicate callbacks, mismatched amount/currency, expired payment attempts, and receipt access.

This review confirms route/controller and middleware structure only. Individual gateway implementations, live callback settings, provider dashboards, deployed middleware order, and runtime behavior remain to be verified. No application source or runtime data was changed.


## 24. Payment-provider adapters and AI/integration ownership (targeted source review)

### Payment gateway configuration ownership

- `PaymentGatewayService::list()` loads the installation-wide gateway catalogue and options. Its update path finds `GatewayOption` by option key alone, writes the value, and updates a `PaymentGateway` by model ID. `AiAgentService` uses the same global option-key update pattern for AI provider options.
- Gateway adapter constructors load credentials through global `PaymentGateway::where(slug...)` and related `gatewayOptions`; they do not receive a tenant-owned gateway-account identifier in the inspected code. Currency is also loaded through installation-wide site settings.
- Payment gateway definitions may remain platform-provided defaults/catalogue entries, but enabled state, merchant credentials, webhook secrets, mode, currency policy, and provider account references must be tenant-owned. A tenant must never be able to read, overwrite, or initiate a payment with another tenant's provider credentials.
- Gateway settings forms validate field presence/types; their `authorize()` methods return true. Authorization must therefore be enforced by the protected controller/policy/middleware path, and settings writes must be scoped to the active tenant rather than relying on request validation.

### Adapter behavior observed in representative providers

- Stripe creates a charge from the supplied token and order total, stores a temporary capture token keyed to order ID, and later marks the order paid when the token row matches the route-bound order. The inspected success path does not visibly re-fetch the provider charge to compare the settled amount/currency/order reference before recording payment.
- PayPal creates an order using the global configured account and order total, then captures the browser-returned token. The inspected completion path checks provider status is `COMPLETED`, but does not visibly compare returned purchase-unit amount/currency and merchant account against a persisted tenant payment attempt.
- Razorpay fetches/captures the supplied payment ID using the global key/secret and requested order total; the later success path marks the route-bound order paid from the returned token. The inspected completion path does not visibly validate a persisted tenant-bound payment attempt or compare provider payment/order/merchant/amount/currency before recording it.
- SSLCommerz builds a hosted payment request from global credentials and order data. Its inspected success method checks for a returned `bank_tran_id` and then records payment; no provider validation/signature verification or transaction amount/currency reconciliation is visible in that adapter method.
- These observations describe the inspected adapter code only. Provider SDK behavior, upstream middleware, provider dashboard settings, and any external callback verification are not proven absent; every enabled adapter still needs provider-specific tests and a complete implementation review.

**Required payment architecture:** create a persisted payment-attempt record before redirect/capture, containing tenant, order, tenant-owned gateway account, expected amount/currency, provider reference, state, expiry, and idempotency key. Provider callbacks must authenticate with provider-specific signature/verification APIs and reconcile all expected fields before a single atomic state transition. Browser return URLs are navigation only, not proof of payment. Keep credentials encrypted, masked, tenant-scoped, and out of logs/exports.

### AI and notification integration ownership

- `AiAgentService` reads the global AI agent catalogue and updates `GatewayOption` by option key; `AiUsageService` selects the default agent from the global `site` settings group. AI provider credentials/configuration and enabled/default agent selection therefore need explicit platform-default versus tenant-override policy.
- `AiChatHistoryService` filters history by authenticated `user_id` and default agent, but the inspected `AiChatHistory` model/migration has no tenant key. User-scoping is not sufficient unless customer/staff identity is guaranteed tenant-bound and every history lookup/update validates the user and tenant. AI prompts, responses, attachments, usage and retention must not be shared across restaurants by default.
- `NotificationService` reads/writes the global notification settings group and stores a Firebase service-account file in a media collection on the polymorphic settings record. FCM credentials, sender configuration, templates and push delivery configuration must be tenant-owned or explicitly platform-managed; tenant-specific Firebase projects/credentials must not leak across recipients.
- Existing media ownership is polymorphic. A tenant-owned service-account file must be retrieved only through its tenant-owned setting owner, and its storage/download URL must not expose another tenant's secret file.

### M0 implications

1. Extend the ownership matrix to include payment gateway accounts/options, AI provider accounts/defaults/chat history/usage, and notification provider credentials/templates.
2. Separate platform gateway/provider definitions from tenant-owned connection instances and secrets.
3. Add negative tests for tenant A credentials/options/history/notification files being unreadable and unusable by tenant B.
4. Review every enabled payment adapter individually; representative adapter inspection is not a substitute for provider-specific verification.
5. Keep this as design and security work for M1/M5/M6; no provider, AI, notification, schema, or application code was changed in this pass.

This remains a targeted source review. No payment was initiated, no external provider was contacted, and no production credentials or runtime settings were accessed.


## 25. SMS, mail, Firebase, and social-login integration ownership

### SMS gateways

- `SmsGatewayService` lists SMS gateway definitions/options and updates `GatewayOption` by option key alone; gateway status is updated by model ID. The inspected service does not carry a tenant owner/account context.
- `SmsManagerService` dynamically instantiates a provider adapter by class name and delegates sending. Tenant context and provider credentials are not explicit parameters in this service contract.
- SMS provider definitions can be platform catalogue entries, but sender IDs, account credentials, templates, OTP provider selection, and delivery configuration need tenant ownership or a deliberate platform-managed policy. OTP verification must remain tenant-bound regardless of provider.

### Mail configuration

- `MailService::list()` reads the global `mail` settings group. `update()` stores settings and writes SMTP host, port, username, password, encryption and from-address/name into the application `.env`, then clears optimization caches.
- This is inherently installation-wide runtime configuration; it cannot safely represent separate SMTP accounts/from-identities for independent restaurants. Do not write tenant SMTP credentials into the shared `.env`.
- M5/M6 design must decide whether Cloud Bistro sends all tenant mail through a platform-managed transport with tenant-specific sender identity, or supports tenant-owned SMTP transports. In either case, credentials must be encrypted, tenant-scoped, masked, and selected from trusted tenant context at send time. Queue workers must receive or securely reload the tenant context.

### Firebase / push notifications

- `FirebaseService::sendNotification()` reads the global notification settings group to select a Firebase project and obtains an access token from the media-backed service-account JSON file.
- `getAccessToken()` resolves the first settings row with the service-account key and builds a local storage path from its public media URL. The inspected path does not pass a tenant owner into either settings lookup or media resolution.
- A shared Firebase project may be an explicit platform choice, but per-tenant projects/service accounts and device-token fan-out must be supported without cross-tenant credential selection. Service-account JSON should not be exposed through public URLs; store it in private storage/secret storage and resolve it through a tenant-owned record.

### Social login

- `SocialLoginSetupService` lists provider definitions and updates `GatewayOption` by option key alone, matching the global configuration pattern used by payment and SMS services.
- Social provider client IDs/secrets, callback configuration, enabled state and account-linking policy must be tenant-aware where restaurants configure their own provider accounts. OAuth state/nonce and callback resolution must bind to the initiating tenant and must not allow an identity issued for Restaurant A to sign into Restaurant B.
- This is separate from the already identified customer identity rule: email/phone may be reused in another restaurant, but the customer account and tokens remain separate.

### M0 design consequences

1. Inventory every integration provider and classify provider catalogue/definitions (platform) separately from credentials, sender identity, templates, callbacks, files and tenant enablement (tenant-owned).
2. Remove the architectural assumption that integration credentials can be stored in shared `.env` or global option keys.
3. Use tenant-aware service contracts and queue payloads for mail, SMS, push, OTP and social callbacks; fail closed when tenant context is absent.
4. Store service-account/private key files outside public media URLs and validate tenant ownership before use.
5. Add negative tests proving that tenant A cannot read/use tenant B's SMTP, SMS, Firebase or OAuth credentials, templates, device tokens or callback state.

This is a targeted repository source review. It does not verify the live SMTP provider, SMS vendor, Firebase project permissions, OAuth console settings, queue workers or deployed secret storage. No credentials, environment files, provider settings or application code were changed.


## 26. Tenant resolution, cache, queue, and file-storage infrastructure

### Trusted request/tenant resolution

- `bootstrap/app.php` registers the existing middleware aliases and appends a generic 120/minute throttle to web and API groups. No dedicated tenant-resolution middleware is registered in the inspected bootstrap.
- The API gate remains `ApiKeyMiddleware`, which compares the request's `x-api-key` to one installation-wide `VITE_API_KEY`. This is not a tenant resolver, app registration identity, or customer authorization mechanism.
- Tenant resolution must be based on a trusted platform mapping: verified platform subdomain/custom domain for web storefronts, or a registered non-secret app-installation identity for branded mobile builds. A client-supplied tenant ID/header alone must never switch a session or authorize cross-tenant access.
- Resolve tenant and lifecycle state before tenant-owned authentication, route-model binding, settings/catalog lookup, payment/order access, and callback processing. Keep platform Super Admin routes on a separate control-plane authorization path.
- Existing central payment routes currently sit under `installed` only; tenant/payment-attempt resolution must be integrated without trusting an arbitrary host or callback-supplied tenant field.

### Cache and locks

- `config/cache.php` defaults to the file store; database, Redis, Memcached, DynamoDB and other stores are available. The configured cache prefix is application-wide (derived from APP_NAME unless overridden), not tenant-specific.
- Any tenant-owned cache entry must include a stable tenant namespace, including settings, permissions/roles, catalog, branch context, dashboards, rate-limit buckets, OTP/session-related state, payment state, and feature entitlements. Shared platform catalogue/cache entries must be explicitly classified as platform-global.
- Cache locks and idempotency keys must also include tenant plus operation/resource identity. Never rely on a tenant ID supplied by an untrusted request when composing a key.
- Review direct Cache facade usage and package-level caches before implementation; clearing one tenant's cache must not flush unrelated tenants unless an intentional platform-wide invalidation is requested.

### Queues, events and workers

- `config/queue.php` defaults to `sync`; database, Redis, SQS and other drivers are configured as options. The source config does not prove which driver or worker process is active in production.
- Queue payloads/events must carry a stable tenant reference or reload tenant context from a securely tenant-scoped persisted record. Jobs must establish and clear tenant context for every execution, including retries, failures, batch jobs and long-lived workers.
- Fail closed when tenant context is absent for tenant-owned work. Prevent context leaking from one job to the next in long-lived workers. Include tenant namespace in unique-job keys, locks, batches and notification fan-out.
- Payment, mail, SMS, push, AI and export jobs must re-resolve recipient/resource/provider credentials under the same tenant and re-check authorization at execution time; a serialized model ID alone is insufficient.
- Verify production queue driver, worker/supervisor/container command, retry/timeout policy, failed-job handling, scheduler/cron and package-dispatched jobs during deployment review.

### File and media storage

- `config/filesystems.php` defaults to local storage; the public disk maps to a shared `/storage` URL and S3 is available. Deployed disk/bucket/CDN configuration is unknown from repository source.
- Spatie media ownership is polymorphic and does not itself prove tenant authorization. Resolve each media owner through a tenant-scoped model before serving, replacing, deleting, converting or attaching media.
- Restaurant logos and intended public menu imagery may be public by policy; identity documents, payment evidence, Firebase service-account JSON, OAuth/private keys, exports and other sensitive files must use private storage and short-lived authorized delivery, not public media URLs.
- Use tenant-aware storage prefixes/ownership metadata and verify generated conversions, thumbnails, temporary URLs, CDN caches, backups and deletion behavior. Do not break existing tenant #1 media URLs during migration; define a compatibility/backfill strategy first.
- A tenant prefix is organization, not authorization: every read/write/download must still validate the active tenant and owning record.

### M0 design decisions and verification

1. Adopt one trusted tenant-context contract for web domains, mobile app installations, APIs, callbacks, queued work and platform control-plane access.
2. Define cache key/lock namespace conventions and a tenant-aware rate-limit policy.
3. Define queue context propagation, cleanup, retry and fail-closed behavior for long-lived workers.
4. Classify media as public tenant content, private tenant content, or platform-private secret; define storage paths and authorized delivery.
5. Add negative isolation tests for cache collisions, cross-tenant job execution, notification fan-out, private file access, guessed media URLs and tenant-context absence.
6. Verify deployed cache/queue/storage/CDN/worker/cron configuration and rehearse migration of existing media before rollout; these cannot be confirmed from source alone.

This is a targeted source/configuration review. It does not inspect deployed infrastructure, live DNS/TLS, worker processes, object-storage policies, CDN behavior or production cache contents. No application code, environment values, storage objects, database or runtime configuration was changed.


## 27. Consolidated tenant ownership matrix and tenant #1 conversion blueprint

### Confirmed schema implications from migration review

The checked-in migration directory contains the legacy restaurant schema and later operational additions. The following are direct source observations:

- `users` has nullable email/phone, a non-null username, password/auth/device fields, and `branch_id` defaulting to zero. The base migration does not declare tenant ownership or tenant-scoped uniqueness for email/phone/username.
- `branches` is a separate operational-location table with contact/address/location/status fields and no tenant owner. It must become a child of a restaurant tenant, not be replaced by the tenant concept.
- `orders` references user and branch; `order_items` references order, branch and item. Neither has tenant ownership. Existing branch IDs and order relationships must remain intact.
- `items` references category and tax. Categories, taxes and catalog items have no tenant owner in the inspected base migrations. Item variations/extras/addons and offer-item relationships also need ownership consistency.
- `addresses` belongs to a user; `order_addresses` snapshots an order/user address. `order_coupons` references order/user and stores a coupon ID without a declared FK. All must resolve to the same tenant as the owning order/user.
- `transactions.order_id` is an unsigned ID without a declared FK in its base migration. Reconcile orphan transactions before adding constraints or changing query assumptions.
- `settings` uses a nullable polymorphic owner plus group/key/payload; `media` uses polymorphic model ownership. Neither base table has an explicit tenant key. Preserve existing morph owner IDs/types and backfill owner tenant carefully.
- `gateway_options` stores polymorphic model ID/type plus option/value. It has no tenant column or unique constraint by tenant/provider/option in the inspected migration. Treat provider definitions separately from tenant-owned account options/secrets.
- `ai_chat_histories` references user and AI agent but has no tenant key; user identity must be tenant-bound and history must be scoped to that tenant.
- `otps` is keyed/indexed by phone with no tenant key. OTP lookup, expiry, attempt limits and consumption must include tenant identity; the same phone may register independently in multiple restaurants.
- `kiosk_machines` references user and branch, with machine credentials, but has no tenant owner. Validate machine/user/branch all resolve to the same tenant.
- The permission migration conditionally includes Spatie team columns based on configuration at migration time. Production permission schema/config must be inspected before selecting the final tenant-role strategy; do not assume teams are enabled.
- Social login provider definitions and other integration catalogues are currently global-shaped. Provider definitions may remain platform catalogue entries, while credentials, enablement, callbacks and account links need tenant policy.

### Target ownership matrix

| Domain | Ownership target | Key rule |
|---|---|---|
| Restaurant tenant, domains, app registrations, packages, subscriptions, billing approvals, platform Super Admin | Platform control plane | Never infer from branch or customer account |
| Restaurant profile, theme, operational settings, feature overrides, branches | Tenant | Branches remain tenant child locations |
| Customers, staff, restaurant roles, devices, addresses, OTPs, Sanctum tokens | Tenant | Same email/phone can exist independently in different tenants |
| Catalog, categories, taxes, variations, extras, addon links, offers, coupons, pages, sliders, time slots | Tenant | Every referenced catalog record must belong to same tenant |
| Orders, order items, order addresses, dining tables, transactions, payment attempts | Tenant | Branch association remains an additional operational constraint |
| Payment/SMS/mail/Firebase/OAuth/AI provider connections and secrets | Tenant or explicitly approved platform-managed service | Definitions/catalogue can be global; credentials and active account selection cannot be implicitly global |
| Media, exports, notification campaigns, messages, AI history/usage | Tenant by owner | Public visibility is a separate policy from tenant ownership |
| Language/currency/reference catalogues | Platform catalogue with optional tenant overrides | Define override/fallback behavior before coding |
| Analytics, audit logs, notification templates, subscribers, AI agents | Explicit classification required | Default to tenant isolation; platform-wide only by deliberate policy |

### Proposed additive schema direction (design, not implementation)

1. Create a platform-owned `tenants` table with stable immutable ID, slug, lifecycle/status, plan/entitlement reference and timestamps. Do not overload `branches`.
2. Create platform-owned `tenant_domains` with normalized host, verification/ownership state, primary/canonical flags, TLS readiness and tenant FK. Enforce global host uniqueness after duplicate/conflict checks.
3. Create `tenant_app_installations` for registered mobile app identities (tenant, app type, immutable installation/build identity, status, allowed API audience/version). It must not store a reusable secret in shipped app code. The server validates registration and then issues tenant-bound user tokens.
4. Add nullable `tenant_id` to every tenant-owned root table and to security-sensitive dependent tables where explicit scoping materially improves safety (including users, branches, catalog roots, orders, order items, addresses, coupons/offers, transactions, settings owner records as appropriate, OTPs, kiosk machines, AI histories, notifications/campaigns and provider account records). Use composite constraints or service-level validation to guarantee parent-child tenant consistency; do not assume a copied tenant_id makes a mismatched foreign reference safe.
5. Add tenant-aware unique constraints only after normalized duplicate analysis. Customer email/phone are not globally unique; enforce the agreed tenant-local identity policy. Decide how nullable/empty email/phone, username, soft-deleted users, guest accounts and case/phone normalization behave before writing indexes.
6. Keep platform Super Admin identity in a separate control-plane model/table/guard and permission namespace. Do not automatically convert legacy user ID 1 into Super Admin; preserve it as the existing restaurant administrator until a separately approved account transition is designed.
7. Choose tenant-scoped role implementation only after inspecting the deployed Spatie teams schema/config. Platform permissions and tenant roles must not share an implicit global namespace.
8. For polymorphic settings/media, preserve model_type/model_id compatibility and add explicit tenant ownership metadata or enforce owner resolution through a tenant-scoped owner model. Never trust morph IDs alone.
9. Keep branch_id as branch_id. Tenant context is resolved first; branch selection/BranchScope then operates within the active tenant. Audit the existing ungrouped OR condition in BranchScope before rollout, but preserve its intended branch-zero semantics with regression tests.

### Safe existing-restaurant conversion sequence

**Phase A — preflight and immutable snapshot**

- Confirm production database engine/version, SQL mode, collation, table engines, schema drift and applied migration history.
- Take a consistent database backup and media/object-storage snapshot; rehearse restore into an isolated staging copy and compare row counts, checksums and representative customer/order/media records.
- Inventory duplicate/null identity values, orphan references, invalid branch links, dangling polymorphic owners, duplicate host candidates, and transaction/order inconsistencies. Do not mutate production during discovery.

**Phase B — additive platform foundation**

- Deploy platform tenant/domain/app-installation tables and additive nullable tenant columns/indexes only; no destructive rename/drop and no rewrite of branch IDs.
- Create one tenant record for the existing restaurant (tenant #1) with an explicit migration ledger entry tying the new tenant ID to the source installation and migration version.
- Backfill branches to tenant #1; backfill users including branch_id=0 identities to tenant #1; then backfill catalog, settings, media owners, orders/order items, addresses, coupons/offers, transactions, payment/provider options, notifications, kiosk and other tenant-owned rows using verified relationships and explicit orphan handling.
- Do not infer tenant ownership from branch_id alone. Branchless rows and polymorphic/global settings need a reviewed mapping rule. Quarantine ambiguous/orphan rows for manual reconciliation; never silently assign them to a different tenant.

**Phase C — validation and compatibility**

- Compare before/after row counts and relationship checks; verify every tenant-owned row has exactly one owner and every foreign relation resolves within the same tenant.
- Run legacy branch regression tests for branch_id=0, active/default branch, POS, table orders, delivery, KDS, kiosk and branch-specific reports.
- Run negative tenant-isolation tests across login/token, addresses, orders, catalog, payment callbacks, roles, cache, jobs, notifications, media, exports and mobile app identities.
- Preserve existing tenant #1 web routes, app package/bundle IDs, API behavior where safe, media URLs and customer credentials. Any breaking mobile identity/store migration requires a separate explicit release plan.

**Phase D — enforce and roll out**

- Only after backfill validation, enable trusted tenant resolution and tenant-scoped reads/writes, then enforce non-null tenant ownership and composite uniqueness/FKs in separately staged migrations.
- Roll out behind reversible feature flags/dual-read validation where practical. Monitor tenant mismatch, orphan, cross-tenant denial and background-job failures; keep rollback and restore rehearsed.
- Never run the current installer `migrate:fresh` or full demo/default `DatabaseSeeder` against the existing production database. Do not treat this blueprint as an executable migration script.

### M0 sign-off boundary

This section consolidates a repository-derived design, not a production migration approval. Exact DDL, index order, foreign keys, backfill SQL, lock/downtime strategy and rollback scripts require a restored production-like database and verified deployed schema. M0 repository discovery can be considered ready for architecture review once remaining source inventory and this blueprint are reviewed; production backup/restore, live schema/config, domains/TLS, provider consoles, queue/storage and mobile signing checks remain explicit rollout gates.

No application source, migrations, schema, credentials, database records or media were changed in this audit.


## 28. Test coverage, CI readiness, and M0 exit criteria

### Repository test surface

- The checked-in Laravel test tree currently contains only `tests/Feature/ExampleTest.php` and `tests/Unit/ExampleTest.php` (plus the base TestCase). The feature test is the default application-root smoke test; the unit test is a trivial assertion. No tenant-isolation or SaaS lifecycle tests are present in the inspected tree.
- The earlier-reviewed `phpunit.xml` uses in-memory SQLite, array cache/session, sync queue and null broadcast. This is useful for fast tests but does not validate production MySQL DDL/index/collation behavior, Redis cache/locks, asynchronous queue context, object storage/CDN or provider callbacks.
- The repository has no `.github` directory at the default branch root (GitHub contents lookup returned not found), and no Actions workflow files were found in the inspected paths. CI must be introduced as an explicit M9 deliverable; this is not evidence that GitHub Actions is disabled at organization/account level or that external CI does not exist.
- The only checked-in app console command found in `web/app/Console/Commands` is `FreshOrderSeed`. This does not establish the absence of deployment cron, Supervisor/systemd workers, container schedules or package-managed tasks.

### Required test layers before tenant enforcement

1. **Tenant resolution:** verified subdomain/custom domain mapping, unknown/unverified host rejection, canonical host behavior, tenant suspended/disabled behavior, trusted mobile app registration, spoofed tenant-header rejection and tenant context cleanup.
2. **Identity:** same email/phone in two tenants creates independent customer records; login, guest conversion, OTP, password reset, social login, Sanctum tokens and device tokens cannot cross tenants.
3. **Authorization/data:** cross-tenant address/order/catalog/coupon/branch/kiosk/media/role/payment/report/export IDs are denied; route binding, nested relationships and bulk actions remain tenant-scoped.
4. **Branch regression:** branch_id=0, active/default branch, branch manager/admin visibility, POS, table ordering, delivery assignment, KDS, kiosk and existing branch reports retain current semantics inside one tenant.
5. **Financial workflows:** tenant-specific gateway credentials, signed provider callbacks, amount/currency/reference checks, idempotency/replay, payment return/receipt access, refunds/cashback and transaction exports.
6. **Async and cache:** tenant cache namespaces/locks/rate limits, queued event context, retry/failure/batch behavior, worker context cleanup, tenant notification fan-out, scheduled tasks and tenant-specific mail/SMS/push/AI credentials.
7. **Migration safety:** additive migration from a restored MySQL backup, backfill idempotency, row-count/checksum reconciliation, orphan quarantine, media preservation, rollback and repeat-run safety.
8. **Mobile release:** app-installation identity validation, token tenant binding, strict TLS, upload boundaries, package/bundle ID continuity, Firebase/APNs registration and tenant-branded build verification.

### CI and test-environment strategy

- Keep fast SQLite unit/feature tests for business rules where supported, but add a MySQL service job matching the supported production major version for migrations, indexes, constraints and integration tests.
- Add static checks and build gates for Laravel/PHP, frontend assets, and all three Flutter projects. Pin toolchain versions and avoid exposing signing credentials or provider secrets in CI logs/artifacts.
- Add integration suites for Redis/queue and storage adapters where those services are selected for production; use isolated tenant fixtures and assert no cross-tenant side effects.
- Run a migration rehearsal against a disposable production-like snapshot, never against production from a generic CI job. Keep destructive installer/seeder paths excluded from production deployment workflows.
- Require a tenant-isolation regression suite before enabling tenant-scoped middleware or non-null tenant constraints; include negative assertions, not only happy-path tenant reads.

### M0 exit decision

**Repository discovery status: architecture and risk inventory substantially documented; not yet implementation-ready sign-off.** The major boundaries and tenant #1 migration sequence are recorded, but exact source inventory, runtime route/middleware behavior, all provider adapters, every controller/model query, all media/storage paths and all production configuration cannot be proven from the targeted static review alone. The next step is a final gap sweep and an explicit M0 review checklist, not starting M1 silently.

M0 can be marked repository-complete only after the user reviews and approves the documented architecture/ownership/migration blueprint and the remaining source-level gaps are either inspected or explicitly accepted as implementation-time verification tasks. Live backup/restore, production schema/config, domains/TLS, provider dashboards, storage/CDN/queue operations and mobile signing/store access remain rollout prerequisites outside repository-only discovery.

No tests were executed in a local runtime during this source review. No app code, test files, CI workflows, migrations, database records, credentials or runtime configuration were changed.


## 29. Final targeted service-level review: payments, AI history, provider settings

### Payment gateway configuration and credentials

- `PaymentGatewayService::list()` loads all PaymentGateway records and their GatewayOption records without tenant ownership constraints.
- `PaymentGatewayService::update()` looks up a GatewayOption by option key alone, updates its value, then resolves a PaymentGateway from the option's polymorphic model ID. The inspected service does not scope the option or gateway to a tenant or explicitly validate the polymorphic model type before updating.
- `PaymentGateway` and `GatewayOption` models have no tenant ownership/scope in the inspected definitions. Gateway options use polymorphic `model_type/model_id`; provider definitions and merchant account credentials need distinct ownership policy.
- The admin controller dynamically selects a validation request class from client-provided `payment_type`; ensure the type is allow-listed and cannot select arbitrary classes. Controller permissions exist for settings updates, but tenant ownership remains a separate requirement.
- `PaymentService::payment()` selects a transaction by order_id and marks the supplied Order paid; `cashBack()` creates a cashback transaction and updates the order customer's balance via User::find. Both require the order, transaction, user and gateway account to be verified in one tenant, with payment attempt idempotency and provider verification handled before state mutation.

### AI agents and conversation history

- `AiController` selects the default AI agent from the installation-wide `site` settings group and resolves it with AiAgent::find. The inspected controller has no tenant-qualified agent lookup.
- `AiChatHistory` stores user_id, ai_agent_id, message and response, with no tenant field/scope in the model reviewed. The controller accepts route-bound AiChatHistory for response generation and delegates listing/update to AiChatHistoryService. The service implementation still requires direct inspection, but route-bound history must be checked against authenticated user and active tenant before read/update.
- AI agent provider configuration, prompts, usage limits, chat history, conversation exports and API credentials must be tenant-owned or explicitly platform-managed. A shared platform provider key may be used only under a deliberate metering/billing policy; one restaurant must not read another restaurant's history, prompt or usage.

### Mail, SMS, social login, push and common settings

- `SettingService::list()` merges company, site, theme, OTP, social_media, order_setup, notification and cookies groups from the global Settings facade, with no tenant argument/context in the inspected service.
- Admin MailController, SmsGatewayController, SocialLoginSetupController and PushNotificationController delegate to services whose records/configuration need tenant scoping. The controllers' permission checks do not establish tenant ownership.
- Existing mail service was previously found to write SMTP values into the application environment. That model cannot safely represent independent tenant SMTP settings; use tenant-owned encrypted credentials and tenant-aware transport selection rather than mutating global .env at runtime.
- Firebase service-account files, push images, OAuth client secrets, SMS credentials and SMTP passwords must be encrypted/private, masked in UI/logs and resolved only for the active tenant. Push fan-out must filter recipients by tenant first, then apply existing branch/role/user targeting rules.

### Additional implementation gates

1. Split provider catalogue from tenant merchant accounts and tenant-specific enabled/status/configuration. Tenant-qualified list/update APIs must validate model type, provider identity and ownership.
2. Use an allow-list for dynamic adapter/request class selection; never concatenate untrusted request values into arbitrary class names.
3. Bind payment attempts to tenant, order, gateway account, amount, currency, provider reference and idempotent state transition; only verified provider events can mark paid.
4. Scope AI agents, history, usage and prompts; verify owner and tenant for every route-bound history ID and every async completion.
5. Classify each Settings key as platform-global, tenant profile/branding, tenant secret or operational tenant setting; provide explicit tenant context to reads/writes and prevent secret leakage through settings endpoints.
6. Test tenant A cannot list/update tenant B gateway options, mail/SMS/social/Firebase credentials, AI agent/history/usage, notification campaigns or recipients.

This is a targeted service/model/controller review, not an exhaustive inspection of every provider adapter, gateway webhook, service implementation or runtime authorization path. No code, credentials, database or runtime settings were changed.


## 30. Service implementation review: concrete cross-tenant access paths

### Confirmed AI conversation ownership gap

- `AiChatHistoryService::list()` filters by authenticated user and the globally configured default AI agent, but not tenant or tenant-owned agent.
- `store()` records the authenticated user and globally configured agent, with no tenant binding.
- `update(AiChatHistory $history, ...)` writes the response to the supplied model without checking that its user_id matches the authenticated user or that its agent belongs to the active tenant. The controller accepts route-bound history IDs. This is a concrete object-level authorization gap to close before SaaS exposure.
- `AiUsageService` and `AiController` resolve the default agent from global site settings and AiAgent::find. Agent identity/configuration and usage need tenant policy and explicit context.

### Confirmed notification fan-out gap

- `PushNotificationService::store()` creates a campaign from request role/user/branch values, then for the all-recipient path loads every user with web/mobile device tokens. Role and individual-user paths also query users without an explicit tenant predicate in the service.
- The service's list/show/destroy methods do not add an explicit tenant constraint. The controller uses route-bound PushNotification models; permission middleware is not tenant ownership.
- Before sending, validate the campaign owner, selected branch, role and user all belong to the active tenant; select recipients within that tenant, then preserve existing branch/role targeting semantics. Campaign media and export must follow the same owner boundary.

### Confirmed tenant-global provider configuration patterns

- `MailService::list()` reads the global Settings mail group. `update()` writes that group and mutates global `.env` SMTP values, then clears application optimization caches. This cannot support independent tenant mail accounts safely.
- `SmsGatewayService` and `SocialLoginSetupService` list provider definitions/options and update GatewayOption by option name alone, then resolve a provider by model ID. No tenant qualification or polymorphic model-type verification appears in these service methods.
- `AiAgentService` follows the same GatewayOption-by-option update pattern and globally lists agents with gateway options. Provider/agent options need explicit owner type, provider ID and tenant validation.

### Confirmed customer address and order safeguards

- `AddressService::list()` filters by authenticated user, and `store()` assigns that user. But `update()` and `destroy()` accept a route-bound Address and mutate/delete it without checking its user_id against the authenticated user. Tenant scope alone is insufficient: address ownership must also be enforced.
- `FrontendOrderService::myOrder()` filters by authenticated user. Its store path creates the order for that user but loads all Items and Taxes without explicit tenant constraints, trusts client-provided item/branch/price/discount/variation/extra/total fields when constructing OrderItems, and resolves address by global ID. This reinforces the need to recalculate price and validate every referenced item, branch, variation, extra, tax, coupon and address against the trusted tenant and customer.
- `TransactionController` uses service-backed list/export; both must share the same tenant-scoped query, not rely on UI permissions or branch filtering.
- `RoleController` uses route-bound Role records for show/update/delete. Tenant roles need team/tenant ownership enforcement and platform roles must be inaccessible to restaurant administrators.

### Priority implementation order

1. Establish trusted tenant context before route model binding, authentication lookups and all service queries.
2. Close object-level ownership gaps for AI history, customer addresses, orders, push campaigns, roles, transactions and payment attempts.
3. Replace global provider settings with tenant-owned encrypted accounts and scoped service APIs.
4. Make notification recipient selection tenant-first and preserve branch behavior second.
5. Rebuild checkout server-side from tenant-owned catalog and pricing; never trust client totals or IDs without same-tenant validation.
6. Add cross-tenant negative tests for each concrete path above before enabling shared-database multi-tenancy.

This section records direct service-level source findings. It does not claim all routes, adapters, model observers or runtime middleware were exhaustively executed. No application code or data was changed.


## 31. Staff, branch and catalog service-layer ownership audit

Direct service review covered `AdministratorService`, `EmployeeService`, `ChefService`, `UserService`, `BranchService`, `RoleService`, `PermissionService`, `ItemService`, `ItemCategoryService`, `TaxService`, `ItemVariationService`, `ItemExtraService`, `ItemAddonService`, `CouponService`, `OfferService`, and `OfferItemService`.

### Staff and branch ownership

- Administrator, employee, chef and general user list methods query the shared `users` table and depend in part on the existing `User` model's branch scope. That scope is not tenant isolation; branch-zero users remain visible by design and must be retained within the resolved tenant.
- Staff creation assigns a request-provided `branch_id` and role but does not independently prove that the branch and role belong to the active tenant. Staff update can move a user to a request-provided branch without a same-tenant ownership check.
- Administrator, employee and chef update/show/delete/password/image methods accept route-bound `User` objects. Role checks distinguish role types but do not establish that the target user belongs to the current tenant. Tenant-scoped route binding/policies are required before service execution.
- `AdministratorService::destroy()` contains a special global user-ID-1 protection. Do not silently reinterpret this legacy record as platform Super Admin; preserve tenant #1 administrator semantics until the platform identity migration is explicitly designed.
- `BranchService` list/show/update/delete and service-area lookup query branches without tenant ownership. Store accepts validated branch fields, but tenant assignment must be derived from trusted context, never request input. The default-branch setting check is currently global through `Settings::group('site')`; it must become tenant-aware while preserving the current default-branch deletion rule.
- Branch zone lookup currently scans all active branches with configured zones. Under SaaS it must first restrict candidates to the resolved tenant, otherwise a storefront can resolve another restaurant's service area.
- Existing branch selection and branch_id=0 behavior are intentional compatibility constraints. Tenant filtering must be applied before the existing branch rules, and staff branch assignment must validate the selected branch belongs to that tenant.

### Roles and permissions

- `RoleService::list()` reads all roles; create/update/delete/show are not tenant-qualified. The built-in role protection compares role IDs against an array of role constants, so role identity and tenant ownership need an explicit design rather than relying on IDs alone.
- `PermissionService::permission()` loads every permission and joins role permissions by role ID; update syncs permissions from global permission IDs. This is incompatible with a simple tenant-owned role model unless platform permissions and tenant-assignable permissions are explicitly separated.
- Implement tenant role ownership (or verified Spatie teams) and separate platform roles. Validate the role's tenant/team and guard before assignment or mutation; never allow a tenant administrator to attach platform permissions or roles. Confirm the deployed Spatie teams configuration/schema before choosing the implementation.

### Catalog and promotion relationships

- `ItemService::list()` and `simpleList()` query all items and eager-load category/tax/offer relationships without tenant predicates. Create/update accepts validated item fields; variation updates inside item update use `ItemVariation::where('id', ...)` directly, without proving the variation belongs to the item being edited. Item show loads nested addons, extras, variations and translations.
- `ItemCategoryService` and `TaxService` list/show/update/delete operate on global tables. Category sorting updates each supplied category ID globally. Item/category/tax ownership must be tenant-scoped, and item.category_id/item.tax_id must reference records owned by the same tenant.
- `ItemVariationService`, `ItemExtraService`, and `ItemAddonService` use parent item IDs for several nested operations, which is a useful existing relationship check, but the parent item itself must be tenant-scoped. Variation records also reference item attributes; both the item and attribute must belong to the same tenant. Addon references to the addon item must be validated as same-tenant catalog records.
- `CouponService` list/create/update/delete/show and date-wise listing operate globally. Coupon checking finds a coupon by code globally and counts `OrderCoupon` usage by user/coupon IDs without an explicit tenant predicate. Coupon code uniqueness and usage limits must be tenant-local; coupon, customer, order and order-coupon references must all resolve within one tenant.
- `OfferService` list/active/date-wise lookup and CRUD are global. `OfferItemService` scopes list by offer ID and checks offer-item parent on delete, but store searches the first offer item for a supplied item ID globally and accepts the item reference without validating that item belongs to the same tenant as the offer. Enforce same-tenant offer-item/item relationships and calculate date-overlap conflicts within that tenant.
- These findings reinforce a consistent implementation rule: validate the complete relationship chain (tenant -> catalog parent -> child/association -> referenced catalog entity), not just the top-level numeric ID. Route model binding and nested URL structure alone are not authorization.

### Required M1 controls

1. Resolve trusted tenant context before staff, branch, role, catalog, coupon and offer route binding or service calls.
2. Apply tenant ownership to staff CRUD and validate every assigned branch and role; preserve branch-zero and current role behavior.
3. Scope branch lists, default-branch settings and service-area polygon searches to the active tenant.
4. Separate platform roles/permissions from tenant roles/permissions; verify production Spatie teams configuration first.
5. Scope all catalog and promotion queries/writes, including sort, translations, media, nested variation/extra/addon records and offer-item associations.
6. Enforce same-tenant foreign-reference validation and tenant-local uniqueness for catalog slugs, coupon codes and other business keys after duplicate analysis.
7. Add negative tests for cross-tenant staff IDs, branch IDs, role IDs, item/category/tax IDs, variation/attribute IDs, coupon codes and offer/item associations; retain branch workflow regression tests.

This is a source-level service audit, not proof that every controller/request rule or production database constraint has been executed. No application code, schema, runtime configuration or business data was changed.


## 32. API route authentication and authorization audit

Direct review of `web/routes/api.php`, `bootstrap/app.php`, `ApiKeyMiddleware`, `AdminController`, and representative admin controllers confirms a critical route-boundary issue.

### Confirmed findings

- The entire `/api/admin` group is registered with only `installed`, `apiKey`, and `localization`. It does not apply `auth:sanctum` at the group level.
- Most admin subgroups inherit that middleware only. Explicit Sanctum authentication appears only on the admin `message` and `transaction` subgroups in the reviewed route file.
- The shared `ApiKeyMiddleware` accepts a single value from `env('VITE_API_KEY')`. This identifies an application integration secret, not an authenticated user, restaurant tenant, staff role or permission. The key is also embedded in mobile app clients and therefore cannot be treated as a confidential authorization credential.
- `AdminController::__construct()` is empty; it does not add authentication or authorization middleware.
- Some controllers implement Laravel's controller middleware contract and attach Spatie permission middleware to selected actions (for example DashboardController and EmployeeController). Other controllers/actions do not declare equivalent controller middleware (for example DefaultAccessController). These selective permission checks do not establish a universal authenticated-admin boundary.
- Admin route groups include sensitive read/write surfaces for company/site/mail/payment/SMS/social-login settings, branches, staff, customers and addresses, catalog, orders, payments, push notifications, AI settings/history, exports and reports. A global API key alone must not authorize these operations.
- The `/api/frontend` group is also public by design, with Sanctum only on selected nested customer actions. That is acceptable only after a trusted tenant/storefront identity is resolved on every public route; it must not be confused with an administrative API.
- The `/api/table` group is likewise public behind the shared API key and needs a validated tenant + registered table/branch context. A table token or QR identifier must not allow cross-tenant lookup.
- The refresh-token route is outside the auth group in the route file; its controller must be checked for explicit token ownership and tenant binding before it is retained in the new contract.

### Security interpretation

This is not merely a missing tenant filter. The current route declarations do not provide a universal authenticated staff identity for the admin API. Controller-level permission middleware may reject unauthenticated calls on some actions, but the route surface is inconsistent and the API key itself is not user authentication. Do not expose this structure as a SaaS administrative API or assume that a valid mobile API key makes a request authorized.

### Required M1/M2 controls

1. Add a universal authenticated staff boundary to the admin API before any controller or route-model binding; explicitly separate public storefront, table, customer-auth and platform Super Admin route groups.
2. Require a tenant-bound staff identity for restaurant admin requests. Resolve tenant and validate membership before querying route-bound models or services.
3. Enforce per-action permissions consistently, including read/list/export/show and all write actions. Preserve the existing permission names and dashboard UI behavior while correcting backend enforcement.
4. Create a separate Super Admin guard/identity and platform-only route group; never grant platform access by virtue of restaurant admin role or shared API key.
5. Keep the shared app key only as a secondary application/client gate if still required. Replace it as a trust anchor with registered app/tenant identity and user/session authentication; never accept a client-supplied tenant header as authorization.
6. Add route-matrix tests proving anonymous requests cannot access admin data or mutate state, staff cannot cross tenants, staff without the relevant permission are denied, and platform routes reject restaurant identities.
7. Audit every exception and explicitly documented public endpoint, including installer, refresh token, payment callbacks, frontend, table, broadcasts and health checks.

No route or middleware code was changed. This is a source-confirmed finding; no live HTTP penetration test or production deployment configuration was performed.


## 33. Public endpoint, payment, table, token and installer boundary audit

Direct review covered `routes/web.php`, relevant `routes/api.php` groups, `PaymentController`, `RefreshTokenController`, `Table\OrderController`, `Table\DiningTableController`, `TableOrderRequest`, `InstallerController`, `InstallerService`, `routes/channels.php` and `OrderService`.

### Payment browser routes

- Payment routes are under only the `installed` middleware. Payment page, payment submission, success/fail/cancel callbacks and successful-result page bind `Order` and/or `PaymentGateway` by ordinary route model binding; no tenant context or signed payment-attempt token is visible in these route declarations.
- `PaymentController::index()` loads enabled gateways, company/theme settings and currency globally, then renders a payment page for the route-bound order. It does not establish that the order belongs to the current tenant or that the visitor is authorized to pay for it.
- `payment()` selects a gateway implementation using request `paymentMethod`, checks gateway status and validates gateway-specific rules, but the reviewed controller does not itself validate order tenant, amount/currency, payment-attempt ownership, or idempotency.
- `success()`, `fail()` and `cancel()` dispatch to a gateway adapter using route-bound gateway/order. The callback must be verified by provider signature/state and bound to a persisted payment attempt; URL reachability or a browser redirect is not evidence of successful payment.
- `successful()` renders a success view when the order has any transaction. It does not itself prove that the transaction is verified, settled, belongs to the order's tenant, or matches the expected amount/currency.
- Required design: tenant-scoped gateway account/config; persisted payment attempt with tenant, order, gateway, amount, currency, provider reference, state and idempotency key; verified provider callback; replay protection; exact order/attempt matching; server-calculated amount; signed/opaque customer return receipt. Never expose raw sequential order IDs as payment authorization.

### Public table ordering

- `/api/table` routes are public behind the shared API key. Table category/table lookup and order show/store do not declare customer authentication or a tenant/table capability middleware.
- `TableOrderRequest::authorize()` returns true. Its validation requires numeric `dining_table_id`, `customer_id`, `branch_id`, subtotal, total and order type, but numeric validation does not prove ownership. It accepts client-provided monetary values and item JSON; optional coupon/address references are also not tenant-bound by these rules.
- `Table\OrderController::show()` returns a route-bound `FrontendOrder` directly without a tenant/table token authorization check in the controller.
- `DiningTableController::show()` similarly returns a route-bound table model; table model scope differences were identified earlier. Slug or numeric ID alone must not serve as a cross-tenant access credential.
- `OrderService::tableOrderStore()` must be reviewed/rewritten around a trusted tenant + registered table/branch capability. Derive branch from the verified table, validate any customer/address/coupon/catalog references within that tenant, recalculate all line prices/taxes/discounts/totals server-side, and ensure order show/status/token endpoints require the appropriate opaque table/order capability.
- Preserve guest/table ordering UX and current branch workflows; security must be added without turning a public table flow into an ordinary customer login requirement.

### Token refresh and device identity

- `/api/refresh-token` is outside the auth group and uses only `installed` middleware. `RefreshTokenController` accepts a submitted token, calls `PersonalAccessToken::findToken()`, reads its tokenable user and issues a new Sanctum token.
- The controller does not explicitly validate that the token is valid for the current tenant/app installation, check user status/tenant membership, apply refresh-specific throttling, or revoke/rotate the old token. Token lookup failure handling also assumes a tokenable result before dereference.
- The token refresh contract must bind the refresh credential to one tenant, user and registered app installation, enforce expiry/revocation/rotation/reuse detection, and avoid allowing a token issued by one restaurant app to authenticate in another.
- Device-token endpoints are Sanctum-protected but their service writes must bind the device token to the authenticated user and tenant, app type and installation. Logout/account deletion must revoke only the intended tenant-bound credentials.

### Installer and installation marker

- Installer routes are web-session routes without a separate setup secret, deployment-only allowlist or explicit maintenance gate. The controller redirects away when `storage/installed` exists, but that marker is a filesystem flag, not a cryptographic or deployment authorization boundary.
- `final-store` is a GET route that invokes `InstallerService::finalSetup()`, writes/updates the installed marker, forces the storage symlink, changes environment values and clears caches. State-changing finalization must not be a GET endpoint.
- `InstallerService::databaseSetup()` writes submitted database credentials into environment configuration and runs `migrate:fresh --force` followed by `db:seed --force`. This is destructive and must never be reachable against an existing SaaS production database. Prior tenant #1 migration safety findings remain in force.
- `licenseCodeChecker()` returns success unconditionally in source. The installer-stored license key is not proof of tenant registration or authorization.
- Production deployment should disable/remove installer routes and deployment credentials after installation, require explicit one-time setup authorization if a controlled recovery installer is retained, use POST + CSRF + one-time nonce for finalization, and categorically block destructive fresh migration/seeding against a non-empty production database.

### Broadcast channel

- The only reviewed private channel is `App.Models.User.{id}`, authorized by equality between authenticated user ID and requested channel ID. It does not check tenant membership or channel resource ownership.
- User ID equality is useful for a user's private channel but does not authorize tenant-wide order, kitchen, branch or admin events. Future tenant channels must check authenticated tenant membership and the event/resource tenant. Event payloads must not leak cross-tenant order or customer data.

### Required M1/M2 controls

1. Add trusted tenant resolution to payment, table, refresh-token and device-token paths before route-model lookup or service execution.
2. Implement persisted, signed/verified, idempotent payment attempts and provider callback verification; never trust browser redirects or a transaction's mere existence.
3. Give public table flows a tenant-bound table capability; derive branch from the verified table and recalculate checkout server-side.
4. Implement tenant/app-bound token refresh rotation, revocation, expiry and reuse detection; preserve per-restaurant customer identity isolation.
5. Remove installer from normal production routing; harden any controlled recovery installer and prohibit destructive installer migrations/seeds on existing databases.
6. Define tenant-aware broadcast channel authorization and event payload boundaries.
7. Add tests for cross-tenant order/payment IDs, invalid/replayed callbacks, altered table/customer/branch/item/coupon IDs and totals, cross-tenant token refresh, installer re-entry and broadcast membership.

This is a source review, not an executed payment penetration test, provider sandbox verification, installer deployment test or broadcast runtime test. No application code or production configuration was changed.


## 34. File storage, import/export, cache and operational command audit

Direct review covered filesystem/cache configuration, item and category importers, representative exports, upload controllers, device-token storage, console routes/commands and application bootstrap.

### Uploads, media and filesystem

- The configured public disk maps to `storage/app/public` and is exposed through the public `/storage` symbolic link. The local disk uses `storage/app/private`; S3 is configured as an optional disk. The active production disk and bucket policy are environment-dependent and cannot be confirmed from source.
- Existing media-library records are polymorphic and lack an explicit tenant column (recorded earlier). Public-disk media and generated conversion URLs can be globally reachable if stored there; tenant metadata alone is not access control. Classify each collection as public branding/menu imagery or private customer/staff/provider documents, and use private storage + short-lived signed access for sensitive content.
- Every upload path must validate MIME/content, size, extension, ownership and tenant; never trust a client filename or model ID. Storage keys should be tenant-prefixed and opaque, and deletion/replacement must verify the owning tenant before touching a media record or object.
- The repository includes a service-account JSON under `public/file`. This is a high-risk location if it contains a real credential: verify the committed file contents and rotate/revoke if genuine; remove it from public web root and history where required. Treat service account credentials as tenant/provider secrets, not downloadable assets.
- Production object-store bucket policy, CDN behavior, backups, lifecycle, encryption and cross-tenant access cannot be verified from repository configuration alone.

### Imports and exports

- `ItemImport` resolves categories by a global fuzzy name match and tax by global tax-rate lookup, then creates an item. Its uniqueness validation is global. It does not carry a tenant context or prove the matched category/tax belongs to the importing tenant.
- `ItemCategoryImport` creates categories with global uniqueness and no tenant context.
- Representative `OrderExport`, `ItemExport` and `TransactionExport` delegate to services previously found to lack a tenant predicate. Export classes do not independently constrain the dataset. A download endpoint must be protected by authenticated tenant membership and export permission, with tenant scope applied before filtering/aggregation.
- Import endpoints must bind the import to the authenticated tenant, validate all referenced rows within that tenant, enforce tenant-local uniqueness, cap file size/row count, validate actual file type and content, and report rejected rows without leaking other tenants' data. Import processing should be transactional or have explicit partial-failure semantics.
- Export generation should not rely on a route/controller permission check alone; enforce tenant scope in the query/service and avoid placing private exports in public storage. If exports become asynchronous, persist tenant and requesting actor context in the job and re-authorize at download.

### Cache, sessions and locks

- Cache config defaults to the file store; database, Redis, DynamoDB and other stores are available. Cache prefix is derived from APP_NAME unless overridden. In a shared SaaS deployment, application-wide prefixing does not separate tenants.
- Every tenant-derived cache entry, rate-limit bucket, lock, idempotency record and cached query must include tenant identity plus relevant user/resource identity. Platform-global cache entries must be explicitly classified. Avoid caching mutable tenant settings or permission results under global keys.
- Session and Sanctum token storage must retain tenant identity in the authenticated context; do not use host-derived tenant resolution alone after authentication without checking token/app membership.
- Production cache driver, Redis topology, shared cache usage and session backend are environment-dependent and unverified.

### Console commands and scheduler

- `FreshOrderSeed` exposes `seed:fresh-orders`; it disables foreign-key checks, truncates all `order_items` and `orders`, then runs order/KDS seeders. This is destructive and currently has no visible environment/tenant safety guard in the command. It must be removed from production deployment or require an explicit non-production environment and unmistakable confirmation; never run it in a shared production database.
- `routes/console.php` defines only the default `inspire` command. No application schedule is declared in the reviewed console route file; external cron/scheduler deployment still needs verification.
- Queue tables exist, but no dedicated application Jobs directory was found in the inspected tree. Event/listener and package jobs still require tenant context propagation, tenant-scoped retries/failures, and safe behavior when context is missing. Worker concurrency must not leak a previously resolved tenant into the next job.
- Laravel's health route is `/up`; confirm production exposure is intentional and ensure health output reveals no secrets, tenant data or infrastructure credentials.

### Middleware/runtime configuration

- `bootstrap/app.php` appends a general 120-per-minute throttle to web and API middleware groups, but does not define a tenant resolver or tenant-aware rate-limit key in the reviewed bootstrap.
- Broadcast auth uses Sanctum middleware (recorded earlier), but channel callbacks still need tenant membership/resource checks.
- No scheduler configuration, production cache/session/queue driver, worker deployment, bucket policy, CDN rules or production object-store credentials are established by these source files.

### Required controls

1. Create tenant-aware upload/media ownership and collection policies; move service-account/provider secrets out of public web root and rotate any exposed real credentials.
2. Tenant-scope import matching, validation, writes, exports, report queries and download authorization; test that cross-tenant category/tax IDs cannot be imported or exported.
3. Namespace tenant cache keys, locks, rate limits, idempotency keys and permission/settings caches; test two tenants sharing the same logical keys.
4. Guard or remove destructive seed commands from production; add an environment assertion and explicit operator confirmation for any retained maintenance command.
5. Propagate tenant identity into every queued job/event/listener and fail closed if a tenant-required job lacks context.
6. Verify production storage, cache, session, queue, scheduler, cron, CDN, backup and secret-management configuration before rollout.
7. Add tests for private-media authorization, tenant upload isolation, import/export isolation, cache collision, job context cleanup and production command guards.

This is a source/configuration audit only. No upload, export, import, queue, scheduler, cache or production-storage runtime tests were executed; no application code or runtime configuration was changed.


## 35. Final configuration, dependency, test and repository hygiene sweep

Direct review covered `composer.json`, `package.json`, `phpunit.xml`, `.env.example`, auth/Sanctum/CORS/session/queue/database configuration, permission migration, Git tree and ignore rules.

### Authentication and browser-origin configuration

- `config/auth.php` defaults to the Sanctum guard, while the configured guards are session-backed `web` and Sanctum. The user provider is the shared `App\Models\User` model. A separate platform Super Admin provider/guard does not exist in the reviewed config.
- `config/sanctum.php` has `expiration => null`; token lifetime is not globally bounded by this setting. Per-token `expires_at` may still exist, but no universal expiration policy is established here. Tenant/app binding, expiry, revocation and refresh rotation remain required.
- `config/cors.php` allows all origins, methods and headers for API paths. Credentials are disabled in the checked-in config. This broad origin policy should be deliberately reviewed for tenant dashboards, custom domains and any cookie-authenticated SPA paths; public mobile APIs may have different origin requirements. Do not mistake CORS for API authorization.
- Session cookie `secure` is environment-driven and the checked-in example does not set `SESSION_SECURE_COOKIE`. Production must force HTTPS-only cookies, retain HttpOnly, choose an appropriate SameSite policy and explicitly define cookie domain behavior for platform subdomains/custom domains. Shared parent-domain cookies must not accidentally create cross-tenant session assumptions.
- `config/permission.php` is not present in the tracked repository tree, while the permission migration reads resolved package configuration at migration time and conditionally creates team columns. The actual installed package defaults, published config, production resolved values and existing schema must be captured before deciding the role/team migration. Do not assume teams are enabled or disabled.

### Test and runtime parity

- Only `ExampleTest.php` exists in both Feature and Unit test directories. No Cloud Bistro business, auth, API, migration, tenancy, payment, branch or mobile regression tests are present in the tracked test tree.
- `phpunit.xml` uses SQLite in-memory, array cache/session, sync queue, null broadcasting and array mail. This is useful for fast unit tests but cannot certify production MySQL behavior, Redis locks/cache isolation, async queue context, broadcast authorization, mail/provider callbacks or object storage.
- `.env.example` defaults queue to sync, local filesystem, file cache/session, log broadcasting and MySQL. These are example defaults, not proof of deployed runtime configuration. The actual deployment's database/cache/queue/session/broadcast/storage configuration remains unknown.
- Composer requires PHP ^8.2 and Laravel ^12, with many payment/provider SDKs and integrations. Package compatibility, known vulnerabilities and upgrade status have not been assessed by running Composer audit or dependency scanners. Do not infer a clean dependency posture from version constraints alone.
- No `.github/workflows`, Dockerfile, compose deployment, or tracked web-server/deployment recipe was found in the repository tree reviewed. Deployment and CI/CD controls therefore cannot be verified from source.

### Repository hygiene: credential exposure confirmed

- `web/public/file/service-account-file.json` is tracked in Git despite being listed in the root `.gitignore`. The JSON was parsed and contains a Google service-account `private_key`, `private_key_id`, `client_email` and `project_id`. This is a confirmed credential exposure, not merely a filename concern.
- Do not print or copy the key into documentation, logs, tickets or chat. Immediately disable/revoke the exposed key in the provider console, issue a replacement with least privilege, audit provider activity, remove the credential from the public web root and rotate any deployed copies. Coordinate Git-history cleanup and repository secret scanning; history rewriting does not replace revocation.
- `.env.example` is tracked while also matched by the root `.gitignore`; the ignore rule does not untrack it. Keep a deliberate, sanitized example template and ensure no real secrets are ever placed in it.
- The service-account file must be handled as a secret even if its current provider project or permissions appear unused. Verify access logs and every deployment copy before deciding impact.

### M0 exit implications

The source discovery has reached a useful architecture and risk baseline, but M0 is not ready for implementation sign-off until the credential exposure is contained and the remaining repository/deployment facts are explicitly recorded. M0 can close as a source-discovery milestone only after the consolidated design, data ownership matrix, migration/rollback plan, route authorization matrix, test plan and user decisions are reviewed and approved. Production-only evidence remains a separate rollout gate.

This review did not run Composer/NPM security audits, execute tests, inspect live production configuration, query provider audit logs or rotate credentials. No application code or environment configuration was changed.



## 36. Mobile signing material and generated build-artifact exposure

A recursive Git tree review and metadata-only inspection of tracked signing configuration confirmed additional repository-hygiene risks.

### Signing material

- Three Android keystores are tracked: customer, delivery and kiosk app signing files under each app's `key/` directory.
- The customer app's tracked `android/key.properties` contains all four expected signing properties, including non-placeholder values for store/key passwords and alias metadata. Secret values are intentionally not reproduced here.
- The customer app signing keystore and its credential properties are therefore present in the same repository. The delivery and kiosk keystore binaries are also tracked; their corresponding credential handling must be verified independently.
- Treat these files as exposed to every principal with repository/history access. Review repository access and audit history, determine whether these are active Play/App Store signing or upload keys, and use the platform's supported recovery/rotation process. Do not casually replace Android signing keys: Play App Signing enrollment and upload-key reset procedures affect update continuity. Preserve a verified, access-controlled backup and test a release/update path before changing signing configuration.
- Move signing secrets and release keystores to an access-controlled signing service or protected CI secret store. Keep local credential files out of Git and add explicit ignore rules. Secret scanning should cover current files and Git history.

### Generated native build outputs

- The recursive tree contains approximately 2,500 tracked Android CMake/NDK `.cxx` build-tree entries across mobile projects. These are machine-generated, environment-specific build intermediates rather than source inputs.
- Remove generated native build trees and other build outputs from version control after confirming no required source is stored beneath those directories. Add precise ignore rules for Flutter/Gradle/CMake generated outputs and verify clean checkout builds for all three apps.
- Large generated trees inflate repository size, create noisy diffs, risk stale machine-specific paths and make clean reproducible builds harder to reason about.

### CI and release controls

- No `.github/workflows/` files or tracked deployment recipe were found in the recursive repository tree. CI/release automation and deployment hardening are not verifiable from this repository.
- Establish separate CI jobs for Laravel/Vue and each Flutter app, with dependency/security checks, tests, reproducible release builds, signing isolated from ordinary pull-request jobs, artifact retention and protected release approvals.
- Do not expose signing credentials to forked pull requests or untrusted build steps. Keep tenant-specific app configuration and signing identity out of source-controlled defaults.

This is a repository-tree and source-metadata review. No keystore was downloaded or disclosed, no key was revoked or rotated, no build artifacts were removed, and no build/test/security scan was executed. Coordinate key remediation as an urgent security operation before production release.
