<?php

// (2026-11-18) MOBILE APP API, moved in from /var/www/api (phase 1: unchanged). Loaded by
// RouteServiceProvider only for the mobile API host(s) (config/mobile.php), with the 'mobile' middleware group,
// URL prefix /api and route names prefixed 'mobile.' (so they never replace the ERP's login / logout names).

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Mobile\Http\Controllers\AuthController;
use App\Mobile\Http\Controllers\VanRequestApiController;
use App\Mobile\Http\Controllers\ApiController;
use App\Mobile\Http\Controllers\MainApiController;
use App\Mobile\Http\Controllers\GoodsOutApiController;
use App\Mobile\Http\Controllers\VanStockReportApiController;
use App\Mobile\Http\Controllers\GoodsOutReturnApiController;
use App\Mobile\Http\Controllers\GoodsOutOrderApiController;
use App\Mobile\Http\Controllers\VisitApiController;
use App\Mobile\Http\Controllers\ExpenseApiController;
use App\Mobile\Http\Controllers\VanOffloadRequestApiController;
use App\Mobile\Http\Controllers\ScheduleController;
use App\Mobile\Http\Controllers\VanTransfarApiController;
use App\Mobile\Http\Controllers\WaterSaleController;
use App\Mobile\Http\Controllers\StockTakeApiController;
use App\Mobile\Http\Controllers\CustomerGroupApiController;
use App\Mobile\Http\Controllers\StoreAppiconController;
use App\Mobile\Http\Controllers\BankReconciliationApiController;
use App\Mobile\Http\Controllers\ProductSearchController;
use App\Mobile\Http\Controllers\StockTransferApiController;  
use App\Mobile\Http\Controllers\CashRegisterController; 
use App\Mobile\Http\Controllers\PaymentApiController;
use App\Mobile\Http\Controllers\PickingApiController ;
use App\Mobile\Http\Controllers\ProductionOrderApiController;
use App\Mobile\Http\Controllers\NotificationController;
use App\Mobile\Http\Controllers\CustomerAuthController;
use App\Mobile\Http\Controllers\TrademarkdashboardController;
use App\Mobile\Http\Controllers\SalesQuotationApiController;
use App\Mobile\Http\Controllers\InvoiceApprovalApiController;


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

Route::controller(AuthController::class)->group(function () {
    Route::post('login', 'login')->middleware('throttle:10,1')->name('login');   // (2026-12-01) 10 tries a minute (was the general 600)
    // (2026-12-01) closed: anyone could create a user here and get a login token (staff users are made in the ERP)
    // Route::post('register', 'register')->name('register');
    Route::post('logout', 'logout')->name('logout');
    Route::post('refresh', 'refresh')->name('refresh');
});

Route::post('update-fcm-token', [NotificationController::class, 'updateFcmToken']);

Route::get('/notifications/list/{user_id}', [NotificationController::class, 'list']);

// (2026-11-23) invoice approval in the app (same as the web's Invoice > Approvals). Always needs the login token.
Route::get('invoice-approvals/summary', [InvoiceApprovalApiController::class, 'summary']);
Route::get('invoice-approvals', [InvoiceApprovalApiController::class, 'index']);
Route::get('invoice-approvals/{id}', [InvoiceApprovalApiController::class, 'show'])->whereNumber('id');
Route::post('invoice-approvals/{id}/approve', [InvoiceApprovalApiController::class, 'approve'])->whereNumber('id');
Route::post('invoice-approvals/{id}/reject', [InvoiceApprovalApiController::class, 'reject'])->whereNumber('id');
Route::post('/notifications/mark-read', [NotificationController::class, 'markRead']);
Route::post('/notifications/send', [NotificationController::class, 'send']);

Route::get('get_customer', [MainApiController::class,'get_customer']);
Route::get('get_product', [MainApiController::class,'get_product']);
Route::get('get_product_type', [MainApiController::class,'get_product_type']);
Route::get('get_product_detail', [MainApiController::class,'get_product_detail']);

// (2026-12-10) the app's connection log (calls that failed on the phone), ERP: /app-logs
Route::post('app-log', [\App\Mobile\Http\Controllers\AppLogApiController::class, 'store']);

