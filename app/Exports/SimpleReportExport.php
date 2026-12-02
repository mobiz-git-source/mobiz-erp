<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * A plain report sheet: title, one line of filters, a header row, the rows (last row = totals).
 * Used by the work center batch cost and productivity reports (2026-11-06).
 */
class SimpleReportExport implements FromArray, WithTitle, WithEvents, ShouldAutoSize
{
    public function __construct(
        protected string $title,
        protected string $subtitle,
        protected array $headings,
        protected array $rows,
        protected bool $lastRowIsTotal = true
    ) {
    }

    public function array(): array
    {
        return array_merge([[$this->title], [$this->subtitle], [], $this->headings], $this->rows);
    }

    public function title(): string
    {
        return mb_substr($this->title, 0, 31);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($this->headings)));
                $sheet->mergeCells("A1:{$last}1");
                $sheet->mergeCells("A2:{$last}2");
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle("A4:{$last}4")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE8EAF6']],
                ]);
                $end = 4 + count($this->rows);
                if ($this->lastRowIsTotal && $this->rows) {
                    $sheet->getStyle("A{$end}:{$last}{$end}")->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF1F8E9']],
                    ]);
                }
                $sheet->freezePane('A5');
            },
        ];
    }
}
