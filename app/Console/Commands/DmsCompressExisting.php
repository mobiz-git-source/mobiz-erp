<?php

namespace App\Console\Commands;

use App\Services\DmsFileCompressor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * (2026-12-05) One-time: compress the document files already on the server (storage/app/public/documents).
 *
 *   php artisan dms:compress-existing                 dry run: compresses to temp files, shows what it would save, changes nothing
 *   php artisan dms:compress-existing --apply         replaces each file with its compressed version, same name and type
 *                                                     (no database change); the original goes to storage/app/dms-originals
 *   php artisan dms:compress-existing --purge-backup  after checking documents open fine: deletes storage/app/dms-originals
 *
 * Same rules as new uploads (DmsFileCompressor): photos / scans over 300 KB to max 2000 px, quality 80; PDFs over 1 MB
 * through Ghostscript. A file is replaced only when the result is smaller. Files already done are listed in
 * storage/app/dms-originals/done.txt and skipped on a re-run (no second loss of quality). --limit=N does N files a run.
 *
 * (2026-12-05) --folder=public/uploads/expense (any folder under the app) does the same for that folder: files keep their
 * name and type, so the records pointing to them stay valid. Its backup goes to storage/app/dms-originals/<folder>.
 */
class DmsCompressExisting extends Command
{
    protected $signature = 'dms:compress-existing {--apply} {--purge-backup} {--limit=0} {--folder= : another upload folder, e.g. public/uploads/expense}';
    protected $description = 'Compress existing uploaded files (DMS documents, or --folder); dry run unless --apply';

    public function handle(): int
    {
        $folder = trim((string) $this->option('folder'), '/');
        if ($folder !== '' && (str_contains($folder, '..') || !is_dir(base_path($folder)))) { $this->error('Folder not found: ' . $folder); return 1; }
        $dir = $folder !== '' ? base_path($folder) : storage_path('app/public/documents');
        $bak = storage_path('app/dms-originals' . ($folder !== '' ? '/' . str_replace('/', '_', $folder) : ''));
        $mb = fn ($b) => number_format($b / 1048576, 1) . ' MB';

        if ($this->option('purge-backup')) {
            if (!is_dir($bak)) { $this->info('No backup folder: nothing to delete.'); return 0; }
            $size = 0; foreach (File::allFiles($bak) as $f) $size += $f->getSize();
            File::deleteDirectory($bak);
            $this->info('Backup deleted: ' . $mb($size) . ' freed.');
            return 0;
        }
        if (!is_dir($dir)) { $this->error('Folder not found: ' . $dir); return 1; }

        $apply = (bool) $this->option('apply');
        $limit = (int) $this->option('limit');
        $gs = trim((string) @shell_exec('command -v gs 2>/dev/null')) !== '';
        $this->line(($apply ? 'APPLY' : 'DRY RUN (nothing is changed)') . ' · Ghostscript for PDFs: ' . ($gs ? 'yes' : 'NOT installed, PDFs skipped'));

        $referenced = $folder !== '' ? null
            : DB::table((new \App\Models\DmsDocumentDetail)->getTable())->whereNotNull('file_path')->pluck('file_path')->map(fn ($p) => (string) $p)->unique()->flip();
        $done = is_file($bak . '/done.txt') ? array_flip(array_filter(explode("\n", (string) file_get_contents($bak . '/done.txt')))) : [];

        $st = ['files' => 0, 'before' => 0, 'shrunk' => 0, 'from' => 0, 'to' => 0, 'skipped_done' => 0, 'orphans' => 0, 'orphan_size' => 0];
        $missing = 0;
        if ($referenced) foreach ($referenced as $name => $_) if (!is_file($dir . '/' . $name)) $missing++;

        $files = collect(File::files($dir))->sortBy(fn ($f) => $f->getFilename())->values();
        $bar = $this->output->createProgressBar($files->count());
        $n = 0;
        foreach ($files as $f) {
            $bar->advance();
            $name = $f->getFilename();
            $size = $f->getSize();
            $st['files']++; $st['before'] += $size;
            if ($referenced && !isset($referenced[$name])) { $st['orphans']++; $st['orphan_size'] += $size; }
            if (isset($done[$name])) { $st['skipped_done']++; continue; }
            if ($limit && $n >= $limit) continue;

            $c = DmsFileCompressor::compress($f->getPathname(), $f->getExtension(), true);
            if (!$c) continue;
            $n++;
            $st['shrunk']++; $st['from'] += $size; $st['to'] += $c['size'];
            if ($apply) {
                if (!is_dir($bak)) mkdir($bak, 0775, true);
                if (!copy($f->getPathname(), $bak . '/' . $name)) { @unlink($c['path']); $this->warn("\nBackup failed, skipped: $name"); continue; }
                if (!copy($c['path'], $f->getPathname())) { $this->warn("\nReplace failed, original kept: $name"); }
                @chmod($f->getPathname(), 0644);
                file_put_contents($bak . '/done.txt', $name . "\n", FILE_APPEND);
            }
            @unlink($c['path']);
        }
        $bar->finish();
        $this->newLine(2);

        $rows = [
            ['Files in ' . ($folder !== '' ? $folder : 'the documents folder'), $st['files'] . ' (' . $mb($st['before']) . ')'],
            ['Files that compress', $st['shrunk'] . ($limit ? ' (limit ' . $limit . ')' : '')],
            ['Their size before → after', $mb($st['from']) . ' → ' . $mb($st['to'])],
            [$apply ? 'Saved' : 'Would save', $mb($st['from'] - $st['to'])],
            ['Already done on an earlier run', $st['skipped_done']],
        ];
        if ($referenced) {
            $rows[] = ['Files no document points to', $st['orphans'] . ' (' . $mb($st['orphan_size']) . ')'];
            $rows[] = ['Documents whose file is missing', $missing];
        }
        $this->table(['', ''], $rows);
        $opt = $folder !== '' ? ' --folder=' . $folder : '';
        if ($apply && $st['shrunk']) {
            $this->info('Originals kept in storage/app/dms-originals. Check a few documents, then run: php artisan dms:compress-existing' . $opt . ' --purge-backup');
        } elseif (!$apply) {
            $this->info('Nothing changed. To compress: php artisan dms:compress-existing' . $opt . ' --apply');
        }
        return 0;
    }
}
