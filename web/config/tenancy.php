<?php

return [
    'root_domain' => strtolower(trim((string) env('TENANT_ROOT_DOMAIN', ''))),
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
    'platform_hosts' => array_values(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        explode(',', (string) env('TENANT_PLATFORM_HOSTS', ''))
    ))),
];
