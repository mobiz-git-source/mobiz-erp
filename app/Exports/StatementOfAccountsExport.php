<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class StatementOfAccountsExport implements FromArray, WithStyles, ShouldAutoSize, WithEvents
{
    protected $report_data;
    protected $opening;
    protected $customer;
    protected $from_date;
    protected $to_date;
    protected $report_type;

    public function __construct(
        $report_data,
        $opening,
        $customer,
        $from_date,
        $to_date,
        $report_type = 'all'
    ) {
        $this->report_data = $report_data;
        $this->opening = $opening;
        $this->customer = $customer;
        $this->from_date = $from_date;
        $this->to_date = $to_date;
        $this->report_type = $report_type;
    }

   public function array(): array
{
    $rows = [];

    // Table header
    $rows[] = [
        'Date',
        'Reference',
        'Other Reference | Narration',
        'Debit',
        'Credit',
        'Balance',
        'Running Balance'
    ];

    $runningBalance = $this->opening ?? 0;

    // Opening balance row
    $rows[] = [
        '',
        '',
        'Opening Balance:',
        '',
        '',
        $this->opening ?? 0,
        ''
    ];

    foreach ($this->report_data as $row) {

        $date = !empty($row[0]) ? sys_date($row[0]) : '';
        $reference = $row[1] ?? '';
        $debit = $row[2] ?? 0;
        $credit = $row[3] ?? 0;
        $balanceAmount = $row[4] ?? 0;

        $otherRef = $row[5] ?? '';
        $narration = $row[6] ?? '';

        $displayRef = $otherRef ?: $narration;

        // Running Balance
        $runningBalance += ($this->report_type === 'outstanding') ? $balanceAmount : ($debit + $credit);

        $rows[] = [
            $date,
            $reference,
            $displayRef,
            $debit,
            abs($credit), // CHANGE: Use abs() to show positive credit values
            $balanceAmount,
            $runningBalance
        ];
    }

    return $rows;
}

    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                // Both All and Outstanding reports now use a From/To date filter,
                // so both get the date-range row.
                $insertedRows = 5;

                // Insert header rows
                $sheet->insertNewRowBefore(1, $insertedRows);

                // =========================
                // MAIN TITLE
                // =========================

                $sheet->setCellValue('A1', 'STATEMENT OF ACCOUNTS');

                $sheet->mergeCells('A1:G1');

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 16
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER
                    ]
                ]);

                // =========================
                // CUSTOMER HEADER
                // =========================

                $sheet->setCellValue('A2', 'Customer: ' . $this->customer->name);

                $sheet->mergeCells('A2:G2');

                $sheet->getStyle('A2')
                    ->getFont()
                    ->setBold(true);

                // Address (Merged + Wrapped)

                $sheet->setCellValue(
                    'A3',
                    'Address: ' . ($this->customer->address ?? '')
                );

                $sheet->mergeCells('A3:G3');

                $sheet->getStyle('A3')
                    ->getAlignment()
                    ->setWrapText(true);

                // Date Range — applies to both All and Outstanding reports
                $sheet->setCellValue(
                    'A4',
                    'From: ' . sys_date($this->from_date) .
                    '   To: ' . sys_date($this->to_date)
                );

                $sheet->mergeCells('A4:G4');

                // =========================
                // ROW POSITIONS
                // =========================

                $headerRow = 6;
                $openingRow = 7;
                $dataStartRow = 8;

                $highestRow = $sheet->getHighestRow();

                // =========================
                // FIX COLUMN WIDTHS
                // =========================

                $sheet->getColumnDimension('A')->setWidth(14);
                $sheet->getColumnDimension('B')->setWidth(18);
                $sheet->getColumnDimension('C')->setWidth(40);
                $sheet->getColumnDimension('D')->setWidth(15);
                $sheet->getColumnDimension('E')->setWidth(15);
                $sheet->getColumnDimension('F')->setWidth(18);
                $sheet->getColumnDimension('G')->setWidth(20);

                // =========================
                // RESET ALL BOLD
                // =========================

                $sheet->getStyle("A1:G{$highestRow}")
                    ->getFont()
                    ->setBold(false);

                // =========================
                // TABLE HEADER STYLE
                // =========================

                $sheet->getStyle("A{$headerRow}:G{$headerRow}")
                    ->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => 'FFFFFF']
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => [
                                'rgb' => '2F5597'
                            ]
                        ]
                    ]);

                // =========================
                // OPENING ROW BOLD
                // =========================

                if ($openingRow) {
                    $sheet->getStyle("A{$openingRow}:G{$openingRow}")
                        ->getFont()
                        ->setBold(true);
                }

                // =========================
                // BORDERS
                // =========================

                $sheet->getStyle("A{$headerRow}:G{$highestRow}")
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);

                // =========================
                // ALIGNMENT
                // =========================

                $sheet->getStyle("A{$dataStartRow}:C{$highestRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle("D{$dataStartRow}:G{$highestRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // =========================
                // NUMBER FORMAT
                // =========================

                $numberFormatStartRow = $openingRow ?? $dataStartRow;

                $sheet->getStyle("D{$numberFormatStartRow}:G{$highestRow}")
                    ->getNumberFormat()
                    ->setFormatCode('#,##0.00');

                // =========================
                // WRAP NARRATION COLUMN
                // =========================

                $sheet->getStyle("C{$dataStartRow}:C{$highestRow}")
                    ->getAlignment()
                    ->setWrapText(true);
            }
        ];
    }
}