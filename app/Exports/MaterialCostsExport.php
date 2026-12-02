<?php

namespace App\Exports;

use App\Models\MaterialCost;
use App\Models\Currancy;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class MaterialCostsExport implements
    FromQuery,
    WithHeadings,
    WithMapping,
    ShouldAutoSize,
    WithStyles,
    WithCustomStartCell,
    WithEvents
{
    protected $itemId;
    protected $productType;
    protected $entryType;
    protected $currencyDecimals;
    protected $rowNumber = 0;

    /**
     * @param int|null    $itemId       product_id filter
     * @param string|null $productType  product_type filter (string, from products table)
     * @param string|null $entryType    entry_type filter ('system' | 'manual')
     */
    public function __construct($itemId = null, $productType = null, $entryType = null)
    {
        $this->itemId           = $itemId;
        $this->productType      = $productType;
        $this->entryType        = $entryType;

        $this->currencyDecimals = Currancy::Store()
            ->where('is_default', 1)
            ->whereNull('deleted_at')
            ->value('no_of_decimals') ?? 2;
    }

    /**
     * Base query — mirrors the DataTable filters.
     */
    public function query()
    {
        return MaterialCost::with([
                'product:id,name,code,product_type',
                'unit:id,name',
                'purchase:id,invoice_no',
            ])
            ->where('store_id', Auth::user()->store_id)
            ->whereNull('deleted_at')   // purchase copies soft-deleted 2026-11-11 (costs read from the purchase)
            ->when($this->itemId, function ($q) {
                $q->where('item_id', $this->itemId);
            })
            ->when($this->productType, function ($q) {
                // product_type lives on the products table
                $q->whereHas('product', function ($p) {
                    $p->where('product_type', $this->productType);
                });
            })
            ->when($this->entryType, function ($q) {
                $q->where('entry_type', $this->entryType);
            })
            ->orderBy('in_date', 'desc')
            ->orderBy('id', 'desc');
    }

    /**
     * Headings for the exported sheet.
     */
    public function headings(): array
    {
        return [
            'Date',
            'Item',
         
            'Product Type',
            'Unit',
            'Quantity',
            'Total Value',
            'WAC',
            'Type',
            'Reference',
            'Notes',
        ];
    }

    /**
     * Map each MaterialCost row to an export row.
     */
    public function map($cost): array
    {
        // Reference resolution — same logic as the DataTable
        if ($cost->purchase && $cost->purchase->invoice_no) {
            $reference = 'Invoice #' . $cost->purchase->invoice_no;
        } elseif ($cost->reference_type) {
            $reference = ucfirst(str_replace('_', ' ', $cost->reference_type));
        } else {
            $reference = '';
        }

        return [
            $cost->in_date ? \Carbon\Carbon::parse($cost->in_date)->format('Y-m-d') : '',
            optional($cost->product)->name         ?? 'N/A',
            optional($cost->product)->product_type ?? 'N/A',
            optional($cost->unit)->name            ?? 'N/A',
            (float) $cost->quantity,
            (float) $cost->total_value,
            (float) $cost->current_wac,
            $cost->entry_type ? ucfirst($cost->entry_type) : 'System',
            $reference,
            $cost->notes ?? '',
        ];
    }

    /**
     * Title row goes in A1 so we can style row 1 and put headings in row 3.
     */
    public function startCell(): string
    {
        return 'A3';
    }

    /**
     * Apply borders / zebra striping via styles.
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Header row (row 3)
            3 => [
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4F5BD5'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * Register events to:
     *  - Add a title in row 1
     *  - Style the header row height
     *  - Apply currency / number formats
     *  - Add outer border
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // --- Title row ---
                $sheet->mergeCells('A1:K1');
                $sheet->setCellValue('A1', 'Material Costs Report');
                $sheet->getStyle('A1')->applyFromArray([
                    'font' => [
                        'bold'  => true,
                        'size'  => 14,
                        'color' => ['rgb' => '343A40'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);

                // --- Subtitle (generated on) ---
                $sheet->mergeCells('A2:K2');
                $sheet->setCellValue('A2', 'Generated on: ' . now()->format('Y-m-d H:i'));
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => [
                        'italic' => true,
                        'size'   => 10,
                        'color'  => ['rgb' => '6C757D'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                    ],
                ]);

                // --- Header row height ---
                $sheet->getRowDimension(3)->setRowHeight(20);

                // --- Determine data range ---
                $lastDataRow = $sheet->getHighestRow();

                // --- Currency format for Total Value (G) and WAC (H) ---
                $currencyFormat = '#,##0.' . str_repeat('0', $this->currencyDecimals);

                if ($lastDataRow >= 4) {
                    $sheet->getStyle("G4:G{$lastDataRow}")
                          ->getNumberFormat()
                          ->setFormatCode($currencyFormat);

                    $sheet->getStyle("H4:H{$lastDataRow}")
                          ->getNumberFormat()
                          ->setFormatCode($currencyFormat);

                    $sheet->getStyle("F4:F{$lastDataRow}")
                          ->getNumberFormat()
                          ->setFormatCode('#,##0.000');

                    // Align numeric columns to the right
                    $sheet->getStyle("F4:H{$lastDataRow}")
                          ->getAlignment()
                          ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }

                // --- Outer border around the whole table ---
                $sheet->getStyle("A3:K{$lastDataRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => 'DEE2E6'],
                        ],
                    ],
                ]);

                // --- Freeze the header row ---
                $sheet->freezePane('A4');

                // --- Auto filter ---
                $sheet->setAutoFilter("A3:K{$lastDataRow}");
            },
        ];
    }
}