Route::get('manager_dashboard', [MainApiController::class,'manager_dashboard']);
// (2026-12-07) the new management dashboard (same figures as the web dashboard) and its PDC screen. Login token needed.
Route::get('management/dashboard', [\App\Mobile\Http\Controllers\ManagementDashboardApiController::class, 'dashboard']);
Route::get('management/pdc', [\App\Mobile\Http\Controllers\ManagementDashboardApiController::class, 'pdc']);
// (2026-12-09) the screens behind the Collected and Receivable tiles
Route::get('management/collections', [\App\Mobile\Http\Controllers\ManagementDashboardApiController::class, 'collections']);
Route::get('management/receivables', [\App\Mobile\Http\Controllers\ManagementDashboardApiController::class, 'receivables']);
Route::get('management/receivables/{id}', [\App\Mobile\Http\Controllers\ManagementDashboardApiController::class, 'receivable'])->whereNumber('id');
// (2026-12-10) "Waiting on you" lists, and customer credit change approvals
Route::get('management/attention/{kind}', [\App\Mobile\Http\Controllers\ManagementDashboardApiController::class, 'attention'])->where('kind', 'draft_invoices|draft_purchases|docs_expired|docs_soon');
Route::get('management/credit-requests', [\App\Mobile\Http\Controllers\ManagementDashboardApiController::class, 'creditRequests']);
Route::post('management/credit-requests/{id}/{decision}', [\App\Mobile\Http\Controllers\ManagementDashboardApiController::class, 'creditDecide'])->whereNumber('id')->where('decision', 'approve|reject');
// (2026-12-16) production entry + labour allocation in the app
Route::get('production/board', [\App\Mobile\Http\Controllers\ProductionApiController::class, 'board']);
Route::get('production/form', [\App\Mobile\Http\Controllers\ProductionApiController::class, 'form']);
Route::post('production/save', [\App\Mobile\Http\Controllers\ProductionApiController::class, 'save']);
Route::get('production/distributors', [\App\Mobile\Http\Controllers\ProductionApiController::class, 'distributors']);   // (2026-12-18) Export / Private label
Route::get('labour/board', [\App\Mobile\Http\Controllers\ProductionApiController::class, 'labourBoard']);
Route::get('labour/employees', [\App\Mobile\Http\Controllers\ProductionApiController::class, 'labourEmployees']);
Route::post('labour/save', [\App\Mobile\Http\Controllers\ProductionApiController::class, 'labourSave']);

Route::get('vanrequest.index', [VanRequestApiController::class,'index']);
Route::get('vanrequest.index.search', [VanRequestApiController::class,'index_search']);
Route::get('vanrequest.index.api', [VanRequestApiController::class,'index_api']);
Route::post('vanrequest.store', [VanRequestApiController::class,'store']);
Route::post('vanrequest.confirm', [VanRequestApiController::class,'confirm']);

Route::get('stock-take.index', [StockTakeApiController::class,'index']);
Route::post('stock-take.save', [StockTakeApiController::class,'store']);
Route::post('stock-take.complete', [StockTakeApiController::class,'complete']);

Route::get('warehouse-stock-takes/pending', [StockTakeApiController::class, 'getPendingStockTakes']);
Route::post('warehouse-stock-takes/scan', [StockTakeApiController::class, 'storeScan']);
Route::post('warehouse-stock-takes/complete', [StockTakeApiController::class, 'completeStockTake']);
Route::get('products/purchased', [StockTakeApiController::class, 'getPurchasedProducts']);
Route::get('get/warehouse-stock-takes/scans', [StockTakeApiController::class, 'getScans']);
Route::post('warehouse-stock-takes/scans/delete', [StockTakeApiController::class, 'deleteScan']);


Route::get('vansale.index', [GoodsOutApiController::class,'index']);
// (2026-11-18) vansale.pos.* removed: the app has no POS (no calls in the server logs)


Route::get('vansale.index.search', [GoodsOutApiController::class,'index_search']);
Route::get('vansale.test.index', [GoodsOutApiController::class,'test_index']);
Route::post('vansale.store', [GoodsOutApiController::class,'store']);

Route::get('get_van_stock', [VanStockReportApiController::class,'van_stock']);
Route::get('get_van_stock_detail', [VanStockReportApiController::class,'get_van_stock_detail']);
Route::get('get_user_detail', [MainApiController::class,'get_user_detail']);
Route::get('get_store_detail', [MainApiController::class,'get_store_detail']);
Route::get('get_sales_invoice', [GoodsOutApiController::class,'get_sales_invoice']);

Route::get('get_sales_pending_collection', [GoodsOutApiController::class,'get_sales_pending_collection']);

Route::get('get_invoice_outstanding_detail', [GoodsOutApiController::class,'get_invoice_outstanding_detail']);
Route::get('get_sales_return_pending_collection', [GoodsOutReturnApiController::class,'get_sales_return_pending_collection']);

