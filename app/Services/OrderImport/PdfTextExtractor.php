<?php

namespace App\Services\OrderImport;

/**
 * Gets text out of an uploaded PO.
 *  - Digital PDFs (Nesto, Lulu, ...): exact text via `pdftotext -layout`,
 *    falling back to the smalot/pdfparser PHP library.
 *  - Scans / photos: no text layer. Returns '' unless free OCR (tesseract)
 *    is enabled in config/order_import.php – useful for printed POs only.
 */
class PdfTextExtractor
{
    public function __construct(protected array $config = [])
    {
    }

    public function extract(string $path, string $mime = ''): array
    {
        $isPdf = str_contains($mime, 'pdf') || strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf'
            || @file_get_contents($path, false, null, 0, 5) === '%PDF-';

        $text = '';
        $method = 'none';

        if ($isPdf) {
            $text = $this->pdftotext($path);
            $method = 'pdftotext';
            if ($this->isEmpty($text)) {
                $text = $this->smalot($path);
                $method = 'pdfparser';
            }
        }

        if ($this->isEmpty($text) && !empty($this->config['ocr']['enabled'])) {
            $text = $this->ocr($path, $isPdf);
            $method = 'ocr';
        }

        return [
            'text'    => $this->isEmpty($text) ? '' : $text,
            'method'  => $this->isEmpty($text) ? 'none' : $method,
            'is_scan' => $this->isEmpty($text) || $method === 'ocr',
        ];
    }

    protected function isEmpty(?string $text): bool
    {
        return $text === null || strlen(preg_replace('/\s+/', '', $text)) < 20;
    }

    protected function canExec(): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return !in_array('exec', $disabled, true);
    }

    protected function pdftotext(string $path): string
    {
        if (!$this->canExec()) {
            return '';
        }
        $bin = $this->config['pdftotext'] ?? 'pdftotext';
        $out = [];
        $code = 1;
        @exec(escapeshellcmd($bin) . ' -layout -enc UTF-8 ' . escapeshellarg($path) . ' - 2>/dev/null', $out, $code);
        return $code === 0 ? implode("\n", $out) : '';
    }

    protected function smalot(string $path): string
    {
        if (!class_exists(\Smalot\PdfParser\Parser::class)) {
            return '';
        }
        try {
            $config = new \Smalot\PdfParser\Config();
            $config->setHorizontalOffset('  ');   // keep columns apart like -layout does
            $pdf = (new \Smalot\PdfParser\Parser([], $config))->parseFile($path);
            $pages = [];
            foreach ($pdf->getPages() as $page) {
                $pages[] = $page->getText();
            }
            return implode("\f", $pages);
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function ocr(string $path, bool $isPdf): string
    {
        if (!$this->canExec()) {
            return '';
        }
        $tess = escapeshellcmd($this->config['ocr']['tesseract'] ?? 'tesseract');
        $images = [$path];
        $tmpDir = null;
        if ($isPdf) {
            $tmpDir = sys_get_temp_dir() . '/oi_' . bin2hex(random_bytes(4));
            @mkdir($tmpDir);
            @exec(escapeshellcmd($this->config['ocr']['pdftoppm'] ?? 'pdftoppm') . ' -r 300 -png '
                . escapeshellarg($path) . ' ' . escapeshellarg($tmpDir . '/p') . ' 2>/dev/null');
            $images = glob($tmpDir . '/p*.png') ?: [];
        }
        $pages = [];
        foreach ($images as $img) {
            $out = [];
            @exec($tess . ' ' . escapeshellarg($img) . ' - --psm 6 2>/dev/null', $out);
            $pages[] = implode("\n", $out);
        }
        if ($tmpDir) {
            array_map('unlink', glob($tmpDir . '/*') ?: []);
            @rmdir($tmpDir);
        }
        return implode("\f", $pages);
    }
}
