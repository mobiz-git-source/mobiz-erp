<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * (2026-12-05) Shrinks a document file (used on upload and by dms:compress-existing).
 *  - jpg / jpeg / png / webp over 300 KB: at most 2000 px, JPEG quality 80 (a PNG with transparency stays PNG).
 *  - pdf over 1 MB: Ghostscript /ebook (images at 150 dpi), when gs is installed.
 * compress() returns ['path' => temp file, 'ext' => extension, 'size' => bytes] only when the result is smaller
 * (PDF: at least 10% smaller); null otherwise or on any error. The caller moves or deletes the temp file.
 */
class DmsFileCompressor
{
    public const IMAGE_MIN = 300 * 1024;
    public const PDF_MIN = 1024 * 1024;

    public static function compress(string $src, string $ext, bool $keepExt = false): ?array
    {
        $ext = strtolower($ext);
        $size = (int) @filesize($src);
        if ($size <= 0) return null;
        try {
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && $size > self::IMAGE_MIN) {
                $img = \Intervention\Image\Facades\Image::make($src)->orientate();
                $img->resize(2000, 2000, function ($c) { $c->aspectRatio(); $c->upsize(); });
                if ($keepExt) {
                    $out = $ext === 'jpeg' ? 'jpg' : $ext;
                } else {
                    $out = ($ext === 'png' && self::hasAlpha($img)) ? 'png' : 'jpg';
                }
                $data = (string) $img->encode($out === 'jpg' ? 'jpg' : $out, 80);
                $img->destroy();
                if ($data === '' || strlen($data) >= $size) return null;
                $tmp = tempnam(sys_get_temp_dir(), 'dmsc');
                file_put_contents($tmp, $data);
                return ['path' => $tmp, 'ext' => $keepExt ? $ext : $out, 'size' => strlen($data)];
            }
            if ($ext === 'pdf' && $size > self::PDF_MIN && function_exists('exec')) {
                $gs = trim((string) @shell_exec('command -v gs 2>/dev/null'));
                if ($gs === '') return null;
                $tmp = tempnam(sys_get_temp_dir(), 'dmsc');
                @exec(escapeshellarg($gs) . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH'
                    . ' -sOutputFile=' . escapeshellarg($tmp) . ' ' . escapeshellarg($src) . ' 2>/dev/null', $o, $rc);
                clearstatcache(true, $tmp);
                if ($rc === 0 && is_file($tmp) && filesize($tmp) > 0 && filesize($tmp) < $size * 0.9) {
                    return ['path' => $tmp, 'ext' => 'pdf', 'size' => (int) filesize($tmp)];
                }
                if (is_file($tmp)) @unlink($tmp);
            }
        } catch (\Throwable $e) {
            Log::warning('DMS compress skipped: ' . $e->getMessage(), ['file' => $src]);
        }
        return null;
    }

    /**
     * Compresses a saved file where it is: same name and type, replaced only when smaller. Returns the bytes saved.
     * Used right after an upload is moved into place (expense attachments: app and web).
     */
    public static function compressInPlace(string $path): int
    {
        if (!is_file($path)) return 0;
        $before = (int) filesize($path);
        $c = self::compress($path, pathinfo($path, PATHINFO_EXTENSION), true);
        if (!$c) return 0;
        $ok = @copy($c['path'], $path);
        @unlink($c['path']);
        if (!$ok) return 0;
        @chmod($path, 0644);
        clearstatcache(true, $path);
        return max(0, $before - (int) filesize($path));
    }

    private static function hasAlpha($img): bool
    {
        $core = $img->getCore();
        if (!function_exists('imagecolorat') || !(is_resource($core) || $core instanceof \GdImage)) return false;
        $w = imagesx($core); $h = imagesy($core);
        for ($i = 0; $i < 400; $i++) {
            if (((imagecolorat($core, random_int(0, $w - 1), random_int(0, $h - 1)) >> 24) & 0x7F) > 0) return true;
        }
        return false;
    }
}