Route::get('get_sales_pending_outstanding', [GoodsOutApiController::class,'get_sales_pending_outstanding']);
Route::post('collection.post', [GoodsOutApiController::class,'collection_post']);
Route::post('customer.post', [MainApiController::class,'customer_post']);
Route::post('customer.edit', [MainApiController::class,'customer_edit_post']);

Route::get('get_route', [MainApiController::class,'get_route']);
// Route::get('get_province', [MainApiController::class,'get_province']);
Route::get('get_province/{store_id?}', [MainApiController::class, 'get_province']);
Route::get('get_customer_code', [MainApiController::class,'get_customer_code']);
Route::get('get_collection_report', [GoodsOutApiController::class,'get_collection_report']);
Route::get('get_collection_report_search', [GoodsOutApiController::class,'get_collection_report_search']);
Route::get('get_collection_test_report', [GoodsOutApiController::class,'get_collection_test_report']);
Route::get('get_customer_data', [MainApiController::class,'get_customer_data']);

Route::get('vansales_return.index', [GoodsOutReturnApiController::class,'index']);
Route::get('vansales_return.test.index', [GoodsOutReturnApiController::class,'test_index']);
Route::post('vansales_return.store', [GoodsOutReturnApiController::class,'store']);
Route::get('get_sales_return_invoice', [GoodsOutReturnApiController::class,'get_sales_return_invoice']);

Route::get('get_sales_return_in_van', [GoodsOutReturnApiController::class,'get_sales_return_in_van']);
 Route::get('get_sales_change_in_van', [GoodsOutReturnApiController::class,'get_sales_change_in_van']);

Route::get('vansales_order.index', [GoodsOutOrderApiController::class,'index']);
Route::get('vansales_order.status', [GoodsOutOrderApiController::class,'status']);
Route::post('vansales_order.store', [GoodsOutOrderApiController::class,'store']);
Route::post('/proforma-order/store', [GoodsOutOrderApiController::class, 'proformaOrderstore']);
Route::post('/merchandise-order/store', [GoodsOutOrderApiController::class, 'merchandiseOrderstore']);
Route::get('get_sales_order_invoice', [GoodsOutOrderApiController::class,'get_sales_order_invoice']);
Route::get('get_product_return_type', [MainApiController::class,'get_product_return_type']);

Route::get('proforma_order.index', [GoodsOutOrderApiController::class,'proforma_index']);
Route::get('proforma_order.status', [GoodsOutOrderApiController::class,'proforma_status']);
Route::get('get_proforma_order_print', [GoodsOutOrderApiController::class,'get_proforma_order_print']);

Route::get('merchandise.index', [GoodsOutOrderApiController::class,'merchandise_index']);
Route::get('merchandise.status', [GoodsOutOrderApiController::class,'merchandise_status']);
Route::get('get_merchandise_print', [GoodsOutOrderApiController::class,'get_merchandise_print']);

Route::get('get_visit_reason', [VisitApiController::class,'get_visit_reason']);
Route::get('get_non_visit_reason', [VisitApiController::class,'get_non_visit_reason']);
Route::post('customervisit.store', [VisitApiController::class,'store']);
Route::get('get_customer_visit', [VisitApiController::class,'get_customer_visit']);
Route::get('get_expense_master', [ExpenseApiController::class,'get_expense_master']);
Route::post('expense.store', [ExpenseApiController::class,'store']);
Route::get('get_expense_detail', [ExpenseApiController::class,'get_expense_detail']);
Route::get('get_expense_detail.api', [ExpenseApiController::class,'get_expense_detail_api']);
Route::get('get_pending_expense', [ExpenseApiController::class,'get_pending_expense']);

Route::get('vanoffloadrequest.index', [VanOffloadRequestApiController::class,'index']);
Route::get('vanoffloadrequest.index.api', [VanOffloadRequestApiController::class,'index_api']);
Route::post('vanoffloadrequest.store', [VanOffloadRequestApiController::class,'store']);
Route::get('vanoffloadrequest.pending', [VanOffloadRequestApiController::class,'pending']);
Route::post('vanoffloadrequest.cancel', [VanOffloadRequestApiController::class,'cancel']);

Route::get('get_soa_use_outstanding', [GoodsOutApiController::class,'get_soa_use_outstanding']);
Route::get('get_soa_use_outstanding_for_check', [GoodsOutApiController::class,'get_soa_use_outstanding_for_check']);
Route::get('get_soa_use_alltransaction', [GoodsOutApiController::class,'get_soa_use_alltransaction']);

