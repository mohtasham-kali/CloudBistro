# M3 — Feature packages and manual subscriptions

## Implementation status

The standard package catalogue, manual payment workflow, feature enforcement, platform billing metrics and audited plan assignment are implemented. PR #6 / PR #7 add restaurant-specific custom assignments; CI and browser acceptance are pending. Live bank/Easypaisa verification remains a separate operational check.

## Platform administration

- Super Admin package catalogue: `/platform/billing/packages`
- Manual payment review queue: `/platform/billing/payments`
- Package fields: name, slug, description, price, ISO currency, monthly/yearly billing period, grace days, active/inactive state and sort order.
- Feature entitlements are explicit package-feature records. Initial feature keys are `branches`, `pos`, `online_orders`, `delivery`, `kiosk`, `analytics`, `ai_tools`, and `custom_domain`.
- Existing active tenants are grandfathered into an inactive, unmetered `Legacy / Existing` package during migration so the billing rollout does not unexpectedly remove existing capabilities. New tenants receive no entitlement until a subscription is approved.

## Restaurant dashboard

The existing admin dashboard now includes **Settings → Subscription & Billing**. It calls:
- `GET /api/admin/subscription` — current subscription, latest pending/rejected request, available packages, history and current entitlements.
- `POST /api/admin/subscription/payment-proof` — multipart submission with package, channel, reference, paid date and receipt.
- `GET /api/admin/subscription/payments/{id}/proof` — authorized tenant-admin receipt download.

Only a restaurant Owner or Admin can view or manage billing. The payment amount and currency are taken from the selected package on the server; clients cannot choose or alter the amount.

## Manual payment lifecycle

Supported proof channels are Easypaisa, bank transfer and other/manual. The upload accepts JPG, JPEG, PNG or PDF up to 5 MB and is stored on Laravel's private local disk under a tenant-specific path. Proof paths are hidden from API serialization and downloads require an authorized platform operator or the owning restaurant's Owner/Admin.

Submitting proof creates a pending subscription and pending payment. It does **not** activate the plan. A Super Admin must independently verify the transaction in the relevant merchant/bank channel, then approve or reject it. The workflow does not claim automatic Easypaisa API verification.

Approval is transactionally locked and idempotent: only pending payments can be reviewed. Approval records reviewer/time, snapshots the package entitlements, activates the subscription, sets its start/end/grace dates, updates tenant plan metadata and writes an audit event. A renewal starts after a still-valid current subscription; a legacy no-expiry subscription is replaced at approval time. Rejection requires a reason, leaves the subscription inactive, and permits a fresh submission.

## Entitlement enforcement

- `EnsureTenantFeature` is registered as `tenant.feature:{feature_key}`.
- Server API route groups enforce branch, POS, online-order, delivery, kiosk, analytics and AI feature access, including analytic sections, dashboard/report endpoints, POS categories, table orders, KDS/OSS and table-app ordering.
- Restaurant login menu payloads are filtered recursively by the active subscription so unavailable POS, online-order, table, delivery, kiosk and analytics navigation is hidden. Settings navigation is filtered separately.
- Custom-domain tenant resolution is denied if the active package does not include `custom_domain`.
- Entitlements use the immutable snapshot stored on the approved subscription, so later package edits do not rewrite an existing customer's contracted features.
- Pending, rejected, suspended and expired subscriptions do not grant feature access. A subscription remains eligible during its configured grace period; after that period, entitlement checks deny access.
- The dashboard receives entitlement state to support feature-aware navigation. API middleware remains authoritative even if a client keeps a stale menu or directly calls an endpoint.
- The current repository has two queued media-conversion jobs; they process core tenant-owned media and restore tenant context, not paid subscription features. No scheduled subscription jobs are defined. Expiry is synchronized on entitlement checks and billing-screen reads.

## Operational notes

1. Review and configure packages before accepting payment submissions.
2. Keep `manual_billing_enabled` enabled in platform settings to accept submissions.
3. Ensure the Laravel private local disk is writable and backed up; do not expose payment proof storage through the public storage symlink.
4. Run `php artisan migrate --force` only after a verified database backup and staging rehearsal.
5. Super Admins must verify Easypaisa/bank references independently. This is a manual proof workflow, not a payment gateway callback.
6. Before production rollout, test upload/download authorization across two tenants and verify expired/grace/suspended access on all relevant app and job entry points.

## Current verification gaps

- CI and automated tests are intentionally not run until M3 is complete, per project-owner instruction.
- The new feature screen and API need browser/mobile integration checks.
- Automated tests and browser/mobile integration checks remain unexecuted. The route/navigation inventory has been expanded and regression assertions added, but CI must verify the actual route registry and runtime behavior.
- Private storage permissions, MySQL migration behavior, and cross-tenant proof-download behavior still require automated/staging verification.


## Platform billing operations enhancement (December 2026)

- Platform Settings now include receiving bank name, account title, account number, IBAN, Easypaisa number and restaurant-facing payment instructions. These are platform receiving details, not payment gateway credentials.
- The authenticated restaurant Owner/Admin subscription response exposes those configured receiving details for the payment-proof workflow. Payment proof still requires manual independent bank/merchant verification and Super Admin approval.
- Super Admin overview now calculates monthly expected recurring revenue (monthly plans plus yearly plans normalized to one-twelfth), approved payments received in the current month, pending proof value/count, and subscriptions beyond their configured grace period. Totals are scoped to the platform billing currency to avoid adding unlike currencies.
- Restaurant management provides a Super Admin **Assign plan** override. It creates an active subscription with an immutable feature snapshot, dates/grace period and audit reason. This is explicitly recorded as a manual assignment with `payment_collected=false`; it does not fabricate a payment or receipt. Normal paid upgrades continue through payment proof and approval.
- **Verification still required:** currency aggregation, monthly/yearly calculation, grace-period boundaries, receiving-detail authorization, manual assignment audit and entitlement activation tests, plus browser verification. No live payment provider verification is implied.
- **Verification:** targeted backend tests passed in PR #5 for payment receiving settings, monthly expected/pending totals, manual plan assignment and audit behavior. Browser acceptance and independent live bank/Easypaisa transaction verification remain. This remains a manual proof workflow, not automatic payment collection.


## Restaurant-specific negotiated packages (December 2026)

Super Admin can assign a standard active package as a template and optionally override the package name, negotiated price, ISO currency, billing period, grace period, exact duration and each supported feature entitlement for one restaurant. The assignment stores an immutable per-subscription snapshot of name, price, currency, billing period, grace days and all feature flags; the source catalogue package remains linked for traceability. Editing the global package later does not rewrite an existing tenant's negotiated contract. Custom pricing is included in monthly expected revenue calculations and exposed as effective price/currency in the restaurant subscription response.

Manual assignment is an administrative entitlement grant, not a payment. The platform audit event records the operator's reason and custom package/feature/price snapshot, and does not create a payment record or mark money collected. Normal paid subscriptions still use the existing manual proof and approval lifecycle.

**Verification:** PR #6 adds a regression test for custom name, price, currency, feature overrides, audit trail and no fabricated payment. CI is pending; browser acceptance and two-tenant entitlement isolation remain required before M3 is considered fully accepted.
