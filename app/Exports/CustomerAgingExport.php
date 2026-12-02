<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class CustomerAgingExport implements FromArray, WithEvents, WithColumnWidths
{
    protected array $data;
    protected array $grandTotals;
    protected string $viewType;
    protected string $agingType;
    protected array $monthBuckets;
    protected $store;
    protected ?string $asOnDate;
    protected bool $isProvinceFilterApplied;
    protected array $groupedByProvince;
    protected int $currencyDecimals; // Add this property

    protected array $rows = [];
    protected int $headerRow = 4;
    protected array $customerTotalRows = [];
    protected array $provinceTotalRows = [];
    protected ?int $grandTotalRow = null;
    protected int $columnCount = 0;

    protected int $balanceCol;
    protected ?int $daysCol = null;
    protected int $bucketStartCol;

    public function __construct(
        array $data,
        array $grandTotals,
        string $viewType,
        string $agingType,
        array $monthBuckets,
        $store,
        ?string $asOnDate,
        bool $isProvinceFilterApplied = false,
        array $groupedByProvince = [],
        int $currencyDecimals = 2 // Add this parameter with default
    ) {
        $this->data = $data;
        $this->grandTotals = $grandTotals;
        $this->viewType = $viewType;
        $this->agingType = $agingType;
        $this->monthBuckets = $monthBuckets;
        $this->store = $store;
        $this->asOnDate = $asOnDate;
        $this->isProvinceFilterApplied = $isProvinceFilterApplied;
        $this->groupedByProvince = $groupedByProvince;
        $this->currencyDecimals = $currencyDecimals; // Set the property

        if ($this->viewType !== 'summary') {
            $this->balanceCol = 5;
            $this->daysCol = 6;
            $this->bucketStartCol = 7;
        } else {
            $this->balanceCol = 3;
            $this->bucketStartCol = 4;
        }
    }

    // Helper method to format numbers with dynamic decimals
    protected function formatNumber($value): string
    {
        return number_format($value, $this->currencyDecimals, '.', '');
    }

    public function array(): array
    {
        $rows = [];

        $companyName = $this->store->invoice_company_name ?? $this->store->name ?? 'Company';
        $rows[] = [$companyName];
        $rows[] = ['Customer Ageing Report (' . ucfirst($this->agingType) . ' - ' . ucfirst($this->viewType) . ')'];
        $rows[] = [
            'As on Date: ' . ($this->asOnDate ?: 'All'),
            '',
            'Generated: ' . now()->format('d-m-Y H:i'),
        ];

        // Header row
        $headers = ['Customer Name'];
        if ($this->viewType !== 'summary') {
            $headers[] = 'Invoice Date';
            $headers[] = 'Invoice No';
        }
        $headers[] = 'Sales Executive';
        $headers[] = 'Balance';
        if ($this->viewType !== 'summary') {
            $headers[] = 'Days';
        }

        if ($this->agingType === 'monthwise' && !empty($this->monthBuckets)) {
            foreach ($this->monthBuckets as $bucket) {
                $headers[] = $bucket['display'];
            }
            $headers[] = 'Older';
        } else {
            foreach (aging_buckets() as $b) $headers[] = str_replace('–', '-', $b['label']);   // (2026-11-29) per company
        }

        $this->columnCount = count($headers);
        $this->headerRow = count($rows) + 1;
        $rows[] = $headers;

        // Check if province filter is applied
        if ($this->isProvinceFilterApplied && !empty($this->groupedByProvince)) {
            foreach ($this->groupedByProvince as $provinceGroup) {
                // Province Header Row
                if ($this->viewType === 'summary') {
                    $provinceRow = [
                        $provinceGroup['province_name'],
                        '',
                        $this->formatNumber($provinceGroup['totals']['balance'] ?? 0),
                    ];
                    $provinceRow = array_merge($provinceRow, $this->bucketColumnsForTotal($provinceGroup['totals']));
                } else {
                    $provinceRow = [
                        $provinceGroup['province_name'],
                        '',
                        '',
                        '',
                        '',
                        '',
                    ];
                    $provinceRow = array_merge($provinceRow, $this->emptyBucketColumns());
                }
                
                while (count($provinceRow) < $this->columnCount) {
                    $provinceRow[] = '';
                }
                $rows[] = $provinceRow;
                $this->provinceTotalRows[] = count($rows);

                // Customer rows under this province
                foreach ($provinceGroup['customers'] as $cust) {
                    if ($this->viewType !== 'summary') {
                        foreach ($cust['invoices'] as $inv) {
                            $line = [
                                $cust['name'],
                                $inv['invoice_date'] ?? '',
                                (string) ($inv['invoice_no'] ?? ''),
                                $cust['salesman'] ?? '',
                                $this->formatNumber($inv['unpaid'] ?? 0),
                                $inv['days'] ?? '',
                            ];
                            $rows[] = array_merge($line, $this->bucketColumnsForInvoice($inv));
                        }

                        if (!empty($cust['invoices'])) {
                            $subtotal = [
                                $cust['name'] . ' - Total',
                                '',
                                '',
                                '',
                                $this->formatNumber($cust['total']['balance'] ?? 0),
                                '',
                            ];
                            $rows[] = array_merge($subtotal, $this->bucketColumnsForTotal($cust['total']));
                            $this->customerTotalRows[] = count($rows);
                        }
                    } else {
                        if (($cust['total']['balance'] ?? 0) != 0) {
                            $line = [
                                $cust['name'],
                                $cust['salesman'] ?? '',
                                $this->formatNumber($cust['total']['balance'] ?? 0),
                            ];
                            $rows[] = array_merge($line, $this->bucketColumnsForTotal($cust['total']));
                        }
                    }
                }
            }
        } else {
            // Original display without province grouping
            foreach ($this->data as $cust) {
                if ($this->viewType !== 'summary') {
                    foreach ($cust['invoices'] as $inv) {
                        $line = [
                            $cust['name'],
                            $inv['invoice_date'] ?? '',
                            (string) ($inv['invoice_no'] ?? ''),
                            $cust['salesman'] ?? '',
                            $this->formatNumber($inv['unpaid'] ?? 0),
                            $inv['days'] ?? '',
                        ];
                        $rows[] = array_merge($line, $this->bucketColumnsForInvoice($inv));
                    }

                    if (!empty($cust['invoices'])) {
                        $subtotal = [
                            $cust['name'] . ' - Total',
                            '',
                            '',
                            '',
                            $this->formatNumber($cust['total']['balance'] ?? 0),
                            '',
                        ];
                        $rows[] = array_merge($subtotal, $this->bucketColumnsForTotal($cust['total']));
                        $this->customerTotalRows[] = count($rows);
                    }
                } else {
                    if (($cust['total']['balance'] ?? 0) != 0) {
                        $line = [
                            $cust['name'],
                            $cust['salesman'] ?? '',
                            $this->formatNumber($cust['total']['balance'] ?? 0),
                        ];
                        $rows[] = array_merge($line, $this->bucketColumnsForTotal($cust['total']));
                    }
                }
            }
        }

        // Grand total
        if (($this->grandTotals['balance'] ?? 0) != 0) {
            if ($this->viewType !== 'summary') {
                $grand = ['Grand Total', '', '', '', $this->formatNumber($this->grandTotals['balance'] ?? 0), ''];
            } else {
                $grand = ['Grand Total', '', $this->formatNumber($this->grandTotals['balance'] ?? 0)];
            }
            $rows[] = array_merge($grand, $this->bucketColumnsForTotal($this->grandTotals));
            $this->grandTotalRow = count($rows);
        }

        $this->rows = $rows;

        return $rows;
    }

    protected function emptyBucketColumns(): array
    {
        $cols = [];
        $count = $this->agingType === 'monthwise' ? count($this->monthBuckets) + 1 : count(aging_buckets());
        for ($i = 0; $i < $count; $i++) {
            $cols[] = '';
        }
        return $cols;
    }

    protected function bucketColumnsForInvoice(array $inv): array
    {
        $cols = [];

        if ($this->agingType === 'monthwise' && !empty($this->monthBuckets)) {
            foreach ($this->monthBuckets as $key => $bucket) {
                $cols[] = (isset($inv['bucket']) && $inv['bucket'] === $key) 
                    ? $this->formatNumber($inv['unpaid'] ?? 0) 
                    : '';
            }
            $cols[] = (isset($inv['bucket']) && $inv['bucket'] === 'older') 
                ? $this->formatNumber($inv['unpaid'] ?? 0) 
                : '';
        } else {
            foreach (array_keys(aging_buckets()) as $bucket) {
                $cols[] = (isset($inv['bucket']) && $inv['bucket'] === $bucket) 
                    ? $this->formatNumber($inv['unpaid'] ?? 0) 
                    : '';
            }
        }

        return $cols;
    }

    protected function bucketColumnsForTotal(array $total): array
    {
        $cols = [];

        if ($this->agingType === 'monthwise' && !empty($this->monthBuckets)) {
            foreach ($this->monthBuckets as $key => $bucket) {
                $cols[] = $this->formatNumber($total[$key] ?? 0);
            }
            $cols[] = $this->formatNumber($total['older'] ?? 0);
        } else {
            foreach (array_keys(aging_buckets()) as $bucket) {
                $cols[] = $this->formatNumber($total[$bucket] ?? 0);
            }
        }

        return $cols;
    }

    public function columnWidths(): array
    {
        $widths = ['A' => 32];

        if ($this->viewType !== 'summary') {
            $widths['B'] = 14;
            $widths['C'] = 16;
            $widths['D'] = 20;
            $widths['E'] = 14;
            $widths['F'] = 9;
        } else {
            $widths['B'] = 20;
            $widths['C'] = 14;
        }

        return $widths;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastCol = Coordinate::stringFromColumnIndex($this->columnCount);
                $lastRow = count($this->rows);

                // Title rows
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->mergeCells("A2:{$lastCol}2");
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle("A3:{$lastCol}3")->getFont()->setItalic(true)->setSize(9);

                // Header row
                $headerRange = "A{$this->headerRow}:{$lastCol}{$this->headerRow}";
                $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $sheet->getStyle($headerRange)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('3F3A82');
                $sheet->getStyle($headerRange)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension($this->headerRow)->setRowHeight(20);

                $sheet->freezePane('A' . ($this->headerRow + 1));

                // Borders
                $sheet->getStyle("A{$this->headerRow}:{$lastCol}{$lastRow}")
                    ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

                // Province header rows - blue background
                foreach ($this->provinceTotalRows as $rowNum) {
                    $range = "A{$rowNum}:{$lastCol}{$rowNum}";
                    $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                    $sheet->getStyle($range)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('1E3A5F');
                    $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                }

                // Money columns - Use dynamic number format based on currency decimals
                $moneyCols = array_merge([$this->balanceCol], range($this->bucketStartCol, $this->columnCount));
                
                // Create the number format string based on decimals
                $formatString = '#,##0';
                if ($this->currencyDecimals > 0) {
                    $formatString .= '.' . str_repeat('0', $this->currencyDecimals);
                }
                
                foreach ($moneyCols as $c) {
                    $colLetter = Coordinate::stringFromColumnIndex($c);
                    $range = "{$colLetter}" . ($this->headerRow + 1) . ":{$colLetter}{$lastRow}";
                    $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $sheet->getStyle($range)->getNumberFormat()->setFormatCode($formatString);
                }

                // Days column
                if ($this->daysCol) {
                    $colLetter = Coordinate::stringFromColumnIndex($this->daysCol);
                    $sheet->getStyle("{$colLetter}" . ($this->headerRow + 1) . ":{$colLetter}{$lastRow}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                // Customer subtotal rows
                foreach ($this->customerTotalRows as $rowNum) {
                    $range = "A{$rowNum}:{$lastCol}{$rowNum}";
                    $sheet->getStyle($range)->getFont()->setBold(true);
                    $sheet->getStyle($range)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('DCDCF0');
                }

                // Grand total row
                if ($this->grandTotalRow) {
                    $range = "A{$this->grandTotalRow}:{$lastCol}{$this->grandTotalRow}";
                    $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                    $sheet->getStyle($range)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('3F3A82');
                }
            },
        ];
    }
}