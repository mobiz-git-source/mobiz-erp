<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class EmployeeOpeningBalanceExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithEvents
{
    protected $invoices;
    protected $currencyDecimals;


    public function __construct($invoices , $currencyDecimals = 2)
    {
        $this->invoices = $invoices;
        $this->currencyDecimals = $currencyDecimals;
    }

    /**
     * Data source for the export.
     */
    public function collection()
    {
        return collect($this->invoices);
    }

    /**
     * Column headings.
     */
    public function headings(): array
    {
        return ['No', 'Date', 'Employee', 'Invoice Number', 'Balance Amount', 'Narration', 'Status'];
    }

    /**
     * Map each invoice row into the export row.
     */
    public function map($pay): array
    {
        static $rowNo = 0;
        $rowNo++;

        $employeeName = '';
        foreach ($pay->employee as $emp) {
            $employeeName .= $emp->name . ' ';
        }

        return [
            $rowNo,
            $pay->invoice_date,
            trim($employeeName),
            $pay->invoice_no,
            number_format((float) $pay->balance_amount, $this->currencyDecimals, '.', ''),

            $pay->narration,
            $pay->is_paid == 0 ? 'Open' : 'Paid',
        ];
    }

    /**
     * Header row styling.
     */
    public function styles($sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }

    /**
     * Extra formatting applied after the sheet is built:
     * borders, right-aligned amount column, frozen header row,
     * and conditional row highlighting for paid/adjusted records.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet   = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();
                $lastCol = $sheet->getHighestColumn(); // expected: G

                // Borders for the whole data range
                $sheet->getStyle("A1:{$lastCol}{$lastRow}")
                    ->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // Right-align the Balance Amount column (E)
                $sheet->getStyle("E2:E{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Number format for Balance Amount column


// NEW code:
$decimalFormat = '#,##0.' . str_repeat('0', $this->currencyDecimals);
$sheet->getStyle("E2:E{$lastRow}")
    ->getNumberFormat()->setFormatCode($decimalFormat);

                // Center-align No and Status columns
                $sheet->getStyle("A2:A{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G2:G{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Keep data rows white (no conditional row coloring)
                $sheet->getStyle("A2:{$lastCol}{$lastRow}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('FFFFFF');

                // Freeze header row so it stays visible while scrolling
                $sheet->freezePane('A2');

                // Set a sensible row height for the header
                $sheet->getRowDimension(1)->setRowHeight(20);
            },
        ];
    }
}
