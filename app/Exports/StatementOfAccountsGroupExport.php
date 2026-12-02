<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * (2026-11-17) Group statement of account - Excel, one sheet, laid out to be sent to the customer:
 *   company letterhead (name, address, TRN, logo) -> title and period -> summary (one line per account, with a
 *   total) -> one statement block per account (opening, lines with running balance, closing).
 * Figures are the same as the statement on screen (soa_report.partials.statement):
 *   Outstanding: closing = opening + the OPEN amount of each item
 *   All:         closing = opening + debit + credit of each posting (credit comes in negative)
 * Numbers and dates are real Excel values (they add up and sort). Totals are plain values, not formulas,
 * so they show in Excel's Protected View too.
 * Row from soa_buildSoaData: [date, reference, debit, credit(negative), open, other reference, narration]
 */
class StatementOfAccountsGroupExport implements FromArray, WithEvents, WithTitle
{
    private const ACCENT = '3730A3';
    private const SOFT   = 'EEF2FF';
    private const LINE   = 'D9DCE8';
    private const MUTED  = '6B7280';

    public function __construct(
        protected $groupReportData,
        protected $from_date,
        protected $to_date,
        protected $decimals = 2,
        protected $reportType = 'all',
        protected $label = 'Customer',
        protected $store = null,
        protected $groupName = '',
        protected $currency = ''
    ) {}

    public function title(): string { return 'Statement'; }

