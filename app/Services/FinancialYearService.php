<?php

namespace App\Services;

use App\Models\FinancialYear;
use Exception;

class FinancialYearService
{
    public function validateFinancialYear($storeId, $transactionDate)
    {
        $fy = FinancialYear::where('store_id', $storeId)
            ->where('start_date', '<=', $transactionDate)
            ->where('end_date', '>=', $transactionDate)
            ->where('status', 'active')
            ->first();

        if (!$fy) {
            throw new Exception('Financial year not found or closed.');
        }

        return $fy;
    }

    //  protected $financialYearService;

    // // You NEED this constructor to inject the service
    // public function __construct(FinancialYearService $financialYearService)
    // {
    //     $this->financialYearService = $financialYearService;
    // }

    // public function store(Request $request)
    // {
    //     // NOW it works because $this->financialYearService is injected
    //     $fy = $this->financialYearService->validateFinancialYear($storeId, $date);
    // }
}
