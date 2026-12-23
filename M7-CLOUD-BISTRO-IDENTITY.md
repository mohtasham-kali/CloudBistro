# M7 — Cloud Bistro naming and project-wide identity

## Status

**Status: complete.** Flutter verification passed for all three apps, and the cross-platform branding contract passed.

## Goal

Make Cloud Bistro the consistent platform identity across the Laravel platform and the customer, delivery, and kiosk applications without changing app-store identity or tenant-controlled branding.

## Identity and compatibility rules

- `logo.png` is the approved primary/general platform logo.
- `app_logo.png` is the approved app-icon source.
- Each mobile project keeps local copies under `assets/images/` so Flutter asset bundling remains self-contained.
- The `name:` field in each `pubspec.yaml` is a Dart package/import identity, not the store display name. It remains unchanged to avoid breaking imports.
- Android application IDs, iOS bundle identifiers, Firebase registrations, signing configuration and existing store identities remain unchanged.
- User-visible Android labels and iOS `CFBundleDisplayName` and `CFBundleName` values use Cloud Bistro branding.
- Tenant runtime branding remains dynamic and tenant-owned. The platform identity must not replace a restaurant's storefront name, logo, colors, or tenant-specific app branding.

## Changes completed

- Laravel `APP_NAME` fallback and `.env.example` use Cloud Bistro; the default mail sender name is Cloud Bistro.
- The storefront document title continues to resolve from tenant theme/company settings, not a hard-coded platform title.
- The Super Admin platform header uses the platform logo route and Cloud Bistro accessible label.
- Customer app Android/iOS display names are Cloud Bistro Customer.
- Delivery app Android/iOS display names are Cloud Bistro Delivery.
- Kiosk app Android/iOS display names are Cloud Bistro Kiosk; its web manifest name, short name, and description are Cloud Bistro-specific.
- All three apps contain local copies of `logo.png`, `app_logo.png`, and `splash_logo.png`; splash logo copies use the approved app logo source.
- All three apps configure Flutter Launcher Icons and Flutter Native Splash from the approved local source assets.
- iOS `CFBundleName` values were aligned with the visible Cloud Bistro display names. These are display metadata, not bundle identifiers.
- The customer app's local `toggle_switch` compatibility patch is vendored with its upstream MIT license; it allows Flutter 3.50.3 analysis/build to complete without changing the widget API.

## Verification

The M7 GitHub Actions workflow performs, for customer, delivery, and kiosk apps:

1. Flutter dependency resolution.
2. Launcher icon generation.
3. Native splash generation.
4. Flutter static analysis.
5. Android debug APK build.
6. Artifact upload for generated icons and APKs.

It also runs `scripts/verify-m7-branding.py`, which checks platform defaults, tenant-dynamic storefront title behavior, byte-for-byte approved asset copies, Android labels, iOS display/bundle names, and the kiosk web manifest.

Flutter dependency resolution, icon/splash generation, analysis, and Android debug APK builds passed for all three apps in [M7 run #40](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49114762425). The cross-platform branding contract passed in [M7 run #45](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49118516907).

## Intentional legacy identifiers

The following are intentionally retained and must not be renamed as part of M7:

- Flutter `pubspec.yaml` package names such as `foodking`, `foodking_delivery_boy`, and `foodking_kiosk`.
- Existing Android application IDs and iOS bundle identifiers.
- Firebase project/app registrations, signing identities, and store records.
- Vendor package names, third-party code identifiers, historical migration names, and compatibility-sensitive internal paths.

These identifiers are not user-facing product branding. Any future store identifier migration requires a separate release plan.

## Scope boundary

M7 is a platform/product identity update, not a tenant branding migration. Restaurants continue to control their own tenant branding. M7 does not implement per-restaurant Firebase provisioning, Google account linking, tenant app registration, signing orchestration, or store publishing; those belong to M8.