Route::get('get_product_and_unit_list', [GoodsOutApiController::class,'get_product_and_unit_list']);

Route::get('get_dayclose_outstanding', [MainApiController::class,'get_dayclose_outstanding']);
Route::get('get_dayclose_outstanding_report', [MainApiController::class,'get_dayclose_outstanding_report']);
Route::get('get_dayclose_outstanding_by_date', [MainApiController::class,'get_dayclose_outstanding_by_date']);
Route::post('dayclose.store', [MainApiController::class,'day_close_store']);
Route::get('get_dayclose', [MainApiController::class,'get_dayclose']);
Route::get('get_dayclose.api', [MainApiController::class,'get_dayclose_api']);
Route::get('get_dayclose_by_id', [MainApiController::class,'get_dayclose_by_id']);
Route::get('get_dayclose_user_pending', [MainApiController::class,'get_dayclose_user_pending']);

Route::get('get_today_check_in_and_out', [MainApiController::class,'get_today_check_in_and_out']);
Route::get('get_today_check_in_detail', [MainApiController::class,'get_today_check_in_detail']);
Route::get('getLastOdometerReading', [MainApiController::class,'getLastOdometerReading']);

Route::post('check-in.store', [MainApiController::class,'check_in_store']);
Route::post('check-out.store', [MainApiController::class,'check_out_store']);

Route::get('get_customer_sales_report', [GoodsOutApiController::class,'get_customer_sales_report']);
 // Route::get('get_van_return_stock', [GoodsOutReturnApiController::class,'get_van_return_stock']);   // (2026-12-01) off: the method never existed (every call was a 500 error), also in the old API project

Route::get('get_van_stock_return', [VanStockReportApiController::class,'get_van_stock_return']);
Route::get('get_van_stock_return_detail', [VanStockReportApiController::class,'get_van_stock_return_detail']);

Route::get('get_product_with_van_stock', [VanStockReportApiController::class,'get_product_with_van_stock']);
Route::get('get_product_with_van_stock_for_search', [VanStockReportApiController::class,'get_product_with_van_stock_for_search']);

Route::get('get_scheduled_customer_by_user_with_date', [ScheduleController::class,'get_scheduled_customer_by_user_with_date']);
Route::get('get_emargency_scheduled_customer_by_user_with_date', [ScheduleController::class,'get_emargency_scheduled_customer_by_user_with_date']);
Route::get('get_product_with_van_stock_and_sales', [VanStockReportApiController::class,'get_product_with_van_stock_and_sales']);
Route::get('get_product_with_units_by_products', [VanStockReportApiController::class,'get_product_with_units_by_products']);

Route::get('get_product_stock_take', [VanStockReportApiController::class,'get_product_stock_take']);

Route::get('get_product_with_units_by_product_without_unit_price', [VanStockReportApiController::class,'get_product_with_units_by_product_without_unit_price']);

Route::get('get_product_with_warehouse_stock_for_order', [VanStockReportApiController::class,'get_product_with_warehouse_stock_for_order']);
Route::get('get_product_for_order', [VanStockReportApiController::class,'get_product_for_order']);

Route::get('get_product_with_units_for_order', [VanStockReportApiController::class,'get_product_with_units_for_order']);
Route::get('in_stock', [VanTransfarApiController::class,'in_stock']);
Route::get('out_stock', [VanTransfarApiController::class,'out_stock']);
Route::get('second_dashbord', [ScheduleController::class,'second_dashbord']);




// Route::get('get_product_with_van_stock_and_sales', [VanStockReportApiController::class,'get_product_with_van_stock_and_sales']);

Route::get('get_product_with_warehouse_stock', [VanStockReportApiController::class,'get_product_with_warehouse_stock']);
Route::get('get_van_by_store', [MainApiController::class,'get_van_by_store']);
Route::get('get_van_detail', [MainApiController::class,'get_van_detail']);

Route::get('vantransfar.index', [VanTransfarApiController::class,'index']);

Route::post('vantransfar.store', [VanTransfarApiController::class,'store']);
Route::get('vantransfar.receive.index', [VanTransfarApiController::class,'recieve_index']);
Route::post('vantransfar.receive.store', [VanTransfarApiController::class,'receive_store']);
Route::get('vantransfar.confirm.index', [VanTransfarApiController::class,'confirm_index']);

