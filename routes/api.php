<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MobizErpController;   // print-job routes were in ProductionController (merged 2026-11-04)

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::Post('attendances_post',[MobizErpController::class, 'api_attendanceStore']);
Route::Post('add_out_customer',[MobizErpController::class, 'api_add_out_customer']);
Route::Post('add_in_customer',[MobizErpController::class, 'api_add_in_customer']);
Route::Post('add_product_master',[MobizErpController::class, 'api_add_product_master']);
Route::Post('add_purchase',[MobizErpController::class, 'api_add_purchase']);
Route::Post('add_update_customer_balance',[MobizErpController::class, 'api_add_update_customer_balance']);
Route::Post('add_receipt_allocation',[MobizErpController::class, 'api_add_receipt_allocation']);
Route::Post('van_transafer',[MobizErpController::class, 'api_van_transafer']);

Route::Post('add_stock',[MobizErpController::class, 'api_add_stock']);
Route::get('get_customer',[MobizErpController::class, 'api_get_customer']);
Route::get('get_product',[MobizErpController::class, 'api_get_product']);
Route::Post('customer_integration_tally',[MobizErpController::class, 'api_customer_integration_tally']);
Route::Post('sales_integration_tally',[MobizErpController::class, 'api_sales_integration_tally']);
Route::Post('sales_order_integration_tally',[MobizErpController::class, 'api_sales_order_integration_tally']);
Route::Post('sales_return_integration_tally',[MobizErpController::class, 'api_sales_return_integration_tally']);
Route::Post('receipt_integration_tally',[MobizErpController::class, 'api_receipt_integration_tally']);
Route::Post('expense_integration_tally',[MobizErpController::class, 'api_expense_integration_tally']);
Route::Post('production_integration_tally',[MobizErpController::class, 'api_production_integration_tally']);
Route::Post('dayclose_integration_tally',[MobizErpController::class, 'api_dayclose_integration_tally']);

Route::Post('van_stock_request_integration_tally',[MobizErpController::class, 'api_van_stock_request_integration_tally']);
Route::Post('van_offload_request_integration_tally',[MobizErpController::class, 'api_van_offload_request_integration_tally']);

Route::get('get_tally_customer',[MobizErpController::class, 'api_get_tally_customer']);


// Route::get('productunitidupdate',[MobizErpController::class, 'api_productunitidupdate']);   // (2026-12-01) off: a one-time data fix (hard-coded company 17) that anyone could re-run by opening the address
Route::Post('stock_transfer',[MobizErpController::class, 'api_stock_transfer']);
Route::Post('invoice_cancel',[MobizErpController::class, 'api_invoice_cancel']);
Route::get('/print-jobs/pending', [MobizErpController::class, 'production_getPendingPrintJobs']);
Route::post('/print-jobs/done/{id}/', [MobizErpController::class, 'production_printJobMarkDone']);
Route::post('/print-jobs/error/{id}', [MobizErpController::class, 'production_printJobMarkError']);
Route::post('/print-jobs/progress/{id}', [MobizErpController::class, 'production_printJobUpdateProgress']);



// test 