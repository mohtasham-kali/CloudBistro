# M6 — Tenant white-labeling and brand assets

## Tenant-owned brand settings

Brand identity is stored in the existing tenant-scoped \`theme\` settings group; no shared/global branding row is introduced. The Theme settings screen supports:

- Storefront/dashboard logo, footer logo and square favicon.
- Separate square mobile app logo.
- Display/app name and optional tagline.
- Primary and secondary hex colors.

Both database seeding and Super Admin restaurant provisioning initialize tenant-owned theme rows, including the tenant's initial display name. Existing tenants receive safe API fallbacks and can set the fields from the same Theme settings screen.

Uploads accept raster PNG/JPEG/WebP only. SVG is deliberately rejected to avoid active-content risks. Logo and footer images are limited to 5 MB and 2048px dimensions; favicon is square, at most 512px/2 MB; mobile app logo is square, 64–1024px/5 MB. Each upload replaces only that tenant's matching media collection.

## Original Cloud Bistro assets

The repository-root \`logo.png\` and \`app_logo.png\` source files are preserved unchanged.

- \`/brand-assets/platform-logo\` serves the original \`logo.png\` for Super Admin/platform identity.
- \`/brand-assets/app-logo\` serves the original \`app_logo.png\` as the tenant/app default when no custom image is uploaded.

The fixed routes never accept a caller-controlled path. They return only those two repository-owned PNG files. Confirm their visual dimensions/composition against final production headers and launch screens during staging.

## Where branding is applied

- Storefront and restaurant dashboard header/sidebar use the tenant's logo.
- Storefront document title uses the tenant app/display name with company name fallback.
- Primary and secondary CSS variables are injected from the active tenant settings; Tailwind primary-light and secondary utilities are bound to those live variables.
- Printed POS, online-order and customer order receipts show the tenant logo and display name.
- Order notification emails use the tenant logo, name and optional tagline. Email rendering fails closed if no tenant context exists; it will not silently use another tenant's identity.
- The tenant config API exposes the app name, tagline, app logo, primary and secondary colors. Customer, delivery and kiosk Flutter config models parse these fields; mobile splash screens use the tenant app logo and primary color where supported.

## Isolation and cache behavior

- Theme media is attached to the tenant-owned settings row, and \`TenantMedia\` validates the owner tenant before accepting an upload.
- Existing tenant media path generation keeps Tenant #1's legacy URLs and stores other tenants under \`tenants/{tenant_id}/media/{media_id}/\`.
- Theme and public setting resources resolve logo rows using both the active tenant morph type and ID. They never use a global \`key\`-only lookup.
- Tenant configuration and theme API responses send \`Cache-Control: private, no-store\`; branding responses cannot be reused by a shared HTTP cache between tenant requests.
- Platform Blade layout always uses the fixed Cloud Bistro platform logo route, never tenant settings.

## Mobile build-time boundary

The API can change the logo, display name and colors shown inside an installed customer/delivery/kiosk app. Native launcher icons, package/bundle identifiers, splash assets baked into the binary, and store listing artwork are build-time artifacts; changing a tenant's runtime API settings cannot rewrite an already-installed OS launcher icon. Each branded app release must therefore use that tenant's approved \`app_logo.png\`, app name and M4 installation bundle identifier in its build configuration before signing and distribution.

## Automated verification

Successful M6 CI run: [49040198123](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49040198123). PHP syntax checks passed; SQLite and MySQL 8.0 migrations passed; 78 Laravel tests (1,335 assertions) passed on each database; the production Vite build passed; Flutter static analysis passed for customer, delivery and kiosk apps.

\`TenantBrandingIsolationTest\` verifies that ThemeResource and SettingResource select only the active tenant's theme setting rows, fail closed without tenant context, return safe defaults, and serve both original platform/app source logos. Existing media isolation tests verify tenant media ownership and storage-prefix separation.

The M6 workflow runs PHP syntax checks, disposable SQLite/MySQL migrations and Laravel tests on both database engines, a production Vite build, and static analysis for all three Flutter apps.

## Staging acceptance gates

Before production rollout:

1. Configure and upload two test tenants with different logos, names, taglines and colors.
2. Verify their storefronts, dashboard headers, receipts, order notification emails and mobile app configuration show the correct independent brand.
3. Verify platform login/overview remain Cloud Bistro branded.
4. Confirm tenant A cannot retrieve tenant B's branding URLs/configuration and shared caches do not retain tenant API responses.
5. Inspect the original root \`logo.png\` and \`app_logo.png\` dimensions/composition on actual headers and mobile launch screens.
6. Build/sign tenant-specific native app packages with each tenant's approved launcher icon, bundle ID and store artwork; verify on real devices.
