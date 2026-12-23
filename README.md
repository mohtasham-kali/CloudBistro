# Cloud Bistro Web Platform

This directory contains the Cloud Bistro SaaS web application: Laravel 12 backend, restaurant dashboard, Super Admin control plane, tenant storefront routing, and API.

## Requirements

- PHP 8.2+
- Composer
- Node.js 22+
- MySQL 8+ for production-compatible local verification

## Setup

1. Install PHP dependencies with `composer install`.
2. Copy `.env.example` to `.env` and configure the local database and required services.
3. Generate the application key with `php artisan key:generate`.
4. Run migrations with `php artisan migrate`.
5. Install frontend dependencies with `npm ci`.
6. Build frontend assets with `npm run build`.

Set `APP_NAME="Cloud Bistro"` and `MAIL_FROM_NAME="Cloud Bistro"` for the platform identity. Tenant-facing storefront and transactional branding is resolved from the active tenant's branding settings; do not replace that runtime behavior with a hard-coded platform name.

## Tests

Run `php artisan test` and `npm run build`. The repository's GitHub Actions workflows run the backend migration/test matrix and frontend production build.

## Security

Never commit production `.env` files, API credentials, service-account keys, signing keys, or customer payment proofs. Keep platform identity separate from tenant branding and preserve tenant isolation in all application changes.
# CloudBistro
