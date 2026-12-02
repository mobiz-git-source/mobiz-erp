<?php

// (2026-11-18) Mobiz admin site (companies, settings, menus ...), merged from the separate erpadmin project.
// Served only on its own address; on that address nothing of the ERP answers (routes/admin.php ends with a 404).
return [
    'host' => env('ADMIN_HOST', 'erpadmin.mobiz.ae'),   // empty = admin site off
    'session_cookie' => env('ADMIN_SESSION_COOKIE', 'mobiz_admin_session'),
];
