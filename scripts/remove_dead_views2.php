<?php
// (2026-11-16) Second pass: the 10 pages that remove_dead_views.php kept only because a ROUTE NAME
// looks the same. Here a page is kept only if something actually RENDERS it:
// view('x.y') / View::make / @include / @extends / @component naming it, in app/ or resources/views.
// (company-type and table point only at each other and their routes are gone; attendance.sync's route
//  is commented out; assets.view, invoice.edit and leased-calculation.create routes open other pages.)
// Run from /var/www/erp:  php scripts/remove_dead_views2.php [--dry]
$dry = in_array('--dry', $argv, true);
$base = __DIR__ . '/..';
$names = ['assets.view', 'attendance.sync', 'company-type.create', 'company-type.edit', 'company-type.index',
          'invoice.edit', 'leased-calculation.create', 'table.create', 'table.edit', 'table.index'];
$views = $base . '/resources/views/';
$src = [];
foreach ([$base . '/app', $views] as $dir) {
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($rii as $f) if (substr($f->getFilename(), -4) === '.php') $src[$f->getPathname()] = file_get_contents($f->getPathname());
}
$ts = date('Ymd_His'); $dst = $base . '/storage/removed/' . $ts . '/views/';
$moved = $kept = $missing = 0;
foreach ($names as $n) {
    $rel = str_replace('.', '/', $n) . '.blade.php';
    if (!is_file($views . $rel)) { $missing++; continue; }
    $alt = preg_quote($n, '/') . '|' . preg_quote(str_replace('.', '/', $n), '/');
    $re = '/(?:view|make|loadView|@include\w*|@extends|@component)\s*\(\s*[\'"](?:' . $alt . ')[\'"]/';
    $hit = null;
    foreach ($src as $path => $code) {
        if (strpos($path, $views . str_replace('.', '/', explode('.', $n)[0]) . '/') === 0 && in_array(str_replace([$views, '.blade.php', '/'], ['', '', '.'], $path), $names, true)) continue; // the dead pages themselves
        if (preg_match($re, $code)) { $hit = $path; break; }
    }
    if ($hit) { echo "KEEP $n (rendered in " . str_replace($base . '/', '', $hit) . ")\n"; $kept++; continue; }
    if ($dry) { echo "would move $n\n"; $moved++; continue; }
    @mkdir(dirname($dst . $rel), 0775, true);
    if (!rename($views . $rel, $dst . $rel)) { fwrite(STDERR, "ERROR moving $n\n"); continue; }
    echo "moved $n\n"; $moved++;
}
echo ($dry ? 'Would move ' : 'Moved ') . "$moved, kept $kept, already gone $missing" . ($dry ? '' : " (backup: storage/removed/$ts/views)") . "\n";
