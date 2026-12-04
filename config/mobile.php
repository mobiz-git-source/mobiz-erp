<?php

/*
 * (2026-11-18) The mobile app's API, moved in from the separate /var/www/api project (app/Mobile, routes/mobile.php).
 * Its routes are registered only for these host names (what the app calls, e.g. the IP of the old API server block),
 * so the ERP's own /api/... routes on erp.mobiz.ae are not affected. Empty = mobile routes off (the old API project
 * keeps serving the app). Comma-separated in .env:  MOBILE_API_HOSTS=68.183.92.8
 * (2026-12-02) add the https name next to the IP while apps move over:  MOBILE_API_HOSTS=68.183.92.8,api.mobiz.ae
 * Both serve the same API; remove the IP once every user has the app version that calls https://api.mobiz.ae/api/.
 */
return [
    'hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('MOBILE_API_HOSTS', ''))))),
    'per_minute' => (int) env('MOBILE_API_PER_MINUTE', 600),   // same rate limit the API project had
    // the API project's JWT_SECRET (it differs from the ERP's): the app's existing tokens stay valid after the move.
    // Copy the value from /var/www/api/.env into /var/www/erp/.env as MOBILE_JWT_SECRET. Empty = the ERP's JWT_SECRET.
    'jwt_secret' => env('MOBILE_JWT_SECRET'),
    // (2026-12-02) how long an app login lasts, in minutes. The ERP's 60 minutes (JWT_TTL) applied to the app after the
    // move, so users had to sign in again every hour. 30 days by default; an expired login can be renewed without the
    // password for 60 days (api/refresh).
    'jwt_ttl' => (int) env('MOBILE_JWT_TTL', 43200),
    'jwt_refresh_ttl' => (int) env('MOBILE_JWT_REFRESH_TTL', 86400),
    // (2026-11-18) phase 2: app van / POS sales post exactly like the ERP invoice screen (App\Services\SalesInvoicePosting),
    // including cost of goods sold / inventory. Off = the app's own posting (no COGS). Run php artisan mobile:cogs-check first.
    'shared_invoice_posting' => filter_var(env('MOBILE_SHARED_INVOICE_POSTING', false), FILTER_VALIDATE_BOOLEAN),
    // cost above revenue on an app sale: allow (post it and write a warning to the log) or block (refuse the sale)
    'cogs_over_revenue' => env('MOBILE_COGS_OVER_REVENUE', 'allow'),
    // (2026-11-18) phase 2: van sales returns post through App\Services\SalesReturnPosting: the app posts the money legs
    // when the return is made; the ERP posts it again from the approved lines when Pending Returns approves it, with
    // Inventory Dr / COGS Cr for what goes back into stock. Off = as before (no cost legs, no re-post on approval).
    'shared_return_posting' => filter_var(env('MOBILE_SHARED_RETURN_POSTING', false), FILTER_VALIDATE_BOOLEAN),
    // (2026-11-18) phase 2: app receipts post through App\Services\ReceiptPosting (same as the ERP's receipt repost):
    // every account checked first, nothing saved when one is missing. Off = the app's own posting.
    'shared_receipt_posting' => filter_var(env('MOBILE_SHARED_RECEIPT_POSTING', false), FILTER_VALIDATE_BOOLEAN),
    // (2026-11-20) every app call must carry a valid login token, and its store_id must be the user's company
    // (App\Mobile\Http\Middleware\MobileAuthCheck): off | log | enforce. Log first, check the log, then enforce.
    'auth_mode' => env('MOBILE_AUTH_MODE', 'log'),
    // (2026-12-04) oldest app version allowed (App\Mobile\Http\Middleware\MobileMinVersion), e.g. 3.4.155. Empty = off.
    // Older builds get success false + "Please update the app" (HTTP 200, so old builds show it) on every call, login included.
    'min_app_version' => env('MOBILE_MIN_APP_VERSION', ''),
    // true = a call with no app-version header at all counts as an old build. Turn on only once the log shows the
    // current build always sends it ("MobileVersion no app-version sent" lines stop).
    'require_app_version' => filter_var(env('MOBILE_REQUIRE_APP_VERSION', false), FILTER_VALIDATE_BOOLEAN),

    // (2026-11-21) saves protected by the Idempotency-Key header (App\Mobile\Http\Middleware\MobileIdempotency): the same
    // key sent again gets the original reply instead of a second document. Sales returns have their own guard (not listed).
    'idempotent' => [
        'vansale.store', 'collection.post', 'vansales_order.store', 'proforma-order/store', 'merchandise-order/store',
        'sales_quotation.store', 'water-sale.store', 'expense.store', 'vanrequest.store', 'vanrequest.confirm',
        'vanoffloadrequest.store', 'stock-transfer.complete', 'production-orders', 'dayclose.store',
        'check-in.store', 'check-out.store',
    ],
];