Route::post('vantransfar.confirm', [VanTransfarApiController::class,'confirm']);
Route::get('get_scheduled_delivery_customer_by_driver_with_date', [ScheduleController::class,'get_scheduled_delivery_customer_by_driver_with_date']);
Route::get('get_customer_delivery_by_driver', [ScheduleController::class,'get_customer_delivery_by_driver']);
Route::get('get_scheduled_delivery_by_driver_pending', [ScheduleController::class,'get_scheduled_delivery_by_driver_pending']);
Route::get('get_scheduled_delivery_by_driver_delivered', [ScheduleController::class,'get_scheduled_delivery_by_driver_delivered']);
Route::get('get_scheduled_delivery_by_driver_all', [ScheduleController::class,'get_scheduled_delivery_by_driver_all']);
Route::post('customer-delivery.store', [MainApiController::class,'customer_delivery_store']);
Route::get('store_settings', [MainApiController::class,'store_settings']);
Route::get('delivery_loading_pending', [ScheduleController::class,'delivery_loading_pending']);
Route::post('delivery_driver_confirm', [ScheduleController::class,'delivery_driver_confirm']);
Route::get('delivery_driver_confirm_report', [ScheduleController::class,'delivery_driver_confirm_report']);
// water
Route::post('water-sale.store', [WaterSaleController::class,'store']);
Route::get('get-customer-stock', [WaterSaleController::class,'get_customer_stock']);
Route::get('get-water-reason', [WaterSaleController::class,'get_water_reason']);
Route::post('water-coupon.check', [WaterSaleController::class,'water_coupon_check']);
Route::get('customer-price.group', [MainApiController::class,'customer_price_group']);
Route::get('get-sales-return.empty-product', [GoodsOutApiController::class,'get_sales_return_empty_product']);

//testing


Route::get('get_stock', [VanStockReportApiController::class,'get_stock']);
Route::get('invoice_number', [VanStockReportApiController::class,'invoice_number']);
Route::post('cash_sale_serial_checking', [WaterSaleController::class,'cash_sale_serial_checking']);
Route::get('get_group', [CustomerGroupApiController::class,'get_group']);
Route::post('check_group_post', [CustomerGroupApiController::class,'check_group_post']);
Route::get('cheque_collection_index', [CustomerGroupApiController::class,'cheque_collection_index']);
Route::get('sale_return_collection_print', [GoodsOutApiController::class,'sale_return_collection_print']);
Route::get('store_app_icons', [StoreAppiconController::class,'icons']);
Route::get('store_app_icons_customer', [StoreAppiconController::class,'icons_customer']);
Route::get('store_app_icons_driver', [StoreAppiconController::class,'icons_driver']);
Route::get('store_app_icons_store', [StoreAppiconController::class,'icons_store']);
// (2026-12-06) the logged-in user's icons by screen (role + their own access from the ERP's App access page)
Route::get('app-access', [\App\Mobile\Http\Controllers\AppAccessApiController::class, 'show'])->name('app-access');

// (2026-12-12) Material request in the app (production staff request raw materials for production orders).
// The ERP's own logic (MobizErpController) with the app's login; JSON only.
Route::prefix('material-request')->group(function () {
    Route::get('orders', [\App\Http\Controllers\MobizErpController::class, 'materialRequest_apiOrders'])->name('material-request.orders');
    Route::get('order-materials', [\App\Http\Controllers\MobizErpController::class, 'materialRequest_orderMaterials'])->name('material-request.order-materials');   // ?orders=1,2&from_warehouse_id=
    Route::get('form', [\App\Http\Controllers\MobizErpController::class, 'materialRequest_apiForm'])->name('material-request.form');
    Route::post('store', [\App\Http\Controllers\MobizErpController::class, 'materialRequest_apiStore'])->name('material-request.store');
    Route::get('mine', [\App\Http\Controllers\MobizErpController::class, 'materialRequest_apiMine'])->name('material-request.mine');
});


Route::get('aging-report', [MainApiController::class,'agingReport']);
Route::get('bank-reconciliation', [BankReconciliationApiController::class,'bank_reconciliation']);
Route::get('user_customers_overdue', [MainApiController::class,'user_customers_overdue']);
Route::get('users_customers_overdue', [MainApiController::class,'users_customers_overdue']);

// mini mart apis
Route::get('/product-search', [ProductSearchController::class, 'search']);
Route::get('scan-qr', 'App\Mobile\Http\Controllers\QrApiController@scanQr');
Route::get('scan-qr-barcode', 'App\Mobile\Http\Controllers\QrApiController@scanQrBarcode');
// Route::post('store-scan', 'App\Mobile\Http\Controllers\QrApiController@storeScan');

