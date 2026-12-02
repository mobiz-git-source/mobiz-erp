<?php
// (2026-11-16) Starter-kit and copy files left over after the new sidebar / top bar / sign-in pages.
// Each file is moved (not deleted) to storage/removed/<ts>/ only if nothing outside this list uses it:
//   views      : view('x') / @include / @extends / @component naming it, or <x-name> for components
//   PHP classes: the class name anywhere else in app/, routes/, config/, resources/views
// Run from /var/www/erp:  php scripts/remove_shell_leftovers.php [--dry]
$dry = in_array('--dry', $argv, true);
$base = realpath(__DIR__ . '/..');
$files = [
    'resources/views/includes/admin-sidebar.blade - Copy.php',
    'resources/views/includes/admin-sidebar.blade - Copy (2) 6-09.php',
    'resources/views/includes/admin-sidebar-testing.blade.php',
    'resources/views/welcome.blade.php',
    'resources/views/dashboard.blade.php',
    'resources/views/layouts/app.blade.php',
    'resources/views/layouts/guest.blade.php',
    'resources/views/layouts/navigation.blade.php',
    'resources/views/auth/login.blade.php',
    'resources/views/auth/register.blade.php',
    'resources/views/profile/partials/update-profile-information-form.blade.php',
    'resources/views/profile/partials/update-password-form.blade.php',
    'resources/views/profile/partials/delete-user-form.blade.php',
    'resources/views/components/application-logo.blade.php',
    'resources/views/components/auth-session-status.blade.php',
    'resources/views/components/danger-button.blade.php',
    'resources/views/components/dropdown-link.blade.php',
    'resources/views/components/dropdown.blade.php',
    'resources/views/components/input-error.blade.php',
    'resources/views/components/input-label.blade.php',
    'resources/views/components/modal.blade.php',
    'resources/views/components/nav-link.blade.php',
    'resources/views/components/notification-dropdown.blade.php',
    'resources/views/components/primary-button.blade.php',
    'resources/views/components/responsive-nav-link.blade.php',
    'resources/views/components/secondary-button.blade.php',
    'resources/views/components/text-input.blade.php',
    'app/View/Components/AppLayout.php',
    'app/View/Components/GuestLayout.php',
];
$set = array_flip(array_map(fn ($f) => $base . '/' . $f, $files));

// everything else that could use them
$src = [];
foreach (['app', 'routes', 'config', 'resources/views'] as $d) {
    if (!is_dir("$base/$d")) continue;
    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$base/$d", FilesystemIterator::SKIP_DOTS));
    foreach ($rii as $f) {
        $p = $f->getPathname();
        if (substr($p, -4) !== '.php' || isset($set[$p])) continue;
        $src[$p] = file_get_contents($p);
    }
}
$ts = date('Ymd_His'); $dst = "$base/storage/removed/$ts/";
$moved = $kept = $gone = 0;
foreach ($files as $rel) {
    $abs = "$base/$rel";
    if (!is_file($abs)) { $gone++; continue; }
    $pats = [];
    if (str_starts_with($rel, 'resources/views/') && str_ends_with($rel, '.blade.php')) {
        $name = str_replace('/', '.', substr($rel, 16, -10));
        $q = preg_quote($name, '/') . '|' . preg_quote(str_replace('.', '/', $name), '/');
        $pats[] = '/(?:view|make|@include\w*|@extends|@component|@each)\s*\(\s*[\'"](?:' . $q . ')[\'"]/';
        if (str_starts_with($name, 'components.')) $pats[] = '/<x-' . preg_quote(substr($name, 11), '/') . '[\s\/>]/';
        if (str_starts_with($name, 'layouts.')) $pats[] = '/<x-' . preg_quote(substr($name, 8), '/') . '-layout[\s\/>]/';
    } else {
        $cls = basename($rel, '.php');
        $pats[] = '/\b' . preg_quote($cls, '/') . '\b/';
        $pats[] = '/<x-' . strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $cls)) . '[\s\/>]/';
    }
    $hit = null;
    foreach ($src as $p => $code) foreach ($pats as $re) if (preg_match($re, $code)) { $hit = $p; break 2; }
    if ($hit) { echo "KEEP $rel (used in " . substr($hit, strlen($base) + 1) . ")\n"; $kept++; continue; }
    if ($dry) { echo "would move $rel\n"; $moved++; continue; }
    @mkdir(dirname($dst . $rel), 0775, true);
    if (!rename($abs, $dst . $rel)) { fwrite(STDERR, "ERROR moving $rel\n"); continue; }
    echo "moved $rel\n"; $moved++;
}
echo ($dry ? 'Would move ' : 'Moved ') . "$moved, kept $kept, already gone $gone" . ($dry ? '' : " (backup: storage/removed/$ts)") . "\n";
