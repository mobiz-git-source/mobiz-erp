<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class StockReportExport implements FromView, ShouldAutoSize
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function view(): View
{
    $controller = app(\App\Http\Controllers\MobizErpController::class);   // (2026-11-16) StockMovementReportController merged

    $stockReport = $controller->stockMoveRpt_getStockReport($this->request);

    return view('exports.stock_movement_excel', [
        'stockReport' => $stockReport,
        'from_date'   => $this->request->from_date,
        'to_date'     => $this->request->to_date,
    ]);
}
}