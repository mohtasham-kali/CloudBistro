# Cloud Bistro

Cloud Bistro is a multi-tenant restaurant SaaS platform built from a Laravel backend and three Flutter applications.

## Repository structure

| Project | Location | Stack |
|---|---|---|
| Web platform, dashboard and API | `web/` | Laravel 12 / PHP 8.2 |
| Customer application | `customer-app/foodking-customer-app/` | Flutter |
| Delivery application | `delivery-app/foodking-delivery-app/` | Flutter |
| Kiosk application | `kiosk-app/kiosk-app/` | Flutter |

## Brand identity

- `logo.png` — primary Cloud Bistro logo for general and platform branding.
- `app_logo.png` — application icon source.
- Mobile apps use copies of these approved source assets in their local `assets/images/` folders. Generate platform icon sizes with `dart run flutter_launcher_icons`; do not stretch or manually resize the source logo.
- Generate native splash resources with `dart run flutter_native_splash:create`.
- Tenant storefront branding remains tenant-configurable and must not be replaced by the platform logo.

## SaaS architecture

- Shared database with strict tenant/restaurant ownership boundaries.
- Feature-based plans and server-enforced entitlements.
- Manual subscription payments with proof review by Super Admin.
- Platform subdomains and verified custom storefront domains.
- Separate tenant-branded customer, delivery, and kiosk builds from shared app source.
- Convert the existing restaurant and its data into tenant #1 without discarding legacy records.
- Customer identities, profiles, tokens, addresses, and order history are isolated per restaurant. Branches remain locations within a tenant.

The dashboard and API are centrally hosted. Storefronts may use platform subdomains or verified custom domains; API requests carry the trusted tenant identity required by the server.

## Project plan

See [TASKS.md](TASKS.md) for milestone scope, decisions, and acceptance criteria. M0 discovery and migration safety are documented in [M0-DISCOVERY.md](M0-DISCOVERY.md) and [M0-READINESS.md](M0-READINESS.md). M1 implementation sequencing is in [M1-IMPLEMENTATION.md](M1-IMPLEMENTATION.md). Milestone-specific implementation notes are maintained in the corresponding `M*-*.md` documents.

All new dashboard and Super Admin UI must reuse the existing design system. This project is not undergoing an unrelated visual redesign.

## Development and security

Run each application using its own dependencies and environment configuration. Do not commit production credentials, signing keys, private payment proofs, or environment files. Keep app-store identifiers and signing identities stable unless an explicit release migration has been approved.

The original conversion brief is preserved in [new requirement.txt](new%20requirement.txt).