    public function array(): array { return []; }   // everything is written in AfterSheet

    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $e) => $this->build($e->sheet->getDelegate())];
    }

    private function d($v)
    {
        if (!$v) return null;
        try { return XlDate::PHPToExcel(new \DateTime(substr((string) $v, 0, 10))); } catch (\Throwable $e) { return null; }
    }

    private function nice($v): string
    {
        if (!$v) return '';
        try { return (new \DateTime(substr((string) $v, 0, 10)))->format('d-M-Y'); } catch (\Throwable $e) { return (string) $v; }
    }

    private function build(Worksheet $s): void
    {
        $out  = $this->reportType === 'outstanding';
        $last = $out ? 'G' : 'F';                     // A Date, B Reference, C Description, D Debit, E Credit, [F Open], last Balance
        $bal  = $last;
        $num  = '#,##0' . ($this->decimals > 0 ? '.' . str_repeat('0', $this->decimals) : '');
        $numN = $num . ';[Red]-' . $num;
        $st   = $this->store;
        $company = $st->invoice_company_name ?? $st->name ?? '';

        $s->setShowGridlines(false);
        $s->getParent()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        foreach (['A' => 12, 'B' => 15, 'C' => 46, 'D' => 14, 'E' => 14, 'F' => 14, 'G' => 15] as $c => $w) {
            if ($c <= $last) $s->getColumnDimension($c)->setWidth($w);
        }

        // ---- letterhead ------------------------------------------------------------
        $r = 1;
        $s->setCellValue("A{$r}", $company);
        $s->getStyle("A{$r}")->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('111827');
        $s->getRowDimension($r)->setRowHeight(24);
        $r++;
        if (!empty($st->address)) {
            $s->setCellValue("A{$r}", preg_replace('/\s*\R\s*/', ', ', trim($st->address)));
            $s->mergeCells("A{$r}:C{$r}");
            $s->getStyle("A{$r}")->getFont()->getColor()->setRGB(self::MUTED);
            $r++;
        }
        $contact = array_filter([
            !empty($st->trn) ? 'TRN: ' . $st->trn : null,
            !empty($st->contact_number) ? 'Tel: ' . $st->contact_number : null,
            !empty($st->email) ? $st->email : null,
        ]);
        if ($contact) {
            $s->setCellValue("A{$r}", implode('   ·   ', $contact));
            $s->mergeCells("A{$r}:C{$r}");
            $s->getStyle("A{$r}")->getFont()->getColor()->setRGB(self::MUTED);
            $r++;
        }
        $logo = !empty($st->logo) ? public_path('uploads/store/' . $st->logo) : null;
        if ($logo && is_file($logo) && @getimagesize($logo)) {
            $dr = new Drawing();
            $dr->setPath($logo);
            $dr->setHeight(54);
            $dr->setCoordinates(($out ? 'F' : 'E') . '1');
            $dr->setOffsetX(4);
            $dr->setWorksheet($s);
        }
        $r = max($r, 4) + 1;

        // ---- title band ------------------------------------------------------------
        $s->setCellValue("A{$r}", 'STATEMENT OF ACCOUNT');
        $s->mergeCells("A{$r}:{$last}{$r}");
        $s->getStyle("A{$r}:{$last}{$r}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::ACCENT]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $s->getRowDimension($r)->setRowHeight(24);
        $r++;

        $info = [
            ['Group', $this->groupName ?: '-', 'Statement date', $this->nice(now()->toDateString())],
            ['Period', $this->nice($this->from_date) . '  to  ' . $this->nice($this->to_date), 'Showing', $out ? 'Outstanding items' : 'All transactions'],
        ];
        foreach ($info as $i) {
            $s->setCellValue("A{$r}", $i[0]); $s->setCellValue("B{$r}", $i[1]); $s->mergeCells("B{$r}:C{$r}");
            $s->setCellValue("D{$r}", $i[2]); $s->setCellValue("E{$r}", $i[3]); $s->mergeCells("E{$r}:{$last}{$r}");
            $s->getStyle("A{$r}")->getFont()->setBold(true)->getColor()->setRGB(self::MUTED);
            $s->getStyle("D{$r}")->getFont()->setBold(true)->getColor()->setRGB(self::MUTED);
            $s->getStyle("B{$r}")->getFont()->setBold(true);
            $s->getStyle("E{$r}")->getFont()->setBold(true);
            $s->getStyle("A{$r}:{$last}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::SOFT);
            $r++;
        }
        $s->setCellValue("A{$r}", 'Amounts in ' . ($this->currency ?: 'local currency') . '. A positive balance is the amount due to ' . ($company ?: 'us') . '.');
        $s->mergeCells("A{$r}:{$last}{$r}");
        $s->getStyle("A{$r}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(self::MUTED);
        $r += 2;

        // ---- collect accounts (same rule as the screen: skip no activity and no balance) ----
        $accounts = [];
        foreach ($this->groupReportData as $rep) {
            $rows = collect($rep['report_data'])->sortBy(fn ($x) => (string) ($x[0] ?? ''))->values();
            $open = (float) $rep['opening'];
            if ($rows->isEmpty() && abs($open) < 0.0000001) continue;
            // closing worked out here, so the sheet holds plain values: Excel's Protected View (files from email or
            // download) does not calculate formulas, and the closing balances showed blank until "Enable editing"
            $closing = $open; $sd = 0; $sc = 0;
            foreach ($rows as $x) {
                $closing += $out ? (float) ($x[4] ?? 0) : (float) ($x[2] ?? 0) + (float) ($x[3] ?? 0);
                $sd += abs((float) ($x[2] ?? 0));
                $sc += abs((float) ($x[3] ?? 0));
            }
            $accounts[] = ['party' => $rep['customer'], 'rows' => $rows, 'opening' => $open, 'closing' => $closing, 'debit' => $sd, 'credit' => $sc];
        }
        usort($accounts, fn ($a, $b) => strcasecmp((string) $a['party']->name, (string) $b['party']->name));

        // ---- summary ---------------------------------------------------------------
        $nameTo = chr(ord($last) - 2);                    // customer name spans B..(last-2)
        $opCol  = chr(ord($last) - 1);
        $this->section($s, $r, $last, 'SUMMARY');
        $r++;
        $s->fromArray(['#', $this->label], null, "A{$r}");
        $s->setCellValue("{$opCol}{$r}", 'Opening');
        $s->setCellValue("{$last}{$r}", 'Closing balance');
        $s->mergeCells("B{$r}:{$nameTo}{$r}");
        $this->head($s, "A{$r}:{$last}{$r}");
        $s->getStyle("{$opCol}{$r}:{$last}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $r++;
        $sumFirst = $r;
        foreach ($accounts as $i => $a) {
            $s->setCellValue("A{$r}", $i + 1);
            $s->setCellValue("B{$r}", $a['party']->name);
            $s->mergeCells("B{$r}:{$nameTo}{$r}");
            $s->setCellValue("{$opCol}{$r}", round($a['opening'], 6));
            $s->setCellValue("{$last}{$r}", round($a['closing'], 6));
            $s->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $s->getStyle("A{$r}:{$last}{$r}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB(self::LINE);
            $r++;
        }
        $sumLast = $r - 1;
        $s->setCellValue("A{$r}", 'Total (' . count($accounts) . ' ' . strtolower($this->label) . (count($accounts) === 1 ? '' : 's') . ')');
        $s->mergeCells("A{$r}:{$nameTo}{$r}");
        $s->setCellValue("{$opCol}{$r}", round(array_sum(array_column($accounts, 'opening')), 6));
        $s->setCellValue("{$last}{$r}", round(array_sum(array_column($accounts, 'closing')), 6));
        $this->total($s, "A{$r}:{$last}{$r}");
        $s->getStyle("{$opCol}{$sumFirst}:{$last}{$r}")->getNumberFormat()->setFormatCode($numN);
        $r += 3;

        // ---- one block per account -------------------------------------------------
        foreach ($accounts as $i => $a) {
            $p = $a['party'];
            $s->setCellValue("A{$r}", $p->name);
            $s->mergeCells("A{$r}:{$last}{$r}");
            $s->getStyle("A{$r}:{$last}{$r}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => self::ACCENT]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::SOFT]],
                'borders' => ['left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => self::ACCENT]]],
                'alignment' => ['indent' => 1, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $s->getRowDimension($r)->setRowHeight(20);
            $r++;
            $sub = array_filter([
                !empty($p->address) && $p->address !== 'NA' ? preg_replace('/\s*\R\s*/', ', ', trim($p->address)) : null,
                !empty($p->trn) ? 'TRN: ' . $p->trn : null,
                (int) ($p->credit_days ?? 0) > 0 ? 'Credit: ' . (int) $p->credit_days . ' days' : null,
            ]);
            if ($sub) {
                $s->setCellValue("A{$r}", implode('   ·   ', $sub));
                $s->mergeCells("A{$r}:{$last}{$r}");
                $s->getStyle("A{$r}")->getFont()->setSize(9)->getColor()->setRGB(self::MUTED);
                $s->getStyle("A{$r}")->getAlignment()->setIndent(1);
                $r++;
            }

            $head = ['Date', 'Reference', 'Description', 'Debit', 'Credit'];
            if ($out) $head[] = 'Open';
            $head[] = 'Balance';
            $s->fromArray($head, null, "A{$r}");
            $this->head($s, "A{$r}:{$last}{$r}");
            $s->getStyle("D{$r}:{$last}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $r++;

            // opening
            $s->setCellValue("C{$r}", 'Opening balance as of ' . $this->nice($this->from_date));
            $s->setCellValue("{$bal}{$r}", round($a['opening'], 6));
            $s->getStyle("A{$r}:{$last}{$r}")->getFont()->setItalic(true)->getColor()->setRGB('374151');
            $first = $r;
            $r++;

            $run = $a['opening'];
            $lineFirst = $r;
            foreach ($a['rows'] as $x) {
                $d = abs((float) ($x[2] ?? 0));
                $c = abs((float) ($x[3] ?? 0));
                $rem = (float) ($x[4] ?? 0);
                $run += $out ? $rem : (float) ($x[2] ?? 0) + (float) ($x[3] ?? 0);
                $txt = trim(implode(' · ', array_filter([$x[5] ?? '', $x[6] ?? ''], fn ($v) => $v !== null && $v !== '')));
                $s->setCellValue("A{$r}", $this->d($x[0] ?? null));
                $s->setCellValueExplicit("B{$r}", (string) ($x[1] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $s->setCellValue("C{$r}", $txt);
                if ($d) $s->setCellValue("D{$r}", round($d, 6));
                if ($c) $s->setCellValue("E{$r}", round($c, 6));
                if ($out) $s->setCellValue("F{$r}", round($rem, 6));
                $s->setCellValue("{$bal}{$r}", round($run, 6));
                $s->getStyle("A{$r}:{$last}{$r}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB(self::LINE);
                $r++;
            }
            if ($a['rows']->isEmpty()) {
                $s->setCellValue("C{$r}", 'No ' . ($out ? 'open items' : 'transactions') . ' in this period.');
                $s->getStyle("C{$r}")->getFont()->getColor()->setRGB(self::MUTED);
                $r++;
            }
            $lineLast = $r - 1;

            // closing
            $s->setCellValue("C{$r}", 'Closing balance as of ' . $this->nice($this->to_date));
            if ($a['rows']->isNotEmpty()) {
                $s->setCellValue("D{$r}", round($a['debit'], 6));
                $s->setCellValue("E{$r}", round($a['credit'], 6));
            }
            $s->setCellValue("{$bal}{$r}", round($run, 6));
            $this->total($s, "A{$r}:{$last}{$r}");

            $s->getStyle("A{$first}:A{$r}")->getNumberFormat()->setFormatCode('dd-mmm-yyyy');
            $s->getStyle("A{$first}:B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $s->getStyle("C{$first}:C{$r}")->getAlignment()->setWrapText(true);
            $s->getStyle("A{$first}:{$last}{$r}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $s->getStyle("D{$first}:{$last}{$r}")->getNumberFormat()->setFormatCode($num);
            $s->getStyle("{$bal}{$first}:{$bal}{$r}")->getNumberFormat()->setFormatCode($numN);
            if ($out) $s->getStyle("F{$first}:F{$r}")->getNumberFormat()->setFormatCode($numN);

            $r += 3;
        }

        // ---- footer ----------------------------------------------------------------
        $s->setCellValue("A{$r}", 'This is a computer-generated statement and does not require a signature.');
        $s->mergeCells("A{$r}:{$last}{$r}");
        $s->getStyle("A{$r}")->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(self::MUTED);
        $r++;
        $s->setCellValue("A{$r}", 'Please check this statement and let us know of any difference.');
        $s->mergeCells("A{$r}:{$last}{$r}");
        $s->getStyle("A{$r}")->getFont()->setSize(9)->getColor()->setRGB(self::MUTED);

        // ---- print: A4 portrait, one page wide, page numbers ------------------------
        $ps = $s->getPageSetup();
        $ps->setPaperSize(PageSetup::PAPERSIZE_A4)->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $ps->setFitToWidth(1)->setFitToHeight(0);
        $ps->setPrintArea("A1:{$last}{$r}");
        $m = $s->getPageMargins();
        $m->setTop(0.5)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);
        $s->getHeaderFooter()->setOddFooter('&L&8' . str_replace('&', '&&', $company) . ' · Statement of account&R&8Page &P of &N');
        $s->setSelectedCell('A1');
    }

    private function section(Worksheet $s, int $r, string $last, string $text): void
    {
        $s->setCellValue("A{$r}", $text);
        $s->getStyle("A{$r}")->getFont()->setBold(true)->setSize(10)->getColor()->setRGB(self::ACCENT);
        $s->getStyle("A{$r}:{$last}{$r}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::ACCENT);
    }

    private function head(Worksheet $s, string $range): void
    {
        $s->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '374151']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function total(Worksheet $s, string $range): void
    {
        $s->getStyle($range)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '374151']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '374151']],
            ],
        ]);
    }
}
