<?php

namespace App\Jobs;

use App\Models\CustomerGroupCustomer;
use App\Services\SalesMarginReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GenerateSalesMarginExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Generous worker-side ceiling — this runs off-request now, so a long
    // report just takes longer in the background instead of 524-ing.
    public int $timeout = 1800;
    public int $tries   = 1;

   public function __construct(
    public string $jobId,
    public int $storeId,
    public ?string $fromDate,
    public ?string $toDate,
    public ?string $search,
    public string $reportType = 'detail', // Add report type parameter
    public ?int $customerId = null,
    public ?int $groupId = null,
    public ?int $salesExecutiveUserId = null
) {
}

public function handle(SalesMarginReportService $service): void
{
    Cache::put("sme_status_{$this->jobId}", ['status' => 'processing'], now()->addHours(3));

    try {
        // Same pattern as SalesMarginReportController::index(): resolve the
        // customer group to its member customer ids before building the query.
        $groupCustomerIds = $this->groupId
            ? CustomerGroupCustomer::where('customer_group_id', $this->groupId)->pluck('customer_id')
            : null;

        $rows = $service->buildQuery(
            $this->storeId,
            $this->fromDate,
            $this->toDate,
            $this->search,
            $this->reportType,
            $this->customerId,
            $groupCustomerIds,
            $this->salesExecutiveUserId
        )->get();
        $rows = $service->finishRows($rows, $this->storeId, $this->reportType, $this->fromDate, $this->toDate, $this->search,
            $this->customerId, $groupCustomerIds, $this->salesExecutiveUserId);   // (2026-12-04) grouped reports: weighted over the lines

        [$relativePath, $friendlyName] = $this->writeSpreadsheet($rows);

        Cache::put("sme_status_{$this->jobId}", [
            'status'   => 'done',
            'file'     => $relativePath,
            'filename' => $friendlyName,
        ], now()->addHours(3));
    } catch (\Throwable $e) {
        Cache::put("sme_status_{$this->jobId}", [
            'status' => 'failed',
            'error'  => 'Report generation failed. Please try a smaller date range or contact support.',
        ], now()->addHours(3));

        report($e);
    }
}
   private function writeSpreadsheet($rows): array
{
    $spreadsheet = new Spreadsheet();
    $sheet       = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Sales Margin');

    $dateLabel = trim(
        ($this->fromDate ? 'From ' . $this->fromDate : '') . ' ' .
        ($this->toDate   ? 'To '   . $this->toDate   : '')
    );

    // Update merge cells to include all columns (A-L now)
    $sheet->mergeCells('A1:L1');
    $sheet->setCellValue('A1', 'Sales Margin Report' . ($dateLabel ? ' | ' . $dateLabel : ''));
    $sheet->getStyle('A1')->applyFromArray([
        'font'      => ['bold' => true, 'size' => 13, 'name' => 'Arial'],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);
    $sheet->getRowDimension(1)->setRowHeight(22);

    $sheet->mergeCells('A2:L2');
    $sheet->setCellValue('A2', 'Generated: ' . now()->format('d-M-Y H:i'));
    $sheet->getStyle('A2')->applyFromArray([
        'font'      => ['italic' => true, 'size' => 9, 'name' => 'Arial', 'color' => ['rgb' => '666666']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    ]);

    $headerRow = 4;
    $headers   = [
        'A' => 'Date',
        'B' => 'Invoice No',
        'C' => ['customer' => 'Customer', 'salesman' => 'Sales executive'][$this->reportType] ?? 'Product',
        'D' => 'Unit', // NEW: Added Unit column
        'E' => 'Revenue (AED)',
        'F' => 'COGS (AED)',
        'G' => 'Margin (AED)',
        'H' => 'Margin %',
        'I' => 'Qty',
        'J' => 'Wtd Avg COGS/Unit',
        'K' => 'Wtd Avg COGS',
        'L' => 'Cost Reference'
    ];

    foreach ($headers as $col => $label) {
        $sheet->setCellValue($col . $headerRow, $label);
    }
    $sheet->getStyle("A{$headerRow}:L{$headerRow}")->applyFromArray([
        'font'      => ['bold' => true, 'name' => 'Arial', 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
        'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2D4099']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
    ]);
    $sheet->getRowDimension($headerRow)->setRowHeight(18);

    $dataStart = $headerRow + 1;
    $rowNum    = $dataStart;
    $zebra     = false;

    foreach ($rows as $row) {
        $zebra = !$zebra;
        $sheet->setCellValue('A' . $rowNum, $row->in_date ?? '');
        $sheet->setCellValue('B' . $rowNum, $row->invoice_no ?? '');
        $sheet->setCellValue('C' . $rowNum, $row->product_name ?? '');
        $sheet->setCellValue('D' . $rowNum, $row->unit ?? ''); // NEW: Set Unit
        $sheet->setCellValue('E' . $rowNum, (float) ($row->sales_revenue ?? 0));
        $sheet->setCellValue('F' . $rowNum, (float) ($row->cogs ?? 0));
        $sheet->setCellValue('G' . $rowNum, (float) ($row->margin ?? 0));
        $sheet->setCellValue('H' . $rowNum,
            $row->margin_pct !== null ? (float) $row->margin_pct / 100 : null);
        $sheet->setCellValue('I' . $rowNum, (float) ($row->quantity ?? 0));
        $sheet->setCellValue('J' . $rowNum,
            $row->weighted_avg_cogs !== null ? (float) $row->weighted_avg_cogs : null);
        $sheet->setCellValue('K' . $rowNum,
            $row->weighted_avg_cogs_total !== null ? (float) $row->weighted_avg_cogs_total : null);
        $sheet->setCellValue('L' . $rowNum, $row->cost_reference ?? '');

        $sheet->getStyle("A{$rowNum}:L{$rowNum}")->applyFromArray([
            'font'    => ['name' => 'Arial', 'size' => 10],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $zebra ? 'F5F7FF' : 'FFFFFF']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'CCCCCC']]],
        ]);

        if ((float) ($row->margin ?? 0) < 0) {
            $sheet->getStyle("G{$rowNum}:H{$rowNum}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFE5E5']],
                'font' => ['color' => ['rgb' => 'CC0000'], 'bold' => true],
            ]);
        }
        $rowNum++;
    }

    $lastData = $rowNum - 1;
    $totRow   = null;

    if ($lastData >= $dataStart) {
        $totRow = $rowNum;
        $sheet->setCellValue('C' . $totRow, 'TOTAL');
        // Skip Unit column (D) for total - leave empty or set to "VARIOUS"
        $sheet->setCellValue('D' . $totRow, 'VARIOUS'); // NEW: Show VARIOUS for unit in total row
        $sheet->setCellValue('E' . $totRow, "=SUM(E{$dataStart}:E{$lastData})");
        $sheet->setCellValue('F' . $totRow, "=SUM(F{$dataStart}:F{$lastData})");
        $sheet->setCellValue('G' . $totRow, "=SUM(G{$dataStart}:G{$lastData})");
        $sheet->setCellValue('H' . $totRow, "=IF(E{$totRow}=0,\"\",(G{$totRow}/E{$totRow}))");
        $sheet->setCellValue('I' . $totRow, "=SUM(I{$dataStart}:I{$lastData})");
        $sheet->setCellValue('J' . $totRow, "=IF(I{$totRow}=0,\"\",F{$totRow}/I{$totRow})");
        $sheet->setCellValue('K' . $totRow, "=SUM(K{$dataStart}:K{$lastData})");
        $sheet->getStyle("A{$totRow}:L{$totRow}")->applyFromArray([
            'font'    => ['bold' => true, 'name' => 'Arial', 'size' => 10],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8EBF7']],
            'borders' => [
                'top'    => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '2D4099']],
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '2D4099']],
            ],
        ]);
    }

    $endRow = $totRow ?? $lastData;
    $sheet->getStyle("A{$dataStart}:A{$lastData}")->getNumberFormat()->setFormatCode('dd-mmm-yy');
    $sheet->getStyle("E{$dataStart}:G{$endRow}")->getNumberFormat()->setFormatCode('#,##0.00;(#,##0.00);"-"');
    $sheet->getStyle("H{$dataStart}:H{$endRow}")->getNumberFormat()->setFormatCode('0.00%;(0.00%);"-"');
    $sheet->getStyle("I{$dataStart}:I{$endRow}")->getNumberFormat()->setFormatCode('#,##0.000');
    $sheet->getStyle("J{$dataStart}:J{$endRow}")->getNumberFormat()->setFormatCode('#,##0.0000;(#,##0.0000);"-"');
    $sheet->getStyle("K{$dataStart}:K{$endRow}")->getNumberFormat()->setFormatCode('#,##0.00;(#,##0.00);"-"');
    $sheet->getStyle("E{$dataStart}:K{$endRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

    // Update column widths
    foreach ([
        'A' => 12,  // Date
        'B' => 14,  // Invoice No
        'C' => 42,  // Product
        'D' => 12,  // Unit (NEW)
        'E' => 16,  // Revenue
        'F' => 16,  // COGS
        'G' => 16,  // Margin
        'H' => 12,  // Margin %
        'I' => 10,  // Qty
        'J' => 18,  // Wtd Avg COGS/Unit
        'K' => 16,  // Wtd Avg COGS
        'L' => 40   // Cost Reference
    ] as $c => $w) {
        $sheet->getColumnDimension($c)->setWidth($w);
    }

    $sheet->freezePane('A' . $dataStart);
    $sheet->setAutoFilter("A{$headerRow}:L{$headerRow}");

    $fname = 'Sales_Margin_' . ($this->fromDate ?: 'all') . '_' . now()->format('Ymd') . '.xlsx';
    $relativePath = 'exports/' . $this->jobId . '.xlsx';

    $writer = new Xlsx($spreadsheet);
    $tmpFile = tempnam(sys_get_temp_dir(), 'sme_');
    $writer->save($tmpFile);
    Storage::disk('local')->put($relativePath, file_get_contents($tmpFile));
    @unlink($tmpFile);

    return [$relativePath, $fname];
}
}
