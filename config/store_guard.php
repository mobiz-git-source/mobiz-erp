<?php

// (2026-11-20) Company guard (App\Support\StoreGuard): log, then enforce, records loaded from another company.
return [
    'mode' => env('STORE_GUARD_MODE', 'log'),   // off | log | enforce
    // tables whose rows are meant to be shared across companies (add here if the log shows a legitimate case)
    // (2026-12-02) province (emirates / regions) and user_rol (user roles) are one list for all companies
    'shared_tables' => ['province', 'user_rol'],
];