Route::get('stock-transfer.index', [StockTransferApiController::class,'index']);
Route::post('store-scan', [StockTransferApiController::class,'storeScan']);
Route::post('store-scan-master', [StockTransferApiController::class,'storeScanMaster']);
Route::get('/stock-transfer/scan-barcode', [StockTransferApiController::class, 'scanBarcode']);


// Route::post('stock-transfer.save', [StockTransferApiController::class,'store']);
Route::post('stock-transfer.complete', [StockTransferApiController::class,'complete']);
 Route::get('get/locations/{store_id}', [StockTransferApiController::class, 'getWarehouses']);

Route::prefix('cash-register')->group(function () {
    Route::post('/open', [CashRegisterController::class, 'openShift']);
    Route::get('/open/{userId}', [CashRegisterController::class, 'currentOpenShift']);
    Route::get('/{id}', [CashRegisterController::class, 'show']);
    Route::post('/close/{id}', [CashRegisterController::class, 'closeShift']);
});
Route::get('/goodsout-payment-summary', [PaymentApiController::class, 'getTotalPaymentsByType']);
Route::get('/get-cash-register', [CashRegisterController::class, 'getCashRegister']);
 Route::get('payment-methods', [CashRegisterController::class, 'getPaymentMethods']);
 Route::get('/get-currency-denominations', [CashRegisterController::class, 'get_currency_denominations']);
Route::get('picklists-pending', [PickingApiController::class, 'getPendingPickLists']);
Route::post('picklist-picking-detail', [PickingApiController::class, 'storePicklistPickingDetail']);
Route::get('get-picklist-picking-detail', [PickingApiController::class, 'getPicklistPickingDetails']);
Route::post('complete-picklist', [PickingApiController::class, 'completePicklist']);
Route::get('picklist/suggestions/{picklist_id}', [PickingApiController::class, 'getPicklistSuggestions']);
Route::post('/picklist-picking-detail/delete', [PickingApiController::class, 'deletePicklistPickingDetail']);
// ✅ (2026-10-21) stock per location / batch / expiry for picking
Route::get('pick-locations', [PickingApiController::class, 'getPickLocations']);

Route::get('/get-production-orders', [ProductionOrderApiController::class, 'productionOrders']);
Route::post('/production-orders', [ProductionOrderApiController::class, 'store']);


Route::get('/get-productionorder-products', [ProductionOrderApiController::class, 'getFinishedProducts']);
Route::get('/get-units/{product_id}', [ProductionOrderApiController::class, 'getUnits'])->name('get-units');
Route::get('/get-units-bom/{product_id}', [ProductionOrderApiController::class, 'getUnitsBom'])->name('get-units-bom');
// Route::get('/get-product-details/{product_id}', [ProductionOrderApiController::class,'getProductDetails'])->name('get-product-details');   // (2026-12-01) off: the method never existed (every call was a 500 error)



 Route::get('get/production-locations/{store_id}', [ProductionOrderApiController::class, 'getLocation']);

 Route::post('/customer/signup', [CustomerAuthController::class, 'signup'])->middleware('throttle:5,1');   // (2026-12-01) 5 a minute
Route::post('/customer/login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1');   // (2026-12-01) 10 tries a minute

Route::prefix('trademark')->group(function () {
    Route::get('/dashboard', [TrademarkdashboardController::class, 'getDashboardData']);
    Route::get('/portfolio', [TrademarkdashboardController::class, 'getTrademarkPortfolio']);
    Route::get('/country-summary', [TrademarkdashboardController::class, 'getCountrySummary']);

   
});
Route::post('sales_quotation.store', [SalesQuotationApiController::class,'store']);
Route::get('/sales-quotation', [SalesQuotationApiController::class, 'index']);
Route::get('/sales-quotation/edit/{id}', [SalesQuotationApiController::class, 'edit']);
Route::put('/sales-quotation/{id}', [SalesQuotationApiController::class, 'update']);
Route::get('sales-quotation/{quotationId}/items', [SalesQuotationApiController::class, 'getQuotationItems']);
Route::delete('sales-quotation/{quotationId}/product/{productId}', [SalesQuotationApiController::class, 'deleteQuotationItemByProduct']);

Route::get('get_quotation_invoice', [SalesQuotationApiController::class,'get_quotation_invoice']);

