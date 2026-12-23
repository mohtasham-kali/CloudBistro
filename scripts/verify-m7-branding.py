#!/usr/bin/env python3
"""Static M7 branding contract checks; does not alter app/store identifiers."""
from __future__ import annotations

import filecmp
import json
import plistlib
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
ANDROID = "{http://schemas.android.com/apk/res/android}"
APPS = {
    "customer-app/foodking-customer-app": "Cloud Bistro Customer",
    "delivery-app/foodking-delivery-app": "Cloud Bistro Delivery",
    "kiosk-app/kiosk-app": "Cloud Bistro Kiosk",
}

errors: list[str] = []

def require(condition: bool, message: str) -> None:
    if not condition:
        errors.append(message)

# Platform defaults; restaurant storefront identity remains tenant-controlled.
app_config = (ROOT / "web/config/app.php").read_text()
env_example = (ROOT / "web/.env.example").read_text()
master_view = (ROOT / "web/resources/views/master.blade.php").read_text()
platform_layout = (ROOT / "web/resources/views/platform/layout.blade.php").read_text()
require("'name' => env('APP_NAME', 'Cloud Bistro')" in app_config, "Laravel APP_NAME fallback must be Cloud Bistro")
require('APP_NAME="Cloud Bistro"' in env_example, ".env.example APP_NAME must be Cloud Bistro")
require('MAIL_FROM_NAME="Cloud Bistro"' in env_example, ".env.example mail sender must be Cloud Bistro")
require("theme_app_name" in master_view and "company_name" in master_view, "Storefront title must remain tenant-configurable")
require("asset('images/platform-logo.png')" in platform_layout and 'alt="Cloud Bistro"' in platform_layout, "Platform layout must use the Cloud Bistro platform logo")

# Supplied source assets must be copied byte-for-byte, not stretched or recompressed.
for app in APPS:
    asset_dir = ROOT / app / "assets/images"
    for source, local in (("logo.png", "logo.png"), ("app_logo.png", "app_logo.png"), ("app_logo.png", "splash_logo.png")):
        source_path, local_path = ROOT / source, asset_dir / local
        require(source_path.is_file(), f"Missing approved source asset: {source}")
        require(local_path.is_file(), f"Missing {app}/{local}")
        if source_path.is_file() and local_path.is_file():
            require(filecmp.cmp(source_path, local_path, shallow=False), f"{app}/{local} differs from approved {source}")

# Android and iOS user-visible names. Bundle/package identifiers are intentionally untouched.
for app, expected in APPS.items():
    manifest = ROOT / app / "android/app/src/main/AndroidManifest.xml"
    gradle = ROOT / app / "android/app/build.gradle"
    try:
        gradle_text = gradle.read_text()
        require(f"?: '{expected}'" in gradle_text,
                f"{app} Android appDisplayName must default to {expected}")
        tree = ET.parse(manifest)
        application = tree.getroot().find("application")
        require(application is not None and application.attrib.get(ANDROID + "label") == "${appDisplayName}",
                f"{app} Android manifest must use the appDisplayName placeholder")
    except (OSError, ET.ParseError) as exc:
        errors.append(f"{manifest}: {exc}")

    plist_path = ROOT / app / "ios/Runner/Info.plist"
    try:
        with plist_path.open("rb") as handle:
            plist = plistlib.load(handle)
        require(plist.get("CFBundleDisplayName") == expected, f"{app} iOS display name must be {expected}")
        require(plist.get("CFBundleName") == expected, f"{app} iOS bundle display name must be {expected}")
        require(isinstance(plist.get("CFBundleIdentifier"), str) and plist["CFBundleIdentifier"].startswith("$("),
                f"{app} iOS bundle identifier must remain build-configured")
    except (OSError, plistlib.InvalidFileException) as exc:
        errors.append(f"{plist_path}: {exc}")

kiosk_manifest = ROOT / "kiosk-app/kiosk-app/web/manifest.json"
try:
    web_manifest = json.loads(kiosk_manifest.read_text())
    require(web_manifest.get("name") == "Cloud Bistro Kiosk", "Kiosk web manifest name must be Cloud Bistro Kiosk")
    require(web_manifest.get("short_name") == "Cloud Bistro Kiosk", "Kiosk web manifest short name must be Cloud Bistro Kiosk")
    require("Cloud Bistro" in web_manifest.get("description", ""), "Kiosk web manifest description must use Cloud Bistro")
except (OSError, json.JSONDecodeError) as exc:
    errors.append(f"{kiosk_manifest}: {exc}")

if errors:
    print("M7 branding contract FAILED:")
    for error in errors:
        print(f" - {error}")
    sys.exit(1)

print("M7 branding contract passed: platform defaults, tenant-dynamic storefront title, source asset parity, Android/iOS app names, and kiosk web manifest.")
