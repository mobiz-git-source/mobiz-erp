<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Mobile\Models\Trademark;
use App\Mobile\Models\ClassMaster;
 use Illuminate\Support\Facades\DB;
 
class TrademarkdashboardController extends Controller
{
    public function getDashboardData(): JsonResponse
    {
        // Get real data but maintain the same response format
        $data = [
            'summary' => [
                'total_trademarks' => Trademark::count(),
                'pending_applications' => Trademark::where('status', 'Under Examination')->count(),
                'approved_marks' => Trademark::where('status', 'Registered')->count(),
                'renewals_due' => Trademark::whereNotNull('renewal_date')
                    ->where('renewal_date', '<=', now()->addDays(30))
                    ->where('renewal_date', '>', now())
                    ->count()
            ],
            
        ];

        return response()->json([
            'success' => true,
            'message' => 'Dashboard data retrieved successfully',
            'data' => $data
        ]);
    }

    /**
     * Get trademark portfolio data
     */
    public function getTrademarkPortfolio(): JsonResponse
    {
        // Get real trademarks from database
        $dbTrademarks = Trademark::with(['customer', 'classMaster'])
            ->orderBy('id', 'desc')
            ->get();

        // Transform to match the expected response format
        $trademarks = [];
        foreach ($dbTrademarks as $index => $trademark) {
            $trademarks[] = [
                'id' => $trademark->id,
                'name' => $trademark->trademark,
                'class_number' => $trademark->classMaster ? $trademark->classMaster->name : (string)$trademark->class_id,
                'country' => $trademark->country,
                'status' => $trademark->status,
                'application_date' => $trademark->application_date ? $trademark->application_date->format('m/d/Y') : '',
                'renewal_date' => $trademark->renewal_date ? $trademark->renewal_date->format('m/d/Y') : '',
            ];
        }

        // Get filter options from database
        $filters = [
            'countries' => Trademark::distinct()->whereNotNull('country')->pluck('country')->toArray(),
            'statuses' => Trademark::getStatuses(), // Use model's statuses
            'classes' => ClassMaster::pluck('name')->toArray()
        ];

        
        return response()->json([
            'success' => true,
            'message' => 'Trademark portfolio retrieved successfully',
            'data' => [
                'trademarks' => $trademarks,
                'total' => count($trademarks),
                'filters' => $filters,
                'pagination' => [
                    'current_page' => 1,
                    'total_pages' => 1,
                    'per_page' => 10
                ]
            ]
        ]);
    }
   

public function getCountrySummary(): JsonResponse
{
    $summary = Trademark::select('country', DB::raw('COUNT(*) as total'))
        ->whereNotNull('country')
        ->groupBy('country')
        ->orderBy('total', 'desc')
        ->get();

    // Format as "India4" if needed
    $formatted = $summary->map(function ($row) {
        return [
            'country' => $row->country,
            'count' => $row->total,
            'label' => $row->country . ' ' . $row->total 
        ];
    });

    return response()->json([
        'success' => true,
        'message' => 'Country summary retrieved successfully',
        'data' => $formatted
    ]);
}

}