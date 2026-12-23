# M4 — Domains, tenant frontend routing and API identity

## Implemented

- Platform subdomains are provisioned from `TENANT_ROOT_DOMAIN` and stored as verified `platform_subdomain` records. They do not consume the custom-domain entitlement.
- Custom domains are created pending. A random one-time token is generated; only its SHA-256 hash is persisted.
- The domain owner publishes a TXT record at `_cloudbistro-verification.<domain>` with value `cloudbistro-verification=<token>`. Super Admin verification performs a DNS TXT lookup. Failed checks record `failed`; successful checks record `verified` and `verified_at`.
- Domain hashes are globally unique. Disabled records retain their reservation. Reassignment is an explicit Super Admin action from a disabled record; it changes ownership, rotates the proof token and requires new DNS verification.
- Only verified domains resolve storefront traffic. Custom domains require the immutable `custom_domain` subscription entitlement. Pending, failed, disabled and unknown hosts fail closed.
- The platform dashboard/login routes are restricted to the exact configured platform hosts. Storefront host resolution uses the request host and exact domain-hash match.
- The existing API route surface is available at both its compatibility path and the canonical central path `/api/restaurant/{tenantPublicUuid}/...`. The UUID is only a tenant selector. Registered app-installation UUIDs remain a selector, and Sanctum remains authentication. Path, host and installation identities must agree.
- Explicit trusted-proxy configuration is read from comma-separated `TRUSTED_PROXIES` CIDRs during Laravel bootstrap.

## Deployment configuration

Set these values in the Laravel environment:

```dotenv
APP_URL=https://app.cloudbistro.com
TENANT_PLATFORM_HOSTS=app.cloudbistro.com,api.cloudbistro.com
TENANT_ROOT_DOMAIN=cloudbistro.com
TRUSTED_PROXIES=10.20.0.0/16,192.168.10.10
SESSION_DOMAIN=
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

Use only the real load-balancer/reverse-proxy IPs or CIDRs in `TRUSTED_PROXIES`; do not use a wildcard on a public deployment. Forwarded host/proto headers are trusted only from those proxies.

Point wildcard DNS for `*.<TENANT_ROOT_DOMAIN>` to the application ingress and provision a wildcard TLS certificate. For each custom domain, configure A/AAAA or CNAME records to the ingress and provision a certificate for that hostname before routing production traffic. Publish the DNS TXT proof described above. Set a verified primary domain for canonical storefront links.

Laravel session cookies remain host-only when `SESSION_DOMAIN` is blank. Keep production cookies secure, HTTP-only and SameSite=Lax. CORS remains non-credentialed (`supports_credentials=false`); do not enable credentialed wildcard CORS. Protected API calls require tenant-bound bearer authentication. Use HTTPS for platform, subdomain, custom-domain and payment-return traffic.

## Automated coverage

CI verification passed in [run 49037146819](https://github.com/ShaheenDevs/Cloud-Bistro/actions/runs/49037146819): PHP syntax checks, SQLite migrations, MySQL 8.0 migrations, and 74 Laravel tests (1,313 assertions) on both SQLite and MySQL. The successful run validated the M4 branch commit containing the complete implementation and test suite.

The M4 branch verification workflow runs PHP syntax checks, fresh SQLite/MySQL migrations, and the full Laravel feature/unit test suite against both database engines.

`TenantDomainRoutingTest` covers platform subdomain resolution, canonical API path selection, path/installation mismatch rejection, platform dashboard host restrictions, route registration for the canonical API surface, and pending/unknown host rejection. Existing `ResolveTenantTest` covers verified custom-domain resolution and host/installation conflict rejection.

## Staging rollout gates

Automated tests cannot issue DNS records or TLS certificates. Before production enablement, verify wildcard DNS and certificate coverage, custom-domain A/AAAA/CNAME and TXT propagation, reverse-proxy CIDRs, canonical primary URLs, browser storefront routing, CORS behavior, host-only cookies, and identical tenant order/history visibility through custom-domain storefront and platform-host API requests.
