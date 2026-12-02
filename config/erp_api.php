<?php

/*
 * (2026-12-01) The ERP's own /api/... addresses (routes/api.php: Tally / Exact sync, attendance devices, print agent)
 * had no login at all: anyone who knew an address could read every company's customers (api/get_customer) or post
 * purchases and stock. App\Http\Middleware\ErpApiKey now asks for a key in the X-Api-Key header (or ?api_key=).
 *
 * ERP_API_MODE: off | log (default: allow, write "ErpApiKey" lines to laravel.log with the caller's address)
 *               | enforce (refuse with 401).
 * ERP_API_KEYS: comma-separated keys, one per integration (e.g. tally-store17:<long random>, printagent:<long random>);
 *               the part before ":" is only a label for the log. Make a key with:  php -r "echo bin2hex(random_bytes(24));"
 * Log first, give each integration its key, check the log shows no more "no key" lines, then enforce.
 */
return [
    'mode' => env('ERP_API_MODE', 'log'),
    // refused without a key whatever the mode: they hand out every company's customers / products (4.7 MB with no
    // login, seen 2026-12-01) and no integration was seen calling them
    'always_enforce' => ['get_customer', 'get_product'],
    'keys' => array_values(array_filter(array_map('trim', explode(',', (string) env('ERP_API_KEYS', ''))))),
];
