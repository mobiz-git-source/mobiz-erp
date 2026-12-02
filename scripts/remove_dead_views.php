<?php
// (2026-11-16) Moves blade pages that nothing renders any more to storage/removed/<ts>/views.
// Each name is checked again on this server first: if any controller, route, class or other blade
// names it (view('x.y'), 'x/y', @include ...), the file is kept.
// Run from /var/www/erp:  php scripts/remove_dead_views.php        (add --dry to only report)
$dry = in_array('--dry', $argv, true);
$base = __DIR__ . '/..';
$names = [
    'New folder.index',
    'account_heads.index',
    'accounts-payment.edit',
    'accounts-payment.report',
    'accounts-payment.view',
    'assets.view',
    'attendance.sync',
    'company-type.create',
    'company-type.edit',
    'company-type.index',
    'depreciation-calculation.edit',
    'depreciation-calculation.remit',
    'emargency-journey.edit',
    'indirect-labor-allocations.show',
    'invoice.edit',
    'leased-calculation.create',
    'leased-calculation.edit',
    'loan-managment.register-installments',
    'notifications.create',
    'notifications.edit',
    'payment-voucher.edit',
    'payment.edit',
    'payroll-calculation.view-old',
    'payroll.outstanding',
    'product-transfer.confirm',
    'production-order.edit-old',
    'production-order.production-detail-new',
    'production.endshift-final',
    'production.production-create',
    'rebet-voucher.edit',
    'reconciliation.suggestions',
    'reports.report-copy',
    'sales-change.index',
    'supplier-old.create',
    'supplier-old.edit',
    'supplier-old.index',
    'supplier.outstanding',
    'table.create',
    'table.edit',
    'table.index',
    'van-offload-request.approved',
    'van-offload-request.complete',
    'van-offload-request.view',
    'vansale.edit-cancel',
    'vansale.invoice-approval-list',
    'vansale.pending-invoice-back',
    'vas.vas-report'
];
$hay = '';
$it = function ($dir, $ext) use (&$hay) {
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($rii as $f) if (substr($f->getFilename(), -strlen($ext)) === $ext) $hay .= "\n" . file_get_contents($f->getPathname());
};
$it($base . '/app', '.php'); $it($base . '/routes', '.php');
$views = $base . '/resources/views/';
$ts = date('Ymd_His'); $dst = $base . '/storage/removed/' . $ts . '/views/';
$moved = $kept = $missing = 0;
foreach ($names as $n) {
    $rel = str_replace('.', '/', $n) . '.blade.php';
    if (!is_file($views . $rel)) { $missing++; continue; }
    // other blades (excluding the page itself)
    $bl = '';
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($views, FilesystemIterator::SKIP_DOTS));
    foreach ($rii as $f) if ($f->getPathname() !== $views . $rel && substr($f->getFilename(), -10) === '.blade.php') $bl .= "\n" . file_get_contents($f->getPathname());
    $q = '/[\'"]' . preg_quote($n, '/') . '[\'"]|[\'"]' . preg_quote(str_replace('.', '/', $n), '/') . '[\'"]/';
    if (preg_match($q, $hay . $bl)) { echo "KEEP (referenced) $n\n"; $kept++; continue; }
    if ($dry) { echo "would move $n\n"; $moved++; continue; }
    @mkdir(dirname($dst . $rel), 0775, true);
    if (!rename($views . $rel, $dst . $rel)) { fwrite(STDERR, "ERROR moving $n\n"); continue; }
    echo "moved $n\n"; $moved++;
}
echo ($dry ? 'Would move ' : 'Moved ') . "$moved, kept $kept, already gone $missing" . ($dry ? '' : " (backup: storage/removed/$ts/views)") . "\n";
