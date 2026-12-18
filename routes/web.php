<?php

use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\RouteAssignController; // merged into MobizErpController (routeAssign_*)
// use App\Http\Controllers\CustomerController; // merged into GoodsOutController (2026-10-22)
// use App\Http\Controllers\VanSaleReportController; // merged into MobizErpController (2026-11-06)
// use App\Http\Controllers\VanSaleReturnReportController; // merged into MobizErpController (vanReturn_*, 2026-10-31)
// use App\Http\Controllers\GoodsOutController; // merged into MobizErpController (sales_*, 2026-10-23)
// use App\Http\Controllers\MainController; // merged into MobizErpController (main_*, 2026-11-06)
// use App\Http\Controllers\ProductionController; // merged into MobizErpController (production_*, 2026-11-04)
// use App\Http\Controllers\CreditDebitNoteController; // merged into MobizErpController (notes_*, 2026-10-24)
// use App\Http\Controllers\WorkCenterController; // merged into ProductionController
use App\Http\Controllers\MobizErpController;
use App\Http\Controllers\WmsController;
use App\Http\Controllers\FreightForwardingController;
use App\Http\Controllers\RentRequestController;
// use App\Http\Controllers\WarehouseController; // merged into MobizErpController (warehouse_*, 2026-10-28)
// WarehouseOpeningStockController merged into WarehouseController (2026-10-15)
// WarehousePurchaseController merged into WarehouseController (2026-10-15)
// ProductionOrderController merged into ProductionController (2026-10-15)
// ProductStockTransaferController merged into WarehouseController (2026-10-15)
// use App\Http\Controllers\LedgerController; // merged into MobizErpController (ledger_*, 2026-10-26)
// use App\Http\Controllers\AccountsTrialBalanceController; // merged into MobizErpController (trialBalance_*, 2026-10-26)
// use App\Http\Controllers\AccountsBalanceSheetController; // merged into MobizErpController (bsReport_*, 2026-10-24)
// use App\Http\Controllers\PayrollController; // merged into MobizErpController (payrollMaster_*, 2026-11-02)
// use App\Http\Controllers\PayrollCalculationController; // merged into MobizErpController (2026-10-29)
// use App\Http\Controllers\QualityControlController; // merged into ProductionController (qc*, 2026-10-27)
// PurchaseGrnController merged into WarehouseController (2026-10-15)
// WarehousePurchaseReturnController merged into WarehouseController (2026-10-15)
// use App\Http\Controllers\SalescommissionController; // merged into MobizErpController (2026-10-29)
// use App\Http\Controllers\AccountsBankTransferController; // merged into MobizErpController (bankTransfer_*, 2026-11-05)
// use App\Http\Controllers\ProjectsController; // scrapped 2026-11-10 — replaced by project management (pm_*)
// use App\Http\Controllers\ProjectResourceController; // scrapped 2026-11-10 — replaced by project management (pm_*)
// use App\Http\Controllers\SkillController; // scrapped 2026-11-10 — replaced by project management (pm_*)
// use App\Http\Controllers\WorkerCampController; // scrapped 2026-11-10 — replaced by project management (pm_*)
// use App\Http\Controllers\CampRoomController; // scrapped 2026-11-10 — replaced by project management (pm_*)
// use App\Http\Controllers\BusController; // scrapped 2026-11-10 — replaced by project management (pm_*)
// use App\Http\Controllers\ResourceAllocationController; // scrapped 2026-11-10 — replaced by project management (pm_*)
// use App\Http\Controllers\SalesSummaryReportController; // merged into GoodsOutController (2026-10-23)
// use App\Http\Controllers\ProductIngredientController; // merged into ProductionController (ingredient*, 2026-10-30)
// use App\Http\Controllers\LeadController; // merged into MobizErpController (lead_*, 2026-11-10)
// use App\Http\Controllers\LeadSourceController; // merged into LeadController (source_*, 2026-10-28)
// use App\Http\Controllers\PLReportController; // merged into MobizErpController (plReport_*, 2026-10-24)
// PrintJobController merged into ProductionController (2026-10-15) — API routes in routes/api.php
// MaterialExpenseController merged into MobizErpController (matExp_*, 2026-11-11)
// use App\Http\Controllers\VATReportController; // merged into MobizErpController (vatReport_*, 2026-11-04)
// use App\Http\Controllers\UserDashboardSettingController; // merged into MobizErpController (2026-10-29)
// MaterialCostController merged into ProductionController (2026-10-17)
// use App\Http\Controllers\CardReconciliationController; // merged into MobizErpController (cardReco_*, 2026-10-23)
// use App\Http\Controllers\SalesMarginReportController; // merged into ProductionController (salesMargin*, 2026-11-01)
// use App\Http\Controllers\JobInvoiceController; // merged into MobizErpController (jobInv_*, 2026-11-10)
// ProductTransferRequestController merged into WarehouseController (2026-10-15)
// use App\Http\Controllers\VasController; // merged into ProductionController
// use App\Http\Controllers\SalesmanSummaryController; // merged into MobizErpController (2026-11-06)

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|'
payroll-calculation-create
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
Route::middleware('auth')->get('/clear', function() {   // (2026-11-18) login needed (it was open to anyone)
    //   $mytime = Carbon\Carbon::now();
    //  return $mytime->toDateTimeString();
    $exitCode = Artisan::call('cache:clear');
     $exitCode = Artisan::call('config:clear');
     $exitCode = Artisan::call('route:clear');
    $exitCode = Artisan::call('view:clear');
    $exitCode = Artisan::call('config:cache');

    return '<h1>cleared</h1>';
});
// (2026-11-16) fresh form token for the sign-in page (it may have been open longer than the session)
Route::get('csrf-token', function () {
    return response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store');
})->name('csrf.token');

// (2026-11-17) Email / WhatsApp from the document prints. The view link is public but signed and expires (30 days).
Route::get('shared/{doc}/{id}', [MobizErpController::class, 'printShare_view'])
    ->middleware('signed')->where('doc', '[a-z-]+')->whereNumber('id')->name('print-share.view');
Route::get('s/{code}', [MobizErpController::class, 'printShare_short'])->where('code', '[A-Za-z0-9]{6,16}')->name('share.short');   // short document link
Route::middleware('auth')->group(function () {
    // (2026-11-18) how a credit / debit note (customer or supplier) was used
    Route::get('note-allocations/{kind}/{id}', [MobizErpController::class, 'notes_allocations'])->where('kind', 'customer-credit|customer-debit|supplier-credit|supplier-debit')->whereNumber('id')->name('note.allocations');
    Route::get('print-share/{doc}/{id}/info', [MobizErpController::class, 'printShare_info'])->where('doc', '[a-z-]+')->whereNumber('id')->name('print-share.info');
    Route::post('print-share/{doc}/{id}/mail', [MobizErpController::class, 'printShare_mail'])->where('doc', '[a-z-]+')->whereNumber('id')->name('print-share.mail');
    // (2026-11-18) the signed-in user's home page (sidebar "Home")
    Route::get('my-home', [MobizErpController::class, 'home_redirect'])->name('my.home');
    // (2026-11-17) in-app help assistant (only when switched on for the store)
    Route::post('assistant/ask', [MobizErpController::class, 'assistant_ask'])->name('assistant.ask');
    // (2026-11-17) each store's own outgoing email account
    Route::get('settings/store-email', [MobizErpController::class, 'mailSettings_edit'])->name('store-email.edit');
    Route::post('settings/store-email', [MobizErpController::class, 'mailSettings_update'])->name('store-email.update');
    Route::post('settings/store-email/test', [MobizErpController::class, 'mailSettings_test'])->name('store-email.test');
});

Route::get('/', function () {
    // (2026-11-16) signed-in users go to the dashboard instead of seeing the sign-in page again
    return auth()->check() ? redirect(\App\Http\Controllers\MobizErpController::homeUrl()) : view('login');
});

Route::get('no-access', [MobizErpController::class, 'storeMaster_no_access']);
// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [MobizErpController::class, 'profile_edit'])->name('profile.edit');
    Route::patch('/profile', [MobizErpController::class, 'profile_update'])->name('profile.update');
    // Route::delete('/profile', ...)->name('profile.destroy');  (2026-11-16) self-delete removed
    // Dashboard 2026-10-29 (merged into MobizErpController as dashboard_*): widgets load by AJAX;
    // the previous dashboard stays at dashboard/classic
    Route::get('dashboard', [MobizErpController::class, 'dashboard_index']);
    Route::get('dashboard/widget/{key}', [MobizErpController::class, 'dashboard_widget'])->name('dashboard.widget');
    Route::get('dashboard/drill/{type}', [MobizErpController::class, 'dashboard_drill'])->name('dashboard.drill');
    Route::get('dashboard/classic', [MobizErpController::class, 'dashboard_classic'])->name('dashboard.classic');
    // Route::resource('company-type', CompanyTypeController::class);

    Route::get('update-product-order', [MobizErpController::class, 'sales_update_product_order']);
    Route::get('update-product', [MobizErpController::class, 'sales_update_product_xact']);
    Route::get('update-unit', [MobizErpController::class, 'sales_update_unit_xact']);
    Route::get('update-order-final', [MobizErpController::class, 'sales_update_order_final_xact']);
    Route::get('update-unit-last', [MobizErpController::class, 'sales_update_unit_last']);

    Route::get('clear-data/{id}', [MobizErpController::class, 'storeMaster_clear_data']);

    // (2026-11-16) was Route::resource('category', CategoryController::class) - explicit routes, only actions that exist
    Route::get('category', [MobizErpController::class, 'category_index'])->name('category.index');
    Route::get('category/create', [MobizErpController::class, 'category_create'])->name('category.create');
    Route::post('category', [MobizErpController::class, 'category_store'])->name('category.store');
    Route::get('category/{category}/edit', [MobizErpController::class, 'category_edit'])->name('category.edit');
    Route::match(['put', 'patch'], 'category/{category}', [MobizErpController::class, 'category_update'])->name('category.update');
    Route::delete('category/{category}', [MobizErpController::class, 'category_destroy'])->name('category.destroy');
    // Product master (merged into ProductionController 2026-10-25) — same URLs and route names as the old resource
    Route::get('product', [MobizErpController::class, 'production_productIndex'])->name('product.index');
    Route::get('product/create', [MobizErpController::class, 'production_productCreate'])->name('product.create');
    Route::post('product', [MobizErpController::class, 'production_productStore'])->name('product.store');
    Route::get('product/{product}', [MobizErpController::class, 'production_productShow'])->name('product.show');
    Route::get('product/{product}/edit', [MobizErpController::class, 'production_productEdit'])->name('product.edit');
    Route::match(['put', 'patch'], 'product/{product}', [MobizErpController::class, 'production_productUpdate'])->name('product.update');
    Route::delete('product/{product}', [MobizErpController::class, 'production_productDestroy'])->name('product.destroy');
    Route::get('/product/user-edit/{product}', [MobizErpController::class, 'production_userEdit'])->name('product.user-edit');
    Route::put('/product/limited-update/{product}', [MobizErpController::class, 'production_limitedUpdate'])->name('product.limited-update');
    Route::get('product/import/template', [MobizErpController::class, 'production_downloadProductTemplate'])
    ->name('product.import.template');
    Route::post('product/import', [MobizErpController::class, 'production_importProducts'])->name('product.import');
    Route::post('/product/import-confirm', [MobizErpController::class, 'production_confirmImport'])->name('product.import.confirm');

    Route::get('/generate-barcode', [MobizErpController::class, 'production_generateBarcode'])->name('generate.barcode');
    Route::get('/get-product-by-barcode/{barcode}', [MobizErpController::class, 'production_getProductByBarcode']);
    Route::post('/print-barcode-zpl', [MobizErpController::class, 'production_printZpl'])->name('print.barcode.zpl');

    // (2026-11-16) was Route::resource('department', DepartmentController::class) - explicit routes, only actions that exist
    Route::get('department', [MobizErpController::class, 'department_index'])->name('department.index');
    Route::get('department/create', [MobizErpController::class, 'department_create'])->name('department.create');
    Route::post('department', [MobizErpController::class, 'department_store'])->name('department.store');
    Route::get('department/{department}/edit', [MobizErpController::class, 'department_edit'])->name('department.edit');
    Route::match(['put', 'patch'], 'department/{department}', [MobizErpController::class, 'department_update'])->name('department.update');
    Route::delete('department/{department}', [MobizErpController::class, 'department_destroy'])->name('department.destroy');
    // (2026-11-16) was Route::resource('designation', DesignationController::class) - explicit routes, only actions that exist
    Route::get('designation', [MobizErpController::class, 'designation_index'])->name('designation.index');
    Route::get('designation/create', [MobizErpController::class, 'designation_create'])->name('designation.create');
    Route::post('designation', [MobizErpController::class, 'designation_store'])->name('designation.store');
    Route::get('designation/{designation}/edit', [MobizErpController::class, 'designation_edit'])->name('designation.edit');
    Route::match(['put', 'patch'], 'designation/{designation}', [MobizErpController::class, 'designation_update'])->name('designation.update');
    Route::delete('designation/{designation}', [MobizErpController::class, 'designation_destroy'])->name('designation.destroy');
    // Route assign -- merged into MobizErpController (2026-10-31); same URLs and names as the old resource route.
    Route::get('route-assign', [MobizErpController::class, 'routeAssign_index'])->name('route-assign.index');
    Route::get('route-assign/create', [MobizErpController::class, 'routeAssign_create'])->name('route-assign.create');
    Route::post('route-assign', [MobizErpController::class, 'routeAssign_store'])->name('route-assign.store');
    Route::get('route-assign/{route_assign}/edit', [MobizErpController::class, 'routeAssign_edit'])->name('route-assign.edit');
    Route::match(['put', 'patch'], 'route-assign/{route_assign}', [MobizErpController::class, 'routeAssign_update'])->name('route-assign.update');
    Route::delete('route-assign/{route_assign}', [MobizErpController::class, 'routeAssign_destroy'])->name('route-assign.destroy');
    // (2026-11-16) was Route::resource('sub-category', SubCategoryController::class) - explicit routes, only actions that exist
    Route::get('sub-category', [MobizErpController::class, 'subCategory_index'])->name('sub-category.index');
    Route::get('sub-category/create', [MobizErpController::class, 'subCategory_create'])->name('sub-category.create');
    Route::post('sub-category', [MobizErpController::class, 'subCategory_store'])->name('sub-category.store');
    Route::get('sub-category/{sub_category}/edit', [MobizErpController::class, 'subCategory_edit'])->name('sub-category.edit');
    Route::match(['put', 'patch'], 'sub-category/{sub_category}', [MobizErpController::class, 'subCategory_update'])->name('sub-category.update');
    Route::delete('sub-category/{sub_category}', [MobizErpController::class, 'subCategory_destroy'])->name('sub-category.destroy');
    // (2026-11-16) was Route::resource('unit', UnitController::class) - explicit routes, only actions that exist
    Route::get('unit', [MobizErpController::class, 'unit_index'])->name('unit.index');
    Route::get('unit/create', [MobizErpController::class, 'unit_create'])->name('unit.create');
    Route::post('unit', [MobizErpController::class, 'unit_store'])->name('unit.store');
    Route::get('unit/{unit}/edit', [MobizErpController::class, 'unit_edit'])->name('unit.edit');
    Route::match(['put', 'patch'], 'unit/{unit}', [MobizErpController::class, 'unit_update'])->name('unit.update');
    Route::delete('unit/{unit}', [MobizErpController::class, 'unit_destroy'])->name('unit.destroy');
    // (2026-11-16) was Route::resource('van', VanController::class) - explicit routes, only actions that exist
    Route::get('van', [MobizErpController::class, 'van_index'])->name('van.index');
    Route::get('van/create', [MobizErpController::class, 'van_create'])->name('van.create');
    Route::post('van', [MobizErpController::class, 'van_store'])->name('van.store');
    Route::get('van/{van}/edit', [MobizErpController::class, 'van_edit'])->name('van.edit');
    Route::match(['put', 'patch'], 'van/{van}', [MobizErpController::class, 'van_update'])->name('van.update');
    Route::delete('van/{van}', [MobizErpController::class, 'van_destroy'])->name('van.destroy');
    // (2026-11-16) was Route::resource('route', RouteController::class) - explicit routes, only actions that exist
    Route::get('route', [MobizErpController::class, 'routeMaster_index'])->name('route.index');
    Route::get('route/create', [MobizErpController::class, 'routeMaster_create'])->name('route.create');
    Route::post('route', [MobizErpController::class, 'routeMaster_store'])->name('route.store');
    Route::get('route/{route}/edit', [MobizErpController::class, 'routeMaster_edit'])->name('route.edit');
    Route::match(['put', 'patch'], 'route/{route}', [MobizErpController::class, 'routeMaster_update'])->name('route.update');
    Route::delete('route/{route}', [MobizErpController::class, 'routeMaster_destroy'])->name('route.destroy');
   
    // CustomerController merged into GoodsOutController (2026-10-22) - same URLs and names
    Route::get('/get-provinces/{country_id}', [MobizErpController::class, 'sales_customerGetProvinces'])->name('get.provinces');
    Route::get('/customers/{customer}/contacts', [MobizErpController::class, 'sales_customerContactsByCustomer'])->name('customers.contacts');
    Route::get('/customer/datatables', [MobizErpController::class, 'sales_customerDatatables'])->name('customer.datatables');
    Route::get('customer/import/template', [MobizErpController::class, 'sales_customerDownloadTemplate'])->name('customer.import.template');
    Route::post('customer/import', [MobizErpController::class, 'sales_customerImport'])->name('customer.import');
    Route::get('customer', [MobizErpController::class, 'sales_customerIndex'])->name('customer.index');
    Route::get('customer/create', [MobizErpController::class, 'sales_customerCreate'])->name('customer.create');
    Route::post('customer', [MobizErpController::class, 'sales_customerStore'])->name('customer.store');
    Route::get('customer/{customer}/edit', [MobizErpController::class, 'sales_customerEdit'])->name('customer.edit');
    Route::match(['put', 'patch'], 'customer/{customer}', [MobizErpController::class, 'sales_customerUpdate'])->name('customer.update');
    Route::delete('customer/{customer}', [MobizErpController::class, 'sales_customerDestroy'])->name('customer.destroy');
    // ✅ (2026-10-22) credit limit / credit days: log + management approval
    Route::get('customer-credit-approvals', [MobizErpController::class, 'sales_customerCreditApprovals'])->name('customer.credit.approvals');
    Route::post('customer-credit-approvals/{id}/approve', [MobizErpController::class, 'sales_customerCreditApprove'])->name('customer.credit.approve');
    Route::post('customer-credit-approvals/{id}/reject', [MobizErpController::class, 'sales_customerCreditReject'])->name('customer.credit.reject');
    // ✅ (2026-10-22) cash / bill-to-bill customer outstanding check (POS)
    Route::get('customer-outstanding-check', [MobizErpController::class, 'sales_customerOutstandingCheck'])->name('customer.outstanding.check');

    // (2026-11-16) was Route::resource('supplier', SupplierController::class) - explicit routes, only actions that exist
    Route::get('supplier', [MobizErpController::class, 'supplierMaster_index'])->name('supplier.index');
    Route::get('supplier/create', [MobizErpController::class, 'supplierMaster_create'])->name('supplier.create');
    Route::post('supplier', [MobizErpController::class, 'supplierMaster_store'])->name('supplier.store');
    Route::get('supplier/{supplier}/edit', [MobizErpController::class, 'supplierMaster_edit'])->name('supplier.edit');
    Route::match(['put', 'patch'], 'supplier/{supplier}', [MobizErpController::class, 'supplierMaster_update'])->name('supplier.update');
    Route::delete('supplier/{supplier}', [MobizErpController::class, 'supplierMaster_destroy'])->name('supplier.destroy');
    Route::get('export-suppliers', [MobizErpController::class, 'supplierMaster_exportSuppliers']);
    Route::get('/supplier/available-customers', [MobizErpController::class, 'supplierMaster_getAvailableCustomers'])->name('supplier.available-customers');

    // Tax master (TaxController merged 2026-11-11; same URLs and names as the old resource)
    Route::get('tax', [MobizErpController::class, 'tax_index'])->name('tax.index');
    Route::get('tax/create', [MobizErpController::class, 'tax_create'])->name('tax.create');
    Route::post('tax', [MobizErpController::class, 'tax_store'])->name('tax.store');
    Route::get('tax/{tax}/edit', [MobizErpController::class, 'tax_edit'])->name('tax.edit');
    Route::match(['put', 'patch'], 'tax/{tax}', [MobizErpController::class, 'tax_update'])->name('tax.update');
    Route::delete('tax/{tax}', [MobizErpController::class, 'tax_destroy'])->name('tax.destroy');

    // (2026-11-16) was Route::resource('brand', BrandController::class) - explicit routes, only actions that exist
    Route::get('brand', [MobizErpController::class, 'brand_index'])->name('brand.index');
    Route::get('brand/create', [MobizErpController::class, 'brand_create'])->name('brand.create');
    Route::post('brand', [MobizErpController::class, 'brand_store'])->name('brand.store');
    Route::get('brand/{brand}/edit', [MobizErpController::class, 'brand_edit'])->name('brand.edit');
    Route::match(['put', 'patch'], 'brand/{brand}', [MobizErpController::class, 'brand_update'])->name('brand.update');
    Route::delete('brand/{brand}', [MobizErpController::class, 'brand_destroy'])->name('brand.destroy');
Route::get('/list-warehouse', [MobizErpController::class, 'warehouse_index'])->name('warehouse.index');
Route::get('/warehouse/create', [MobizErpController::class, 'warehouse_create'])->name('warehouse.create');
Route::post('/warehouse', [MobizErpController::class, 'warehouse_store'])->name('warehouse.store');
// WarehouseController never had show(): kept only so route('warehouse.show') still resolves (opening it errors, as before)
Route::get('/warehouse/{warehouse}/edit', [MobizErpController::class, 'warehouse_edit'])->name('warehouse.edit');
Route::put('/warehouse/{warehouse}', [MobizErpController::class, 'warehouse_update'])->name('warehouse.update');
Route::delete('/warehouse/{warehouse}', [MobizErpController::class, 'warehouse_destroy'])->name('warehouse.destroy');
    // (2026-11-16) was Route::resource('return-type', ReturnTypeController::class) - explicit routes, only actions that exist
    Route::get('return-type', [MobizErpController::class, 'returnType_index'])->name('return-type.index');
    Route::get('return-type/create', [MobizErpController::class, 'returnType_create'])->name('return-type.create');
    Route::post('return-type', [MobizErpController::class, 'returnType_store'])->name('return-type.store');
    Route::get('return-type/{return_type}/edit', [MobizErpController::class, 'returnType_edit'])->name('return-type.edit');
    Route::match(['put', 'patch'], 'return-type/{return_type}', [MobizErpController::class, 'returnType_update'])->name('return-type.update');
    Route::delete('return-type/{return_type}', [MobizErpController::class, 'returnType_destroy'])->name('return-type.destroy');
    // Route::resource('visit-reason', ReturnTypeController::class);
    // expense master (merged into MobizErpController 2026-11-07, same URLs / names as the old resource)
    Route::get('expense-master', [MobizErpController::class, 'expenseMaster_index'])->name('expense-master.index');
    Route::get('expense-master/create', [MobizErpController::class, 'expenseMaster_create'])->name('expense-master.create');
    Route::post('expense-master', [MobizErpController::class, 'expenseMaster_store'])->name('expense-master.store');
    Route::get('expense-master/{expense_master}/edit', [MobizErpController::class, 'expenseMaster_edit'])->name('expense-master.edit');
    Route::match(['put', 'patch'], 'expense-master/{expense_master}', [MobizErpController::class, 'expenseMaster_update'])->name('expense-master.update');
    Route::delete('expense-master/{expense_master}', [MobizErpController::class, 'expenseMaster_destroy'])->name('expense-master.destroy');
    // (2026-11-16) was Route::resource('visit-reason', VisitController::class) - explicit routes, only actions that exist
    Route::get('visit-reason', [MobizErpController::class, 'visitReason_index'])->name('visit-reason.index');
    Route::get('visit-reason/create', [MobizErpController::class, 'visitReason_create'])->name('visit-reason.create');
    Route::post('visit-reason', [MobizErpController::class, 'visitReason_store'])->name('visit-reason.store');
    Route::get('visit-reason/{visit_reason}/edit', [MobizErpController::class, 'visitReason_edit'])->name('visit-reason.edit');
    Route::match(['put', 'patch'], 'visit-reason/{visit_reason}', [MobizErpController::class, 'visitReason_update'])->name('visit-reason.update');
    Route::delete('visit-reason/{visit_reason}', [MobizErpController::class, 'visitReason_destroy'])->name('visit-reason.destroy');
    Route::get('payment-voucher/datatable', [MobizErpController::class, 'payVoucher_datatable'])->name('payment-voucher.datatable');
    // (2026-11-16) was Route::resource('payment-voucher', PaymentVoucherController::class) - explicit routes, only actions that exist
    Route::get('payment-voucher', [MobizErpController::class, 'payVoucher_index'])->name('payment-voucher.index');
    Route::get('payment-voucher/create', [MobizErpController::class, 'payVoucher_create'])->name('payment-voucher.create');
    Route::post('payment-voucher', [MobizErpController::class, 'payVoucher_store'])->name('payment-voucher.store');
    Route::delete('payment-voucher/{payment_voucher}', [MobizErpController::class, 'payVoucher_destroy'])->name('payment-voucher.destroy');
    Route::post('payment-voucher/{id}/cancel', [MobizErpController::class, 'payVoucher_cancel'])->name('payment-voucher.cancel');
    // (2026-11-16) was Route::resource('rebet-voucher', RebetVoucherController::class) - explicit routes, only actions that exist
    Route::get('rebet-voucher', [MobizErpController::class, 'rebateVoucher_index'])->name('rebet-voucher.index');
    Route::get('rebet-voucher/create', [MobizErpController::class, 'rebateVoucher_create'])->name('rebet-voucher.create');
    Route::post('rebet-voucher', [MobizErpController::class, 'rebateVoucher_store'])->name('rebet-voucher.store');
    Route::delete('rebet-voucher/{rebet_voucher}', [MobizErpController::class, 'rebateVoucher_destroy'])->name('rebet-voucher.destroy');
    // (2026-11-16) was Route::resource('payment', PaymentController::class) - explicit routes, only actions that exist
    Route::get('payment', [MobizErpController::class, 'expPayment_index'])->name('payment.index');
    Route::get('payment/create', [MobizErpController::class, 'expPayment_create'])->name('payment.create');
    Route::post('payment', [MobizErpController::class, 'expPayment_store'])->name('payment.store');
    Route::delete('payment/{payment}', [MobizErpController::class, 'expPayment_destroy'])->name('payment.destroy');
    
    // (2026-11-16) was Route::resource('petty-cash', PettyCashController::class) - explicit routes, only actions that exist
    Route::get('petty-cash', [MobizErpController::class, 'pettyCash_index'])->name('petty-cash.index');
    Route::get('petty-cash/create', [MobizErpController::class, 'pettyCash_create'])->name('petty-cash.create');
    Route::post('petty-cash', [MobizErpController::class, 'pettyCash_store'])->name('petty-cash.store');
    Route::delete('petty-cash/{petty_cash}', [MobizErpController::class, 'pettyCash_destroy'])->name('petty-cash.destroy');
    // Work centers merged into ProductionController (same URLs / route names)
    Route::get('work-center', [MobizErpController::class, 'production_workCenterIndex'])->name('work-center.index');
    Route::get('work-center/create', [MobizErpController::class, 'production_workCenterCreate'])->name('work-center.create');
    Route::post('work-center', [MobizErpController::class, 'production_workCenterStore'])->name('work-center.store');
    Route::get('work-center/{work_center}/edit', [MobizErpController::class, 'production_workCenterEdit'])->name('work-center.edit');
    Route::match(['put','patch'], 'work-center/{work_center}', [MobizErpController::class, 'production_workCenterUpdate'])->name('work-center.update');
    Route::delete('work-center/{work_center}', [MobizErpController::class, 'production_workCenterDestroy'])->name('work-center.destroy');
    // (2026-11-16) was Route::resource('shift', ShiftController::class) - explicit routes, only actions that exist
    Route::get('shift', [MobizErpController::class, 'shift_index'])->name('shift.index');
    Route::get('shift/create', [MobizErpController::class, 'shift_create'])->name('shift.create');
    Route::post('shift', [MobizErpController::class, 'shift_store'])->name('shift.store');
    Route::get('shift/{shift}/edit', [MobizErpController::class, 'shift_edit'])->name('shift.edit');
    Route::match(['put', 'patch'], 'shift/{shift}', [MobizErpController::class, 'shift_update'])->name('shift.update');
    Route::delete('shift/{shift}', [MobizErpController::class, 'shift_destroy'])->name('shift.destroy');
    Route::resource('customer-group', MobizErpController::class);
    // (2026-11-16) was Route::resource('supplier-group', SupplierGroupController::class) - explicit routes, only actions that exist
    Route::get('supplier-group', [MobizErpController::class, 'supplierGroup_index'])->name('supplier-group.index');
    Route::get('supplier-group/create', [MobizErpController::class, 'supplierGroup_create'])->name('supplier-group.create');
    Route::post('supplier-group', [MobizErpController::class, 'supplierGroup_store'])->name('supplier-group.store');
    Route::get('supplier-group/{supplier_group}/edit', [MobizErpController::class, 'supplierGroup_edit'])->name('supplier-group.edit');
    Route::match(['put', 'patch'], 'supplier-group/{supplier_group}', [MobizErpController::class, 'supplierGroup_update'])->name('supplier-group.update');
    // (2026-11-16) was Route::resource('emargency-journey', EmargencyJourneyController::class) - explicit routes, only actions that exist
    Route::get('emargency-journey', [MobizErpController::class, 'emJourney_index'])->name('emargency-journey.index');
    Route::get('emargency-journey/create', [MobizErpController::class, 'emJourney_create'])->name('emargency-journey.create');
    Route::post('emargency-journey', [MobizErpController::class, 'emJourney_store'])->name('emargency-journey.store');
    Route::delete('emargency-journey/{emargency_journey}', [MobizErpController::class, 'emJourney_destroy'])->name('emargency-journey.destroy');

    // (2026-11-16) was Route::resource('qc-parameters', QcParametersController::class) - explicit routes, only actions that exist
    Route::get('qc-parameters', [MobizErpController::class, 'qcParam_index'])->name('qc-parameters.index');
    Route::get('qc-parameters/create', [MobizErpController::class, 'qcParam_create'])->name('qc-parameters.create');
    Route::post('qc-parameters', [MobizErpController::class, 'qcParam_store'])->name('qc-parameters.store');
    Route::get('qc-parameters/{qc_parameter}/edit', [MobizErpController::class, 'qcParam_edit'])->name('qc-parameters.edit');
    Route::match(['put', 'patch'], 'qc-parameters/{qc_parameter}', [MobizErpController::class, 'qcParam_update'])->name('qc-parameters.update');
    Route::delete('qc-parameters/{qc_parameter}', [MobizErpController::class, 'qcParam_destroy'])->name('qc-parameters.destroy');
    Route::post('qc-parameters.update', [MobizErpController::class, 'qcParam_update'])->name('qc-parameters.updates');
    
    Route::get('quality-controll/create', [MobizErpController::class, 'production_qcCreate'])
    ->name('quality-controll');
    
    Route::get('/get-subcategories', [MobizErpController::class, 'subCategory_getSubcategories'])->name('get.subcategories');


    Route::post('van.reset/{id}', [MobizErpController::class, 'van_reset'])->name('van.reset'); // (2026-11-16) was GET
    Route::get('stock-tacke', [MobizErpController::class, 'stockTake_index']);
    Route::get('stock-tacke-view/{id}', [MobizErpController::class, 'stockTake_view'])->name('stock-tacke-view');
    
    Route::post('stock-tacke.store', [MobizErpController::class, 'stockTake_stock_tacke_store'])->name('stock-tacke.store');



    // warehouse stock take (merged into MobizErpController 2026-11-09; the app scans, the web completes + adjusts).
    // Same URLs / names as before; the Excel upload and manual entry pages were removed.
    Route::get('warehouse-stock-tacke', [MobizErpController::class, 'whStock_index'])->name('warehouse-stock-tacke.index');
    Route::get('warehouse-stock-tacke-create', [MobizErpController::class, 'whStock_create']);
    Route::post('warehouse-stock-tacke-store', [MobizErpController::class, 'whStock_store'])->name('warehouse-stock-tacke.store');
    Route::get('warehouse-stock-tacke-view/{id}', [MobizErpController::class, 'whStock_view'])->whereNumber('id')->name('warehouse-stock-tacke-view');
    Route::post('warehouse-adjust-stock-tacke.store', [MobizErpController::class, 'whStock_adjust'])->name('warehouse-adjust-stock-tacke.store');
    Route::match(['get', 'post'], 'warehouse-stock-tacke-complete/{id}', [MobizErpController::class, 'whStock_complete'])->whereNumber('id')->name('warehouse-stock-tacke-complete');
    Route::post('warehouse-stock-tacke/{id}/reopen', [MobizErpController::class, 'whStock_reopen'])->whereNumber('id')->name('warehouse-stock-tacke.reopen');
    Route::post('warehouse-stock-tacke/{id}/cancel', [MobizErpController::class, 'whStock_cancel'])->whereNumber('id')->name('warehouse-stock-tacke.cancel');
    Route::get('warehouse-stocktake-detail/export/{id}', [MobizErpController::class, 'whStock_export'])->whereNumber('id')->name('warehouse.stocktake.detail.export');

    // (2026-11-16) removed: GET /products/search -> whStock_search. Same URI and name as production_searchProduct below, which is the one Laravel used.
Route::get('/products/by-barcode', [MobizErpController::class, 'whStock_getByBarcode'])->name('products.by-barcode');
// was pointed at a getUnits() that never existed; same units list as get-units
Route::get('/products/{id}/units', [MobizErpController::class, 'production_getUnits'])->name('get-unit');


    Route::get('export-customers', [MobizErpController::class, 'sales_customerExport']);
    Route::get('export-customers-filtered', [MobizErpController::class, 'sales_customerExportFiltered'])->name('customer.export.filtered');   // (2026-11-26)

    Route::post('product/update/unit1', [MobizErpController::class, 'production_product_update_unit1']);
    Route::post('product/update/unit2', [MobizErpController::class, 'production_product_update_unit2']);
    Route::post('product/update/unit3', [MobizErpController::class, 'production_product_update_unit3']);

    Route::get('/product/search/item', [MobizErpController::class, 'production_search'])->name('product.search');
    
    Route::get('get-sub-category', [MobizErpController::class, 'production_get_sub_category']);
    Route::get('product-vew/{id}', [MobizErpController::class, 'production_product_view'])->name('product.view');
    Route::get('product-active/{id}', [MobizErpController::class, 'production_product_active']);
    Route::get('product-deactive/{id}', [MobizErpController::class, 'production_product_deactive']);
    Route::get('active-product', [MobizErpController::class, 'production_active_product'])->name('active-product');
    Route::get('deactive-product', [MobizErpController::class, 'production_deactive_product'])->name('deactive-product');
    Route::get('stock-out-product', [MobizErpController::class, 'production_stock_out_product'])->name('stock-out-product');
    Route::get('profile-update', [MobizErpController::class, 'storeMaster_edit'])->name('profile-update');
    // Route::get('user', [MobizErpController::class, 'userMaster_index']);
    // (2026-11-16) was Route::resource('user', UserController::class) - explicit routes, only actions that exist
    // (2026-12-06) App access: the mobile app icons of each app user (role default, or their own list)
    // (2026-12-06) App access is a tab of User access now: the old address opens it
    Route::get('app-access', [\App\Http\Controllers\UserAccessController::class, 'legacyApp'])->name('app-access');
    Route::post('app-access/{user}', [\App\Http\Controllers\AppAccessController::class, 'save'])->whereNumber('user')->name('app-access.save');
    Route::post('app-access/{user}/reset', [\App\Http\Controllers\AppAccessController::class, 'reset'])->whereNumber('user')->name('app-access.reset');
    Route::post('app-access/{user}/copy', [\App\Http\Controllers\AppAccessController::class, 'copy'])->whereNumber('user')->name('app-access.copy');
    Route::get('user', [MobizErpController::class, 'userMaster_index'])->name('user.index');
    Route::get('user/create', [MobizErpController::class, 'userMaster_create'])->name('user.create');
    Route::post('user', [MobizErpController::class, 'userMaster_store'])->name('user.store');
    Route::get('user/{user}/edit', [MobizErpController::class, 'userMaster_edit'])->name('user.edit');
    Route::match(['put', 'patch'], 'user/{user}', [MobizErpController::class, 'userMaster_update'])->name('user.update');
    Route::delete('user/{user}', [MobizErpController::class, 'userMaster_destroy'])->name('user.destroy');
    
    Route::get('user.password/{id}', [MobizErpController::class, 'userMaster_vewDetail'])->name('user.password');
    Route::post('user.password-update', [MobizErpController::class, 'userMaster_passwordUpdate'])->name('user.password-update');;
    Route::get('/user/{id}/branch', [MobizErpController::class, 'userMaster_branch'])->name('user.branch');
    Route::post('/user/branch/store', [MobizErpController::class, 'userMaster_branchStore']) ->name('user.branch.store');

    Route::get('vanrequest-pending', [MobizErpController::class, 'vanRequest_pending']);
    Route::get('vanrequest/{id}/edit', [MobizErpController::class, 'vanRequest_edit'])->name('vanrequest.edit');;
    Route::post('vanrequest.update', [MobizErpController::class, 'vanRequest_update'])->name('vanrequest.update');;
    Route::get('vanrequest-approved', [MobizErpController::class, 'vanRequest_approved']);
    Route::get('vanrequest-confirm', [MobizErpController::class, 'vanRequest_complete']);
    Route::get('vanrequest/{id}/view', [MobizErpController::class, 'vanRequest_view'])->name('vanrequest.view');;
    Route::post('vanrequest/{id}/cancel', [MobizErpController::class, 'vanRequest_cancel'])->whereNumber('id')->name('vanrequest.cancel');   // (2026-11-18)
    
    Route::get('van-stock-report', [MobizErpController::class, 'vanStockRpt_van_stock']);
    Route::get('current-stock-report', [MobizErpController::class, 'vanStockRpt_current_stock']);
    Route::get('product-history', [MobizErpController::class, 'vanStockRpt_product_history']);    
      
    Route::get('vanstock-request-report', [MobizErpController::class, 'vanRequestRpt_report']);
    Route::get('vanstock-movement-report', [MobizErpController::class, 'vanMove_report'])->name('vanstock-movement-report');   // (2026-11-18) all van loads / offloads / transfers by item
    Route::get('vanstock-request-report/{id}/view', [MobizErpController::class, 'vanRequestRpt_view'])->name('vanstock-request-report.view');
    Route::get('vanstock-request-report/{id}/print', [MobizErpController::class, 'vanRequestRpt_printView']);
    Route::get('offload-request-report', [MobizErpController::class, 'vanOffloadRpt_report']);
    Route::get('offload-request-report/{id}/view', [MobizErpController::class, 'vanOffloadRpt_view'])->name('offload-request-report.view');

    Route::get('vansale-report', [MobizErpController::class, 'vanSaleReport_report']);
    Route::get('sales-summary', [MobizErpController::class, 'vanSaleReport_sales_summary']);
    Route::get('sales-summary/data', [MobizErpController::class, 'vanSaleReport_salesSummaryData'])->name('sales-summary.data');   // (2026-11-25)
    Route::get('purchase-summary', [MobizErpController::class, 'purchaseSummary_index'])->name('purchase-summary');   // (2026-11-25) same engine as the sales summary
    Route::get('purchase-summary/data', [MobizErpController::class, 'purchaseSummary_data'])->name('purchase-summary.data');
    Route::get('vansale-report/datatable', [MobizErpController::class, 'vanSaleReport_reportDatatable']);
    Route::get('vansale-report/export', [MobizErpController::class, 'vanSaleReport_reportExport']);
    Route::get('warehouse-sales-summary', [MobizErpController::class, 'sales_warehouse_sales_summary']); // SalesSummaryReportController merged (2026-10-23)
    Route::get('price-check', [MobizErpController::class, 'vanSaleReport_price_check']);
    Route::get('/price-check/datatable', [MobizErpController::class, 'vanSaleReport_priceCheckDatatable'])->name('price-check.datatable');
    Route::get('/price-check/export', [MobizErpController::class, 'vanSaleReport_priceCheckExport'])->name('price-check.export');
    Route::get('vanrsale/{id}/view', [MobizErpController::class, 'vanSaleReport_view'])->name('vansale.view');;

    Route::get('close/{id}/so', [MobizErpController::class, 'sales_close_so']);
    Route::get('close/{id}/somaster', [MobizErpController::class, 'sales_close_somaster']);
    
    
    Route::get('vanrsale/{id}/print_logo', [MobizErpController::class, 'vanSaleReport_print_logo'])->name('vansale.print-logo');;
    Route::get('vanrsale/{id}/print_without_logo', [MobizErpController::class, 'vanSaleReport_print_withoutlogo'])->name('vansale.print');;
Route::get('search-invoice-no', [MobizErpController::class, 'vanSaleReport_searchInvoiceNo']);
    

    Route::get('payment-collection-report', [MobizErpController::class, 'receiptReport_report']);
    Route::get('receipt', [MobizErpController::class, 'receiptReport_receipt_report']);
    // Receipt cancellation: one route for every receipt type (app, web Individual, web Group).
    Route::post('receipt/{source}/{id}/cancel', [MobizErpController::class, 'cancelReceipt'])->name('receipt.cancel');
    Route::get('receipt/{source}/{id}/check-cancellable', [MobizErpController::class, 'checkReceiptCancellable'])->name('receipt.check-cancellable');
    Route::get('payment-collection/{id}/view', [MobizErpController::class, 'receiptReport_view'])->name('payment-collection.view');
    Route::get('payment-collection/group/{id}/view', [MobizErpController::class, 'receiptReport_group_view'])->name('payment-collection.group-view');
    Route::get('payment-collection/group/{id}/export', [MobizErpController::class, 'receiptReport_group_view_export']);
    Route::get('payment-collection/{id}/export', [MobizErpController::class, 'receiptReport_export']);

    Route::get('payment-collection/{id}/print', [MobizErpController::class, 'receiptReport_print']);
    Route::get('payment-collection/{id}/print-group', [MobizErpController::class, 'receiptReport_print_group']);
    Route::get('payment-collection/{id}/print-customer', [MobizErpController::class, 'receiptReport_print_customer']);
    Route::get('payment-collection/pos/{id}/print', [MobizErpController::class, 'receiptReport_pos_print']);
    Route::get('/invoice-type-collection-report', [MobizErpController::class, 'receiptReport_invoiceTypeCollectionReport'])->name('invoice-type-collection-report');
    Route::get('search-receipt-no', [MobizErpController::class, 'receiptReport_searchReceiptNo']);   
    Route::get('receipt/data', [MobizErpController::class, 'receiptReport_receiptDatatable'])->name('receipt.data');

    Route::get('van-salesorder-report', [MobizErpController::class, 'sales_salesOrderReport']);
    Route::get('van-salesorder/{id}/view', [\App\Http\Controllers\SalesOrderDeskController::class, 'legacyView'])->name('van-salesorder.view');   // (2026-12-05) -> sales-orders/{id}
    Route::get('van-salesorder/{id}/print', [MobizErpController::class, 'sales_salesOrderPrint'])->name('van-salesorder.print');
    
    Route::get('close-so-report', [\App\Http\Controllers\SalesOrderDeskController::class, 'legacyClose']);   // (2026-12-05) closing is on the order desk

    Route::get('van-salesreturn-report', [MobizErpController::class, 'vanReturn_report']);
    Route::get('van-salesreturn/{id}/view', [MobizErpController::class, 'vanReturn_view'])->name('van-salesreturn.view');;
      Route::post('van-salesreturn/{id}/cancel', [MobizErpController::class, 'vanReturn_cancel'])->name('van-salesreturn.cancel');;
    Route::get('van-salesreturn/{id}/check-cancellable', [MobizErpController::class, 'vanReturn_checkCancellable']);
    Route::get('van-salesreturn/{id}/auditlog', [MobizErpController::class, 'vanReturn_auditlog']);
    Route::get('pending-expense', [MobizErpController::class,'expenseMaster_pending_expense']);
    Route::get('expense-view/{id}', [MobizErpController::class,'expenseMaster_expense_view']);
    // (2026-11-22) attach receipts / documents to an expense at any status (also after approval)
    Route::post('expense-view/{id}/documents', [MobizErpController::class,'expenseMaster_addDocuments'])->name('expense.documents.add');
    Route::get('expense-report-view/{id}', [MobizErpController::class,'expenseMaster_expense_report_view']);
    
    Route::post('expense.view.update', [MobizErpController::class,'expenseMaster_expense_update'])->name('expense.view.update');
    
    Route::get('pending-return', [MobizErpController::class, 'sales_pending_return']);
    Route::get('pending-change', [MobizErpController::class, 'sales_pending_change']);
    
    Route::get('return-stock-to-van/{id}', [MobizErpController::class, 'sales_return_to_van_stock']);
    

Route::get('salesman-opening-cash', [MobizErpController::class, 'smOpenCash_index'])->name('salesman-opening-cash.index');
Route::get('salesman-opening-cash/create', [MobizErpController::class, 'smOpenCash_create'])->name('salesman-opening-cash.create');
Route::post('salesman-opening-cash', [MobizErpController::class, 'smOpenCash_store'])->name('salesman-opening-cash.store');
Route::post('salesman-opening-cash/{id}/delete', [MobizErpController::class, 'smOpenCash_delete'])->name('salesman-opening-cash.delete');
    
    Route::get('pending-dayclose-aprovel', [MobizErpController::class, 'main_pending_dayclose_aprovel']);
    Route::get('pending-dayclose/{id}', [MobizErpController::class, 'main_dayclose_view']);
    Route::get('dayclose/{id}/cancel', [MobizErpController::class, 'main_dayclose_cancel']);     
    Route::post('dayclose-aprovel.update', [MobizErpController::class, 'main_day_close_update']);
    
    Route::get('day-close-reverse', [MobizErpController::class, 'main_day_close_reverse_list'])
        ->name('day-close-reverse-list');
    Route::get('day-close-reverse/{id}', [MobizErpController::class, 'main_day_close_reverse_view'])
        ->name('day-close-reverse-view');
    Route::post('day-close-reverse-submit/{id}', [MobizErpController::class, 'main_day_close_reverse'])
        ->name('day-close-reverse-submit');
    
    Route::get('pending-offload-request', [MobizErpController::class, 'vanOffload_pending']);
    Route::get('pending-offload-request/{id}/edit', [MobizErpController::class, 'vanOffload_edit'])->name('pending-offload-request.edit');;
    Route::post('pending-offload-request.update', [MobizErpController::class, 'vanOffload_update'])->name('pending-offload-request.update');;
    
      Route::get('sales-change', [MobizErpController::class, 'sales_sales_change']);
      Route::get('schedule', [MobizErpController::class, 'schedule_index']);
      Route::post('schedule.store', [MobizErpController::class, 'schedule_update'])->name('schedule.store');;

      Route::get('process-pending-data', [MobizErpController::class, 'main_process_pending_data']);
      
      Route::get('customer-process', [MobizErpController::class, 'main_customer_process']);
      Route::get('product-process', [MobizErpController::class, 'main_product_process']);

      Route::get('expense-report', [MobizErpController::class,'expenseMaster_expense_report']);
      Route::get('expense-report/split', [MobizErpController::class,'expenseMaster_expenseReportSplit'])->name('expense-report.split');   // (2026-11-25)
Route::get('expense-cancel', [MobizErpController::class, 'expenseMaster_expense_cancel_list'])
    ->name('expense-cancel-list');
Route::post('expense-cancel-submit/{id}', [MobizErpController::class, 'expenseMaster_expense_cancel'])
    ->name('expense-cancel-submit');
Route::get('expense-audit-log/{id}', [MobizErpController::class, 'expenseMaster_expense_audit_log'])
    ->name('expense-audit-log');
      Route::get('payment-voucher-report', [MobizErpController::class, 'payVoucher_payment_voucher_report']);
      
      Route::get('customer-process-xact', [MobizErpController::class, 'main_customer_process_xact']);
      Route::get('product-process-xact', [MobizErpController::class, 'main_product_process_xact']);
      Route::get('sales-order-xact', [MobizErpController::class, 'main_sales_order_xact']);
      Route::get('sales-xact', [MobizErpController::class, 'main_sales_xact']);
      

    
      Route::get('/get-stock', [MobizErpController::class, 'vanStockRpt_getStock']);

      Route::post('van-offload-request.update', [MobizErpController::class, 'vanOffload_update'])->name('van-offload-request.update');;
    
      // (2026-12-05) Sales orders: one order desk (was SO, Edit SO and Close SO) and one order builder (new / edit / copy).
      // The old addresses open the new pages. The saves are the same (sales-order.store / sales-order.update).
      Route::get('sales-orders', [\App\Http\Controllers\SalesOrderDeskController::class, 'index'])->name('sales-orders');
      Route::get('sales-orders/rows', [\App\Http\Controllers\SalesOrderDeskController::class, 'rows'])->name('sales-orders.rows');
      Route::get('sales-orders/new', [\App\Http\Controllers\SalesOrderDeskController::class, 'create'])->name('sales-order.create');
      Route::get('sales-orders/customer/{id}', [\App\Http\Controllers\SalesOrderDeskController::class, 'customer'])->name('sales-orders.customer');
      Route::get('sales-orders/{id}', [MobizErpController::class, 'sales_salesOrderView'])->whereNumber('id')->name('sales-orders.show');
      Route::get('sales-orders/{id}/edit', [\App\Http\Controllers\SalesOrderDeskController::class, 'edit'])->name('sales-orders.edit');
      Route::get('sales-orders/{id}/lines', [\App\Http\Controllers\SalesOrderDeskController::class, 'lines'])->name('sales-orders.lines');
      Route::post('sales-orders/{id}/close', [\App\Http\Controllers\SalesOrderDeskController::class, 'close'])->name('sales-orders.close');
      Route::post('sales-orders/{id}/cancel', [\App\Http\Controllers\SalesOrderDeskController::class, 'cancel'])->name('sales-orders.cancel');
      Route::get('sales-order', [\App\Http\Controllers\SalesOrderDeskController::class, 'legacyList']);
      Route::get('sales-order-create', [\App\Http\Controllers\SalesOrderDeskController::class, 'legacyNew']);
      Route::get('sales-order/{id}/edit', [\App\Http\Controllers\SalesOrderDeskController::class, 'legacyEdit'])->name('van-salesorder.edit');
      Route::get('sales-order/{id}/cancel', [\App\Http\Controllers\SalesOrderDeskController::class, 'legacyView'])->name('van-salesorder.cancel');

Route::post('sales-order', [MobizErpController::class, 'sales_salesOrderStore'])
    ->name('sales-order.store');

// Order import (paste / PO files) for Create Sales Order – no AI
Route::post('sales-order/import/parse',  [MobizErpController::class, 'orderImport_parse'])->name('sales-order.import.parse');
Route::post('sales-order/import/learn',  [MobizErpController::class, 'orderImport_learn'])->name('sales-order.import.learn');
Route::post('sales-order/import/forget', [MobizErpController::class, 'orderImport_forget'])->name('sales-order.import.forget');
      // (2026-12-05) Deliveries board: to pick / to deliver / to schedule / out for delivery / to invoice. The old list
      // addresses open it on their tab; the saves (pick list, DN, schedule, invoice confirmation) are unchanged.
      Route::get('deliveries', [\App\Http\Controllers\DeliveriesController::class, 'index'])->name('deliveries');
      Route::get('deliveries/rows', [\App\Http\Controllers\DeliveriesController::class, 'rows'])->name('deliveries.rows');
      Route::post('deliveries/dn/{id}/cancel', [\App\Http\Controllers\DeliveriesController::class, 'cancel'])->whereNumber('id')->name('deliveries.dn.cancel');
      Route::get('delivery-note', [\App\Http\Controllers\DeliveriesController::class, 'legacyDeliver']);
      
      Route::get('delivery-note/{id}/edit', [MobizErpController::class, 'sales_delivery_note_edit'])->name('delivery-note.edit');
      // (2026-12-16) date / note of a delivery note before it is invoiced (a direct delivery's GRN follows)
      Route::get('delivery-note/{id}/details', [MobizErpController::class, 'sales_dnDetails'])->whereNumber('id')->name('delivery-note.details');
      Route::post('delivery-note/{id}/details', [MobizErpController::class, 'sales_dnDetailsSave'])->whereNumber('id')->name('delivery-note.details.save');
      
      Route::get('batch-stock', [MobizErpController::class, 'sales_batchStock'])->name('batch-stock'); // stock by batch & expiry (2026-10-19)
      Route::post('delivery-note.update', [MobizErpController::class, 'sales_delivery_update'])->name('delivery-note.update');;
      
      Route::get('sales-return/{id}/edit', [MobizErpController::class, 'sales_salesReturnEdit'])->name('sales-return.edit');
      // ✅ CONFIRMED FIX (2026-08-22): sales-return/{id}/cancel and
      // sales-return/{id}/check-cancellable removed -- the methods they
      // pointed to (GoodsOutReturnController::cancel()/checkCancellable())
      // were removed when cancellation was consolidated into
      // VanSaleReturnReportController::cancel()/checkCancellable() (see
      // van-salesreturn/{id}/cancel and van-salesreturn/{id}/check-cancellable
      // below), so these would otherwise be dangling routes pointing at
      // non-existent methods.
      // NOTE: change_edit() is commented out in GoodsOutReturnController - this route was already broken before the merge.
      
      Route::get('/customer-groups/{id}/add-customer', [MobizErpController::class, 'addCustomerView'])->name('customer-group.add-customer');
      Route::post('/customer-groups/{id}/add-customer', [MobizErpController::class, 'addCustomer'])->name('customer-group.store-customer');
      Route::delete('/customer-groups/{id}/remove-customer/{customerId}', [MobizErpController::class, 'removeCustomer'])->name('customer-group.remove-customer');

      Route::get('sales-order-pending', [\App\Http\Controllers\DeliveriesController::class, 'legacyPick']);
      Route::get('sales-order-dashboard', [MobizErpController::class, 'sales_soDashboard'])->name('sales-order.dashboard');   // (2026-11-26)
      // (2026-12-04) Sales Backorders (was pending-sales-order: the old address and menu item still work)
      Route::get('sales-backorders', [MobizErpController::class, 'sales_pending_sales_order'])->name('sales-backorders');
      Route::get('sales-backorders/rows', [MobizErpController::class, 'sales_backorders_rows'])->name('sales-backorders.rows');
      Route::redirect('pending-sales-order', '/sales-backorders', 301);
      Route::get('sales-order-index', [\App\Http\Controllers\SalesOrderDeskController::class, 'legacyIndex'])->name('sales-order.index');
      Route::post('sale-to-picklist.store', [MobizErpController::class, 'sales_sale_to_picklist_store']);
      Route::post('sale-to-detail-picklist.store', [MobizErpController::class, 'sales_sale_to_detail_picklist_store']);
      
      // (2026-12-04) Pick Lists (was picklist-report, which redirects); "New pick list" opens sales-order-pending
      Route::get('picklists', [MobizErpController::class, 'sales_pick_list_report'])->name('picklists');
      Route::redirect('picklist-report', '/picklists', 301);
      Route::get('picklist/{id}/view', [MobizErpController::class, 'sales_picklist_view']);
      Route::get('picklist/{id}/edit', [MobizErpController::class, 'sales_picklist_edit']);
      Route::get('picklist/{id}/print', [MobizErpController::class, 'sales_picklist_print']);
      Route::get('picklist/cancel/{id}', [MobizErpController::class, 'sales_picklist_cancel']);
      
      Route::get('confirmation-invoice', [\App\Http\Controllers\DeliveriesController::class, 'legacyInvoice']);
      // ROUTE_CONSOLIDATION_FIX: invoice_edit_cancel() (this page's old
      // handler) is deleted - invoice_cancel() below now lists ALL sales
      // invoice types (VAN, SO, POS) in one place, under /invoice-cancel
      // (renamed from /van-cancel since that name was confusing once SO/POS
      // invoices were merged in too). so-cancel and van-cancel are both
      // removed outright (no redirects kept) - update both menu entries to
      // point at /invoice-cancel, or keep just one and delete the other.

      // ✅ MOVED HERE: must be registered BEFORE 'invoice/{id}' below -
      // Laravel matches routes top-to-bottom, and invoice/{id} is a
      // wildcard that swallows /invoice/approvals (treating "approvals"
      // as $id) if it comes first. That's why this page was showing
      // cancel()'s bare "return 'ok';" instead of the approval list.
      Route::get('invoice/customer-search', [MobizErpController::class, 'sales_invoiceCustomerSearch'])->name('invoice.customer-search');   // (2026-12-13) before invoice/{id}
      Route::get('invoice/approvals', [MobizErpController::class, 'sales_approvalList'])->name('invoice.approval-list');
      Route::get('invoice/approvals/{id}/view', [MobizErpController::class, 'sales_approvalView'])->name('invoice.approval-view');
      Route::post('invoice/approvals/{id}/approve', [MobizErpController::class, 'sales_approveInvoice'])->name('invoice.approve');
      Route::post('invoice/approvals/{id}/line-type', [MobizErpController::class, 'sales_approvalLineType'])->whereNumber('id')->name('invoice.approval-line-type');   // (2026-12-12) rate-0 line -> FOC / Sample
      Route::post('invoice/approvals/{id}/reject', [MobizErpController::class, 'sales_rejectInvoice'])->name('invoice.reject');

      Route::delete('invoice/{id}', [MobizErpController::class, 'sales_destroy'])->name('invoice.destroy');
      Route::get('invoice/{id}', [MobizErpController::class, 'sales_cancel'])->name('invoice.cancel');
      
      Route::get('invoice-view/{id}', [MobizErpController::class, 'sales_invoice_view'])->name('invoice.view');
      
      Route::get('invoice-cancel', [MobizErpController::class, 'sales_invoice_cancel']);
      // Route::post('invoice/{id}/cancel', [MobizErpController::class, 'sales_cancel_confirm'])->name('invoice.confirm-cancel');
      // Route::post('invoice/{id}/reversal', [MobizErpController::class, 'sales_invoice_reversal'])->name('invoice.reversal');
      
      Route::post('invoice/{id}/confirm-cancel', [MobizErpController::class, 'sales_cancel_confirm'])->name('invoice.confirm-cancel');
      Route::post('invoice/{id}/reversal', [MobizErpController::class, 'sales_invoice_reversal'])->name('invoice.reversal');

      // Route::get('invoice/cancel/so/sale/{id}', [MobizErpController::class, 'sales_soSaleCancel'])->name('invoice.cancel.so.sale');
      Route::post('invoice/cancel/confirm/{id}', [MobizErpController::class, 'sales_soSaleCancel'])->name('invoice.cancel.so.sale');
      Route::get('sale-to-confirm', [MobizErpController::class, 'sales_sale_to_confirm'])->name('sale.to.confirm');
      Route::post('sale-to-confirm.store', [MobizErpController::class, 'sales_sale_to_confirm_store']);
      Route::get('sales-schedule-pending', [\App\Http\Controllers\DeliveriesController::class, 'legacySchedule']);
      Route::get('sales-re-schedule-pending', [\App\Http\Controllers\DeliveriesController::class, 'legacyOut']);
      Route::get('delivery-note-cancel', [\App\Http\Controllers\DeliveriesController::class, 'legacyInvoice']);   // cancelling a DN is on the Deliveries board (To invoice)
      
      
      Route::post('sale-to-schedule.store', [MobizErpController::class, 'sales_sale_to_schedule_store']);
      Route::get('delivery-loading-pending', [MobizErpController::class, 'sales_delivery_loading_pending']);
      Route::get('delivery/{id}/loading', [MobizErpController::class, 'sales_loading_update']);
      Route::get('/get-customers/{userId}', [MobizErpController::class, 'sales_getCustomersByUser'])->name('get.customers.by.user');
      Route::get('delivery-loading-report', [MobizErpController::class, 'sales_delivery_loading_report']);
      Route::get('delivery-report', [MobizErpController::class, 'sales_delivery_report']);
      Route::get('delivery-report/data', [MobizErpController::class, 'sales_delivery_report_data'])->name('delivery-report.data');
      Route::get('delivery-report/{id}/print', [MobizErpController::class, 'sales_delivery_report_print']);
      
      
      Route::get('/get-product-units', [MobizErpController::class, 'production_getProductUnits'])->name('get-product-units');
      Route::get('/get-selected-product-units', [MobizErpController::class, 'production_getSelectedProductUnits'])->name('get-selected-product-units');
      Route::post('/product/check-barcode', [MobizErpController::class, 'production_checkBarcode'])->name('product.check-barcode');
      Route::get('/get-unit-price', [MobizErpController::class, 'production_get_unit_price'])->name('get-unit-price');
      
      Route::get('day-close-report', [MobizErpController::class, 'main_day_close_report'])->name('day-close-report');
      Route::get('day-close-report/{id}', [MobizErpController::class, 'main_day_close_report_view'])->name('day-close-report-view');
      Route::get('/day-close-print/{id}', [MobizErpController::class, 'main_day_close_report_print'])->name('day-close-print');

      Route::get('/monthly-target', [MobizErpController::class, 'salesExec_index'])->name('monthly-target');
      Route::post('/sales-executives/update', [MobizErpController::class, 'salesExec_update'])->name('sales_executives.update');
      
      Route::get('/user-statement', [MobizErpController::class, 'main_user_statement'])->name('user-statement');
      
      Route::get('/customer-outstanding', [MobizErpController::class, 'main_customer_outstanding'])->name('customer-outstanding');
      Route::get('/aging-report-employee', [MobizErpController::class, 'main_agingReportEmployee'])->name('aging-report-employee');
      Route::get('/aging-report', [MobizErpController::class, 'main_agingReport'])->name('aging-report');
      Route::get('aging-report/export-excel', [MobizErpController::class, 'main_agingReportExportExcel']);
      // (2026-11-19) one customer's ageing: page (Print / PDF) + Email / WhatsApp
      Route::get('aging-report/customer/{id}', [MobizErpController::class, 'main_agingCustomer'])->whereNumber('id')->name('aging-report.customer');
      Route::post('aging-share/info', [MobizErpController::class, 'main_agingShareInfo'])->name('aging-share.info');
      Route::post('aging-share/mail', [MobizErpController::class, 'main_agingShareMail'])->name('aging-share.mail');
      Route::get('/attendance-report', [MobizErpController::class, 'main_attendance_report'])->name('attendance-report');
      

      // Route::get('sale-to-confirm', 'YourController@saleToConfirm')->name('sale.to.confirm');

    //   Route::post('order-to-sale.store', [MobizErpController::class, 'sales_order_to_sale_store']);
    //   Route::get('sales-invoice-pending', [MobizErpController::class, 'sales_sales_invoice_pending']);
    //   
    //   Route::get('pick-list-pending', [MobizErpController::class, 'sales_pick_list_pending']);
    //  
     
    //   Route::get('delivery-loading-pending', [MobizErpController::class, 'sales_delivery_loading_pending']);
    //   Route::get('delivery/{id}/loading', [MobizErpController::class, 'sales_loading_update']);
    //   
    //   
    //   Route::get('vanrsale/{id}/view-confirm', [MobizErpController::class, 'sales_view_confirm'])->name('vansale.view-confirm');;
    //   

    //   Route::post('pending-sales.update', [MobizErpController::class, 'sales_pending_sales_update'])->name('pending-sales.update');;

      Route::get('van-transfar-pending', [MobizErpController::class, 'vanTransfer_pending']);
      Route::get('van-transfar/{id}/edit', [MobizErpController::class, 'vanTransfer_edit'])->name('van-transfar.edit');;
      Route::post('van-transfar.update', [MobizErpController::class, 'vanTransfer_update'])->name('van-transfar.update');;
      Route::post('sales-order.update', [MobizErpController::class, 'sales_salesOrderUpdate'])->name('sales-order.update');;
      Route::post('sales-return.update', [MobizErpController::class, 'sales_salesReturnUpdate'])->name('sales-return.update');;
      Route::post('sales-change.update', [MobizErpController::class, 'sales_change_update'])->name('sales-change.update');;
      

      Route::get('/coupons/index', [MobizErpController::class, 'coupon_index'])->name('coupons.index');
      Route::get('/coupons/create', [MobizErpController::class, 'coupon_create'])->name('coupons.create');
      Route::post('/coupons/store', [MobizErpController::class, 'coupon_store'])->name('coupons.store');
      Route::get('coupon/{id}/view', [MobizErpController::class, 'coupon_view']);
      Route::get('bom/create', [MobizErpController::class, 'production_bomCreate'])->name('bom/create');
      Route::get('bom/list', [MobizErpController::class, 'production_bomIndex'])->name('bom.index');
      Route::post('bom-store', [MobizErpController::class, 'production_bomStore'])->name('bom-store');
      Route::get('/get-units/{product_id}', [MobizErpController::class, 'production_getUnits'])->name('get-units');
       Route::get('/get-bom-units/{product_id}', [MobizErpController::class, 'production_getbomUnits'])->name('get-bom-units');
      Route::get('production/create', [MobizErpController::class, 'production_create']);
      // Route::get('production-create/{id}', [MobizErpController::class, 'production_getProductDetails']);
      Route::get('production-create/{product_id}/{master_id}/{bom_id?}', [MobizErpController::class, 'production_getProductDetailsBom']);

      
      Route::get('/get-production-order-details', [MobizErpController::class, 'production_showDetails'])->name('production.order.product.details');
      Route::get('production/dashboard', [MobizErpController::class, 'production_dashboard'])->name('production.dashboard');
      Route::get('production/dashboard/drill', [MobizErpController::class, 'production_dashboardDrill'])->name('production.dashboard.drill');
      Route::get('list/production', [MobizErpController::class, 'production_index'])->name('production-order.index');
      Route::get('list/production-data', [MobizErpController::class, 'production_indexAjax'])->name('production.index.ajax');
      Route::get('/get-product-details/{product_id}', [MobizErpController::class, 'production_getProductDetails'])->name('get-product-details');
      Route::post('production-store', [MobizErpController::class, 'production_store'])->name('production-store');
      Route::get('bom.view/{id}', [MobizErpController::class, 'production_bomView']);
      Route::get('production.view/{id}', [MobizErpController::class, 'production_view']);
      Route::get('production.edit/{id}', [MobizErpController::class, 'production_edit_production']);
      
      Route::get('shift-detail/list', [MobizErpController::class, 'production_shift_detail_list']);
      

      Route::get('production-order/create', [MobizErpController::class, 'production_orderCreate']);
      Route::get('list-production-order', [MobizErpController::class, 'production_orderIndex']);
      Route::post('production-order-store', [MobizErpController::class, 'production_orderStore'])->name('production-order-store');
      Route::post('production-order.update', [MobizErpController::class, 'production_orderUpdate'])->name('production-order.update');
      
      Route::get('production-order.view/{id}', [MobizErpController::class, 'production_orderView']);
      Route::get('production-order.edit/{id}', [MobizErpController::class, 'production_orderEdit']);
      // Route::get('production-detail/list', [MobizErpController::class, 'production_orderProductionList']);
      Route::get('production-detail/list', [MobizErpController::class, 'production_orderProductionListNew']);
      // Route::get('production-detail/list/new', [MobizErpController::class, 'production_orderProductionListNew']);
      
      Route::get('production-order/list/active', [MobizErpController::class, 'production_orderActiveIndex']);
      Route::get('production-order.close/{id}', [MobizErpController::class, 'production_orderClose']);

      Route::get('production-order/list/deactive', [MobizErpController::class, 'production_orderDeactiveIndex']);
      Route::get('production-order.open/{id}', [MobizErpController::class, 'production_orderOpen']);
     
      Route::get('stock-transfer/create', [MobizErpController::class, 'warehouse_stockTransferCreate']);
      Route::get('stock-transfer/list', [MobizErpController::class, 'warehouse_stockTransferIndex']);
      Route::post('product-stock-transfer-store', [MobizErpController::class, 'warehouse_stockTransferStore'])->name('product-stock-transfer-store');

Route::get('production-qr/{id}', [MobizErpController::class, 'production_generateQr'])->name('production.qr');
      // product transfer
      Route::get('product-transfer/create', [MobizErpController::class, 'prodTransfer_create']);
      Route::get('product-transfer/list', [MobizErpController::class, 'prodTransfer_index']);
      Route::post('product-transfer-store', [MobizErpController::class, 'prodTransfer_store']);
      Route::post('product-confirm-transfer/confirm/stock/{id}', [MobizErpController::class, 'prodTransfer_confirm'])->name('product-transfer.confirm-stock');
      Route::get('product-transfer.view/{id}', [MobizErpController::class, 'prodTransfer_view'])->name('product-transfer.view');
      Route::get('/product-transfer/{id}/edit', [MobizErpController::class, 'prodTransfer_edit'])->name('product-transfer.edit');
      Route::post('product-transfer/{id}/update', [MobizErpController::class, 'prodTransfer_update'])->name('product-transfer.update');
Route::get('product-transfer-print/{id}', [MobizErpController::class, 'prodTransfer_print'])->name('production.print');

      // Route::get('product-stock-transfer.view/{id}', [ProductStockTransaferController::class,'view']);
      Route::get('stock-transfer/view/{id}', [MobizErpController::class, 'warehouse_stockTransferView'])->name('product-stock-transfer.view');
            Route::get('stock-transfer/print/{id}', [MobizErpController::class, 'warehouse_stockTransferPrint'])->name('product-stock-transfer.print');
      Route::post('/get-stock', [MobizErpController::class, 'warehouse_stockTransferGetStock']);
      Route::post('/get-stock-batchwise', [MobizErpController::class, 'warehouse_stockTransferGetStockBatchwise']);
      Route::post('/check-stock', [MobizErpController::class, 'warehouse_stockTransferCheckStock'])->name('check.stock');

      Route::get('stock-transfer/draft-list', [MobizErpController::class, 'warehouse_stockTransferDraftIndex'])->name('product-stock-transfer.draft-index');
      Route::get('stock-transfer/edit/{id}', [MobizErpController::class, 'warehouse_stockTransferConfirmPage'])->name('product-stock-transfer.edit');
      Route::get('stock-transfer/edit/stock/{id}', [MobizErpController::class, 'warehouse_stockTransferEdit'])->name('product-stock-transfer.edit-stock');
      Route::put('stock-transfer/update/{id}', [MobizErpController::class, 'warehouse_stockTransferUpdate'])->name('product-stock-transfer.update');
      
     Route::post('product-stock-transfer/confirm/{id}', [MobizErpController::class, 'warehouse_stockTransferConfirm'])->name('product-stock-transfer.confirm');

// Add this route in your web.php file
Route::get('/material-transfer-reports', [MobizErpController::class, 'warehouse_materialTransferReport'])->name('material.transfer.report');
      Route::get('purchase/list', [MobizErpController::class, 'production_purchase_list']);
      Route::get('purchase.view/{id}', [MobizErpController::class, 'production_purchase_view']);
      Route::get('/get-shift-details', [MobizErpController::class, 'shift_getShiftDetails'])->name('get-shift-details');
      
     
      

// other-invoice resource expanded (2026-10-19): the controller's methods are now
// openingBalance_* in MobizErpController. Same URLs, verbs and route names
// as Route::resource; show/edit/update/destroy never existed in the controller.
Route::get('other-invoice', [MobizErpController::class, 'openingBalance_index'])->name('other-invoice.index');
Route::get('other-invoice/create', [MobizErpController::class, 'openingBalance_create'])->name('other-invoice.create');
Route::post('other-invoice', [MobizErpController::class, 'openingBalance_store'])->name('other-invoice.store');
Route::delete('/other-invoice/{id}/delete', [MobizErpController::class, 'openingBalance_delete'])->name('other-invoice.delete');
Route::post('other-invoice/check-duplicate-invoice-no', [MobizErpController::class, 'openingBalance_checkDuplicateInvoiceNo'])
    ->name('other-invoice.checkDuplicateInvoiceNo');
      Route::get('/export-invoices', [MobizErpController::class, 'openingBalance_export_invoices']);
Route::get('/download-template', [MobizErpController::class, 'openingBalance_downloadTemplate'])->name('download-template');
      Route::get('/employee-opening-balance/export/excel', [MobizErpController::class, 'empOpenBal_export'])
      ->name('employee-opening-balance.export');
      // (2026-11-16) was Route::resource('employee-opening-balance', EmployeeOpeningBalanceController::class) - explicit routes, only actions that exist
      Route::get('employee-opening-balance', [MobizErpController::class, 'empOpenBal_index'])->name('employee-opening-balance.index');
      Route::get('employee-opening-balance/create', [MobizErpController::class, 'empOpenBal_create'])->name('employee-opening-balance.create');
      Route::post('employee-opening-balance', [MobizErpController::class, 'empOpenBal_store'])->name('employee-opening-balance.store');
Route::delete('/employee-opening-balance/{id}/delete', [MobizErpController::class, 'empOpenBal_delete'])->name('employee-opening-balance.delete');      Route::get('/emp-opening-list', [MobizErpController::class, 'empOpenList_index'])->name('emp-opening.index');
      Route::post('/emp-opening-list/report', [MobizErpController::class, 'empOpenList_showReport'])->name('emp-opening.show');
      
      // (2026-11-16) was Route::resource('opening-customer-stock', OpeningCustomerStockController::class) - explicit routes, only actions that exist
      Route::get('opening-customer-stock', [MobizErpController::class, 'openCustStock_index'])->name('opening-customer-stock.index');
      Route::get('opening-customer-stock/create', [MobizErpController::class, 'openCustStock_create'])->name('opening-customer-stock.create');
      Route::post('opening-customer-stock', [MobizErpController::class, 'openCustStock_store'])->name('opening-customer-stock.store');
      Route::get('/price-group', [MobizErpController::class, 'priceGroup_index'])->name('price-group');
      Route::get('/price-group.create', [MobizErpController::class, 'priceGroup_create'])->name('price-group.create');
      Route::post('price-group.store', [MobizErpController::class, 'priceGroup_store'])->name('price-group.store');
      
      Route::get('price_groups/{id}/edit', [MobizErpController::class, 'priceGroup_editPriceGroup'])->name('price_groups.edit');
      Route::post('price_groups/{id}/updateRates', [MobizErpController::class, 'priceGroup_updateRates'])->name('price_groups.updateRates');

Route::get('price-groups/{id}/link-routes', [MobizErpController::class, 'priceGroup_linkRoutes'])->name('price-groups.link-routes');
Route::post('price-groups/{id}/add-route', [MobizErpController::class, 'priceGroup_addRoute'])->name('price_groups.add-route');
Route::delete('price-groups/unlink-route/{id}', [MobizErpController::class, 'priceGroup_unlinkRoute'])->name('price_groups.unlink-route');
Route::post('price-groups/{id}/save-linked-routes', [MobizErpController::class, 'priceGroup_saveLinkedRoutes'])->name('price_groups.save-linked-routes');

Route::get('price-groups/{id}/link-customer', [MobizErpController::class, 'priceGroup_linkCustomers'])->name('price-groups.link-customer');
Route::post('price-groups/{id}/add-customer', [MobizErpController::class, 'priceGroup_addCustomer'])->name('price_groups.add-customer');
Route::delete('price-groups/unlink-customer/{id}', [MobizErpController::class, 'priceGroup_unlinkCustomer'])->name('price_groups.unlink-customer');
Route::post('price-groups/{id}/save-linked-customer', [MobizErpController::class, 'priceGroup_saveLinkedCustomers'])->name('price_groups.save-linked-customer');


Route::get('/{id}/link-customer-groups', [MobizErpController::class, 'priceGroup_linkCustomerGroups'])->name('price-groups.link-customer-groups');
    Route::post('price-groups/{id}/add-customer-group', [MobizErpController::class, 'priceGroup_addCustomerGroup'])->name('price_groups.add-customer-group');
    Route::delete('price-groups/unlink-customer-group/{id}', [MobizErpController::class, 'priceGroup_unlinkCustomerGroup'])->name('price_groups.unlink-customer-group');
    Route::post('price-groups/{id}/save-linked-customer-groups', [MobizErpController::class, 'priceGroup_saveLinkedCustomerGroups'])->name('price_groups.save-linked-customer-groups');

      Route::get('customers.link-price-group/{id}', [MobizErpController::class, 'sales_customerPriceGroup'])->name('customers.link-price-group');
      Route::post('customers/linkPriceGroup', [MobizErpController::class, 'sales_customerLinkPriceGroup'])->name('customers.linkPriceGroup');
      Route::get('/products/search', [MobizErpController::class, 'production_searchProduct'])->name('products.search');
      Route::get('/foc-approval-pending', [MobizErpController::class, 'sales_foc_approval_pending'])->name('foc-approval-pending');
      Route::get('/foc-approve/{id}', [MobizErpController::class, 'sales_foc_approve'])->name('foc-approve');
      Route::post('/upload-opening-balance', [MobizErpController::class, 'tally_uploadOpeningBalance'])->name('uploadOpeningBalance');
      Route::post('/upload-opening-stock', [MobizErpController::class, 'tally_uploadOpeningStock'])->name('uploadOpeningStock');

      // (2026-11-16) was Route::resource('water-reason', WaterReasonController::class) - explicit routes, only actions that exist
      Route::get('water-reason', [MobizErpController::class, 'waterReason_index'])->name('water-reason.index');
      Route::get('water-reason/create', [MobizErpController::class, 'waterReason_create'])->name('water-reason.create');
      Route::post('water-reason', [MobizErpController::class, 'waterReason_store'])->name('water-reason.store');
      Route::get('water-reason/{water_reason}/edit', [MobizErpController::class, 'waterReason_edit'])->name('water-reason.edit');
      Route::match(['put', 'patch'], 'water-reason/{water_reason}', [MobizErpController::class, 'waterReason_update'])->name('water-reason.update');
      Route::delete('water-reason/{water_reason}', [MobizErpController::class, 'waterReason_destroy'])->name('water-reason.destroy');
      //   Route::get('royal', [MobizErpController::class, 'main_royal']);
      Route::get('/check-serial-availability/{serial_number}', [MobizErpController::class, 'coupon_checkSerialAvailability']);

      Route::get('/group-cheque-collection', [MobizErpController::class, 'group_cheque_collection'])->name('group-cheque-collection');
      Route::get('/payment-collection-new', [MobizErpController::class, 'payment_collection_new_filter'])->name('payment-collection-new');
      
      Route::post('/payment-collection-new.store', [MobizErpController::class, 'payment_collection_new_store'])->name('payment-collection-new.store');
      // Payment Advice import (2026-10-12): match a group's payment advice Excel (Nesto etc.) to open invoices — JSON only, saves nothing.
      Route::post('/payment-collection-new/match-advice', [MobizErpController::class, 'payment_advice_match'])->name('payment-collection-new.match-advice');
      // Supplier Refund (2026-10-07): money received back from a supplier, entered from Collections.
      Route::post('/supplier-refund.store', [MobizErpController::class, 'supplierRefund_store'])->name('supplier-refund.store');
      Route::get('/supplier-refund/{id}/view', [MobizErpController::class, 'supplierRefund_view'])->name('supplier-refund.view');
      Route::get('/supplier-refund/{id}/print', [MobizErpController::class, 'supplierRefund_print'])->name('supplier-refund.print');

      Route::get('/cheque.view/{id}', [MobizErpController::class, 'cheque_view'])->name('cheque.view');
      

      Route::get('/cheque-collection-report', [MobizErpController::class, 'cheque_collection_report'])->name('cheque-collection-report');
      Route::get('/cheque-report.view/{id}', [MobizErpController::class, 'cheque_report_view']);
      
      
      Route::get('/fetch-customer-invoices', [MobizErpController::class, 'fetchCustomerInvoices'])->name('fetch.customer.invoices');
      Route::get('/fetch-group-invoices', [MobizErpController::class, 'fetchGroupInvoices'])->name('fetch.group.invoices');

      Route::get('/payment-collection-new-filter', [MobizErpController::class, 'payment_collection_new_filter'])->name('payment-collection-new-filter');
    
    // Unified repost page
    Route::get('/receipts/repost', [MobizErpController::class, 'repostUnifiedForm'])
        ->name('receipts.repost_unified');

    // Posting Web receipt
    Route::post('/receipts/repost/web', [MobizErpController::class, 'repostSingleReceipt'])
        ->name('repost-single');

    // Posting App receipt
    Route::post('/receipts/repost/app/{id}', [MobizErpController::class, 'repostAppReceipt'])
        ->name('repost-app');

      Route::get('bom/{id}/edit',[MobizErpController::class, 'production_bomEdit'])->name('bom.edit');
     Route::delete('bom/delete/{id}', [MobizErpController::class, 'production_bomDelete'])->name('bom.delete');
      
Route::put('bom-update/{bom}', [MobizErpController::class, 'production_bomUpdate'])->name('bom.update');


Route::get('invoice-list', [MobizErpController::class, 'sales_invoice_list'])->name('invoice.index');;
// ROUTE_CONSOLIDATION_FIX: invoice-list/{id}/edit -> edit() and its submit
// target /invoice/{id}/update -> update() were both discarded (and the
// controller methods deleted) in favor of invoice/{id}/edit below, which
// already covered everything this screen did (same payment-allocation and
// awaiting-approval locks, same GL reverse/repost) and more (idempotency
// guard, row-level locking, a no-financial-change fast path) via
// invoice_edit()/all_update(). The 'invoice.edit' route name now points at
// that screen instead, so any existing route('invoice.edit', $id) link
// keeps working unchanged.
Route::get('/delete-unit/{id}', [MobizErpController::class, 'production_deleteUnit'])->name('unit.delete');

// BLADE_CONSOLIDATION_FIX: 'invoice' -> invoice() and its view
// ('invoice.invoice') were discarded - that page (the actual target of the
// "Invoice Edit" menu entry, menus.url='invoice') duplicated invoice-list's
// job with no date filter and a couple of display bugs; see the
// BLADE_CONSOLIDATION_FIX comment above invoice_edit() in GoodsOutController.
// invoice.index (invoice-list, below) is now the single listing page, and
// has the Customer Code column that only this retired page had. No redirect
// kept here, per the same "no redirects required" call already made for
// van-cancel/so-cancel - the menus row (id=40) needs its url updated from
// 'invoice' to 'invoice-list' manually.
Route::get('invoice/{id}/edit', [MobizErpController::class, 'sales_invoice_edit'])->name('invoice.edit');
Route::post('/invoice-all/{id}/update', [MobizErpController::class, 'sales_all_update'])->name('invoice-all.update');

Route::get('pending-production', [MobizErpController::class, 'production_production_pending'])->name('production.pending');
Route::post('production-confirm-preview/{id}', [MobizErpController::class, 'production_productionConfirmPreview'])->name('production.confirm-preview');
Route::get('production/{id}/edit',[MobizErpController::class, 'production_edit'])->name('production.edit');
Route::post('production-update/{id}', [MobizErpController::class, 'production_update'])->name('production.update');
Route::get('production-component-batches', [MobizErpController::class, 'production_componentBatches'])->name('production.component-batches');
Route::post('production.pending.update/{id}', [MobizErpController::class, 'production_pendingUpdate'])->name('production.pending.update');

// Production damage & recycle (2026-10-14)
Route::get('production-recycle', [MobizErpController::class, 'production_recycleIndex'])->name('production.recycle.index');
Route::get('production-recycle/create', [MobizErpController::class, 'production_recycleCreate'])->name('production.recycle.create');
Route::post('production-recycle', [MobizErpController::class, 'production_recycleStore'])->name('production.recycle.store');
Route::get('production-recycle/ajax/damage-stock', [MobizErpController::class, 'production_recycleDamageStock'])->name('production.recycle.stock');
Route::get('production-recycle/ajax/reverse-bom', [MobizErpController::class, 'production_recycleReverseBom'])->name('production.recycle.bom');
Route::get('production-recycle/ajax/kg-per-unit', [MobizErpController::class, 'production_recycleKgPerUnit'])->name('production.recycle.kg');
Route::get('production-recycle/{id}', [MobizErpController::class, 'production_recycleView'])->name('production.recycle.view');
Route::get('production-recycle/{id}/edit', [MobizErpController::class, 'production_recycleEdit'])->name('production.recycle.edit');
Route::put('production-recycle/{id}', [MobizErpController::class, 'production_recycleUpdate'])->name('production.recycle.update');
Route::post('production-recycle/{id}/confirm', [MobizErpController::class, 'production_recycleConfirm'])->name('production.recycle.confirm');
Route::post('production-recycle/{id}/cancel', [MobizErpController::class, 'production_recycleCancel'])->name('production.recycle.cancel');


// ✅ NEW: production cost-deviation approval flow - same pattern as the
// invoice.approval-* routes above (GoodsOutController).
Route::get('production/approvals', [MobizErpController::class, 'production_productionApprovalList'])->name('production.approval-list');
Route::get('production/approvals/{id}/view', [MobizErpController::class, 'production_productionApprovalView'])->name('production.approval-view');
Route::post('production/approvals/{id}/approve', [MobizErpController::class, 'production_approveProduction'])->name('production.approve');
Route::post('production/approvals/{id}/reject', [MobizErpController::class, 'production_rejectProduction'])->name('production.reject');

   
Route::post('cheque-collection.store', [MobizErpController::class, 'cheque_collection_store'])->name('cheque-collection.store');

Route::get('van-transfer-report', [MobizErpController::class, 'vanTransfer_report']);

Route::get('/van-transfar-report/{id}/view', [MobizErpController::class, 'vanTransfer_showDetails'])->name('vantransfar.view');

Route::get('/account-heads', [MobizErpController::class, 'acHead_index']);
Route::get('/account-heads/new', [MobizErpController::class, 'acHead_create'])->name('account-heads.new');
Route::post('/account-heads-store', [MobizErpController::class, 'acHead_store'])->name('account-heads-store');

Route::get('/account-heads.edit/{id}', [MobizErpController::class, 'acHead_edit'])->name('account-heads.edit');
Route::post('/account-heads-update', [MobizErpController::class, 'acHead_update'])->name('account-heads-update');
Route::delete('account-heads/{id}', [MobizErpController::class, 'acHead_destroy'])->name('account-heads.destroy');
// Warehouse stock adjustment (renamed from "opening stock" 2026-11-09)
Route::get('/warehouse-stock-adjustment', [MobizErpController::class, 'whAdjust_index'])->name('warehouse-stock-adjustment.index');
Route::get('/warehouse-stock-adjustment/create', [MobizErpController::class, 'whAdjust_create'])->name('warehouse-stock-adjustment.create');
Route::get('/warehouse-stock-adjustment/cost', [MobizErpController::class, 'whAdjust_cost'])->name('warehouse-stock-adjustment.cost');
Route::get('/warehouse-stock-adjustment/products', [MobizErpController::class, 'whAdjust_products'])->name('warehouse-stock-adjustment.products');
Route::post('/warehouse-stock-adjustment', [MobizErpController::class, 'whAdjust_store'])->name('warehouse-stock-adjustment.store');
Route::get('/warehouse-stock-adjustment/{id}', [MobizErpController::class, 'whAdjust_view'])->whereNumber('id')->name('warehouse-stock-adjustment.view');
// old URLs / route names → redirect to the new pages (menu links, bookmarks)
Route::get('/warehouse-opening-stock/create', [MobizErpController::class, 'whAdjust_legacy'])->name('warehouse-opening-stock.create');
Route::post('/warehouse-opening-stock/store', [MobizErpController::class, 'whAdjust_store'])->name('warehouse-opening-stock.store');
Route::get('/warehouse-opening-stock/list', [MobizErpController::class, 'whAdjust_legacy'])->name('warehouse-opening-stock/list');
Route::get('/warehouse.view/{id}', [MobizErpController::class, 'whAdjust_legacy'])->whereNumber('id')->name('warehouse.view');

// Purchase dashboard (2026-11-03)
Route::get('/purchase-dashboard', [MobizErpController::class, 'purchaseDash_index'])->name('purchase.dashboard');
Route::get('/purchase-dashboard/data', [MobizErpController::class, 'purchaseDash_data'])->name('purchase.dashboard.data');
Route::get('/purchase-dashboard/drill/{type}', [MobizErpController::class, 'purchaseDash_drill'])->name('purchase.dashboard.drill');
Route::get('warehouse-purchase/data', [MobizErpController::class, 'warehouse_purchaseData']);
Route::get('/warehouse-purchase/create', [MobizErpController::class, 'warehouse_purchaseCreate'])->name('warehouse-purchase.create');
Route::post('/warehouse-purchase/store', [MobizErpController::class, 'warehouse_purchaseStore'])->name('warehouse-purchase.store');
Route::get('/warehouse-purchase/list', [MobizErpController::class, 'warehouse_purchaseIndex'])->name('warehouse-purchase/list');
Route::get('/warehouse-purchase.view/{id}', [MobizErpController::class, 'warehouse_purchaseView'])->name('warehouse-purchase.view');
Route::get('/warehouse-purchase.edit/{id}', [MobizErpController::class, 'warehouse_purchaseEdit'])->name('warehouse-purchase.edit');
Route::post('/warehouse-purchase.update/store', [MobizErpController::class, 'warehouse_purchaseUpdate'])->name('warehouse-purchase.update');
Route::get('/warehouse-purchase/pending', [MobizErpController::class, 'warehouse_purchasePending'])->name('warehouse-purchase/pending');
Route::get('/warehouse-purchase.view-confirm/{id}', [MobizErpController::class, 'warehouse_purchaseViewConfirm'])->name('warehouse-purchase.view-confirm');
Route::post('/warehouse-purchase.confirmation', [MobizErpController::class, 'warehouse_purchaseConfirmation'])->name('warehouse-purchase.confirmation');
Route::get('/warehouse-purchase/confirm-list', [MobizErpController::class, 'warehouse_purchaseConfirmList'])->name('warehouse-purchase/confirm-list');
Route::get('/warehouse-purchase/all-list', [MobizErpController::class, 'warehouse_purchaseAllList'])->name('warehouse-purchase/all-list');
// MERGE 2026-10-15: WarehousePurchaseController::view_confirm_detail() does not exist, so this route always failed. Restore once the method is written.
// Route::get('/warehouse-purchase.view-confirm-detail/{id}', [WarehouseController::class, 'view_confirm_detail'])->name('warehouse-purchase.view-confirm-detail');
Route::get('warehouse-product-history', [MobizErpController::class, 'warehouse_purchaseProductHistory']);
// Route::get('/warhouse-purchase/cancel/{id}', [WarehousePurchaseController::class, 'purchase_cancel'])->name('warhouse-purchase/cancel');
Route::post('/warhouse-purchase/cancel/{id}', [MobizErpController::class, 'warehouse_purchaseCancel'])->name('warhouse-purchase/cancel');
Route::post('/warhouse-purchase/edit-cancel/{id}', [MobizErpController::class, 'warehouse_purchaseEditCancel'])->name('warhouse-purchase/edit-cancel');
Route::get('warehouse-purchase/by-supplier',  [MobizErpController::class, 'warehouse_getPurchasesBySupplier'])->name('warehouse-purchase.by-supplier');
Route::get('warehouse-purchase/for-copy/{id}', [MobizErpController::class, 'warehouse_getPurchaseForCopy'])->name('warehouse-purchase.for-copy');
Route::get('/warehouse-purchase.print/{id}', [MobizErpController::class, 'warehouse_purchasePrint'])->name('warehouse-purchase.print');
// (2026-12-13) purchase documents: files on a purchase, and renewing an asset type's company document from the purchase
Route::post('/warehouse-purchase/{id}/files', [\App\Http\Controllers\PurchaseDocController::class, 'upload'])->whereNumber('id')->name('warehouse-purchase.files');
Route::get('/warehouse-purchase/{id}/files/{docId}', [\App\Http\Controllers\PurchaseDocController::class, 'open'])->whereNumber('id')->whereNumber('docId')->name('warehouse-purchase.file');
Route::delete('/warehouse-purchase/{id}/files/{docId}', [\App\Http\Controllers\PurchaseDocController::class, 'remove'])->whereNumber('id')->whereNumber('docId')->name('warehouse-purchase.file.remove');
Route::post('/warehouse-purchase/{id}/renew/{detailId}', [\App\Http\Controllers\PurchaseDocController::class, 'renew'])->whereNumber('id')->whereNumber('detailId')->name('warehouse-purchase.renew');

Route::post('stock/check-availability', [MobizErpController::class, 'stockCheck_check'])
    ->name('stock.check-availability');

// purchase return
Route::get('/warehouse-purchase-return/create', [MobizErpController::class, 'warehouse_purchaseReturnCreate'])->name('warehouse-purchase-return.create');
Route::post('/warehouse-purchase-return/store', [MobizErpController::class, 'warehouse_purchaseReturnStore'])->name('warehouse-purchase-return.store');
Route::get('/warehouse-purchase-return/list', [MobizErpController::class, 'warehouse_purchaseReturnIndex'])->name('warehouse-purchase-return/list');
Route::get('/warehouse-purchase-return.view/{id}', [MobizErpController::class, 'warehouse_purchaseReturnView'])->name('warehouse-purchase-return.view');
Route::get('/warehouse-purchase-return.edit/{id}', [MobizErpController::class, 'warehouse_purchaseReturnEdit'])->name('warehouse-purchase-return.edit');
Route::put('/warehouse-purchase-return/{id}', [MobizErpController::class, 'warehouse_purchaseReturnUpdate'])->name('warehouse-purchase-return.update');
Route::get('/warehouse-purchase-return/pending', [MobizErpController::class, 'warehouse_purchaseReturnPending'])->name('warehouse-purchase-return/pending');
Route::get('/warehouse-purchase-return.view-confirm/{id}', [MobizErpController::class, 'warehouse_purchaseReturnViewConfirm'])->name('warehouse-purchase-return.view-confirm');
// Route::get('/warehouse-purchase-return.cancel/{id}', [WarehousePurchaseReturnController::class, 'cancel'])->name('warehouse-purchase-return.cancel');

Route::post('/warehouse-purchase-return.confirmation', [MobizErpController::class, 'warehouse_purchaseReturnConfirmation'])->name('warehouse-purchase-return.confirmation');
Route::get('/warehouse-purchase-return/confirm-list', [MobizErpController::class, 'warehouse_purchaseReturnConfirmList'])->name('warehouse-purchase-return/confirm-list');
// MERGE 2026-10-15: WarehousePurchaseReturnController::view_confirm_detail() does not exist, so this route always failed. Restore once the method is written.
// Route::get('/warehouse-purchase-return.view-confirm-detail/{id}', [WarehouseController::class, 'view_confirm_detail'])->name('warehouse-purchase-return.view-confirm-detail');
Route::post('/warhouse-purchase-return/cancel/{id}', [MobizErpController::class, 'warehouse_purchaseReturnPurchaseCancel'])->name('warhouse-purchase-return/cancel');
Route::get('/warehouse-purchase-return.print/{id}', [MobizErpController::class, 'warehouse_purchaseReturnPrint'])->name('warehouse-purchase-return.print');
// Cancel routes
Route::post('warehouse-purchase-return/cancel/{id}', [MobizErpController::class, 'warehouse_purchaseReturnCancel'])->name('warehouse-purchase-return.cancel');
Route::post('warehouse-purchase-return/cancel-with-reason/{id}', [MobizErpController::class, 'warehouse_purchaseReturnCancelWithReason'])->name('warehouse-purchase-return.cancel-with-reason');
Route::get('purchase-return-get-audit-logs/{id}', [MobizErpController::class, 'warehouse_purchaseReturnGetAuditLogs'])->name('get-audit-logs');
Route::get('warehouse-purchase-return/check-payment/{id}', [MobizErpController::class, 'warehouse_purchaseReturnCheckPayment']);
Route::post('warehouse-purchase-return/update-batch',[MobizErpController::class, 'warehouse_purchaseReturnUpdateBatch'])->name('warehouse-purchase-return.update-batch');
Route::get('warehouse-purchase-return/data',[MobizErpController::class, 'warehouse_purchaseReturnData']);

Route::get('/get-units-type', [MobizErpController::class, 'warehouse_getLocations'])->name('get-units-type');

Route::get('/get-units-bom/{product_id}', [MobizErpController::class, 'production_productGetUnitsBom'])->name('get-units-bom');

Route::get('get-bom', [MobizErpController::class, 'production_getUnitsBom']) ->name('get-bom');

Route::get('/print-label', [MobizErpController::class, 'printer_printLabel']);
// Shift-wise products & end of shift (merged into ProductionController; same URLs and route names)
Route::get('shift_wise_products', [MobizErpController::class, 'production_shiftWiseProductIndex'])->name('shift_wise_products.index');
Route::get('shift_wise_products/create', [MobizErpController::class, 'production_shiftWiseProductCreate'])->name('shift_wise_products.create');
Route::post('shift_wise_products', [MobizErpController::class, 'production_shiftWiseProductStore'])->name('shift_wise_products.store');
Route::get('shift_wise_products/{id}/edit', [MobizErpController::class, 'production_shiftWiseProductEdit'])->name('shift_wise_products.edit');
Route::put('shift_wise_products/{id}', [MobizErpController::class, 'production_shiftWiseProductUpdate'])->name('shift_wise_products.update');
Route::delete('shift_wise_products/{shift_wise_product}', [MobizErpController::class, 'production_shiftWiseProductDestroy'])->name('shift_wise_products.destroy');
Route::post('/update-shift-end', [MobizErpController::class, 'production_updateCurrentListing']);
Route::get('/shift-end/production', [MobizErpController::class, 'production_end_shift'])->name('production.endshift.form');
Route::get('/shift-reopen', [MobizErpController::class, 'production_shiftReopenIndex'])->name('production.shift.reopen');
Route::post('/shift-reopen/legacy', [MobizErpController::class, 'production_shiftReopenLegacy'])->name('production.shift.reopen.legacy');
Route::post('/shift-reopen/{id}', [MobizErpController::class, 'production_shiftReopen'])->name('production.shift.reopen.do');
Route::post('/shift-skip', [MobizErpController::class, 'production_shiftSkip'])->name('production.shift.skip');
// Production Adjustment (2026-10-17) — access controlled from program access
Route::get('production-adjustment', [MobizErpController::class, 'production_paIndex'])->name('production.adjustment.index');
Route::get('production-adjustment/create', [MobizErpController::class, 'production_paCreate'])->name('production.adjustment.create');
Route::post('production-adjustment', [MobizErpController::class, 'production_paStore'])->name('production.adjustment.store');
Route::post('production-adjustment/work-center', [MobizErpController::class, 'production_paMoveWorkCenter'])->name('production.adjustment.workcenter');
Route::get('production-adjustment/{id}', [MobizErpController::class, 'production_paView'])->name('production.adjustment.view');
Route::put('production-adjustment/{id}/lines', [MobizErpController::class, 'production_paSaveLines'])->name('production.adjustment.lines');
Route::post('production-adjustment/{id}/post', [MobizErpController::class, 'production_paPost'])->name('production.adjustment.post');
Route::post('production-adjustment/{id}/cancel', [MobizErpController::class, 'production_paCancel'])->name('production.adjustment.cancel');
Route::post('production-adjustment/{id}/recalculate', [MobizErpController::class, 'production_paRecalculate'])->name('production.adjustment.recalculate');
Route::get('/get-filter-production', [MobizErpController::class, 'production_get_filter_shift_product']);

Route::get('/emirates-wise-sales', [MobizErpController::class, 'vanSaleReport_emirates_wise_sales']);
Route::get('/check-ref-no', [MobizErpController::class, 'warehouse_purchaseCheckRefNo'])->name('check.refno');

Route::get('bank-master-index', [MobizErpController::class, 'bankMaster_index'])->name('bank-master.index');
Route::get('bank-master-create', [MobizErpController::class, 'bankMaster_create'])->name('bank-master.create');
Route::post('bank-master-store', [MobizErpController::class, 'bankMaster_store'])->name('bank-master.store');
Route::get('bank-master-edit/{id}', [MobizErpController::class, 'bankMaster_edit'])->name('bank-master.edit');
Route::post('bank-master-update/{id}', [MobizErpController::class, 'bankMaster_update'])->name('bank-master.update');
Route::delete('bank-master-delete/{id}', [MobizErpController::class, 'bankMaster_destroy'])->name('bank-master.destroy');

Route::get('get_invoice_number/{id}', [MobizErpController::class, 'dataUpd_getInvoiceNumber']);
Route::get('update_warehouse_stock_transaction/{id}', [MobizErpController::class, 'dataUpd_update_warehouse_stock_transaction']);

 Route::get('update_to_invoieoutstanding', [MobizErpController::class, 'dataUpd_update_to_invoieoutstanding']);


Route::get('InvoiceNumberUpdate', [MobizErpController::class, 'dataUpd_InvoiceNumberUpdate']);
Route::get('create_invoice_outstanding/{id}', [MobizErpController::class, 'dataUpd_create_invoice_outstanding']);

Route::post('/store-shift-date', [MobizErpController::class, 'production_storeShiftDate'])->name('store.shift.date');
// store sales

Route::get('/purchase-order/create', [MobizErpController::class, 'po_create'])->name('purchase-order.create');
Route::post('/purchase-order/store', [MobizErpController::class, 'po_store'])->name('purchase-order/store');
Route::get('/purchase-order/list', [MobizErpController::class, 'po_index'])->name('purchase-order/list');
Route::get('/purchase-order.view/{id}', [MobizErpController::class, 'po_view'])->name('purchase-order.view');
Route::get('/purchase-order/cancel/{id}', [MobizErpController::class, 'po_PurchaseOrder_cancel'])->name('purchase-order/cancel');
Route::post('/purchase-order.update/store', [MobizErpController::class, 'po_update'])->name('purchase-order.update');
Route::get('/purchase-order.edit/{id}', [MobizErpController::class, 'po_edit'])->name('purchase-order.edit');
Route::get('/create/purchase-grn/{id}', [MobizErpController::class, 'po_create_purchase_grn'])->name('create/purchase-grn');
Route::post('/purchase-order-to-grn.update', [MobizErpController::class, 'po_grn_create'])->name('purchase-order-to-grn.update');
// (2026-11-18) direct delivery: supplier delivers at the customer's site (GRN + pick list + delivery note in one step, then the normal invoice)
Route::get('/direct-delivery', [MobizErpController::class, 'dd_index'])->name('direct-delivery.index');
Route::get('/direct-delivery/create', [MobizErpController::class, 'dd_create'])->name('direct-delivery.create');
Route::post('/direct-delivery', [MobizErpController::class, 'dd_store'])->name('direct-delivery.store');
Route::post('/direct-delivery/{id}/undo', [MobizErpController::class, 'dd_undo'])->whereNumber('id')->name('direct-delivery.undo');
Route::match(['get', 'post'], '/direct-delivery/{id}/descriptions', [MobizErpController::class, 'dd_descriptions'])->whereNumber('id')->name('direct-delivery.descriptions');
Route::get('/purchase-order.print/{id}', [MobizErpController::class, 'po_print'])->name('purchase-order.print');
Route::get('purchase-order/by-supplier', [MobizErpController::class, 'po_getOrdersBySupplier']);
Route::get('purchase-order/for-copy/{id}', [MobizErpController::class, 'po_getOrderForCopy']);
Route::get('purchase-order/datatable', [MobizErpController::class, 'po_datatable'])->name('purchase-order.datatable');



Route::get('/purchase-grn/create', [MobizErpController::class, 'warehouse_grnCreate'])->name('purchase-grn.create');
Route::post('/purchase-grn/store', [MobizErpController::class, 'warehouse_grnStore'])->name('purchase-grn/store');
Route::get('/purchase-grn/list', [MobizErpController::class, 'warehouse_grnIndex'])->name('purchase-grn/list');
Route::get('/purchase-grn.view/{id}', [MobizErpController::class, 'warehouse_grnView'])->name('purchase-grn.view');
Route::get('/purchase-grn.print/{id}', [MobizErpController::class, 'warehouse_grnPrint'])->name('purchase-grn.print');
Route::post('/purchase-grn.unconfirm/{id}', [MobizErpController::class, 'warehouse_grnUnconfirm'])->name('purchase-grn.unconfirm');
Route::get('purchase-grn/check-unconfirm/{id}', [MobizErpController::class, 'warehouse_grnCheckUnconfirm'])->name('purchase-grn.check-unconfirm');
Route::post('/purchase-grn/cancel/{id}', [MobizErpController::class, 'warehouse_grnCancel'])->name('purchase-grn/cancel');
Route::post('/purchase-grn.update/store', [MobizErpController::class, 'warehouse_grnUpdate'])->name('purchase-grn.update');
Route::get('/purchase-grn.edit/{id}', [MobizErpController::class, 'warehouse_grnEdit'])->name('purchase-grn.edit');
Route::get('/create/purchase-invoice/{id}', [MobizErpController::class, 'warehouse_grnCreatePurchaseInvoice'])->name('create/purchase-invoice');
Route::post('/purchase-grn-to-purchase', [MobizErpController::class, 'warehouse_grnPurchaseCreate'])->name('purchase-grn-to-purchase');
Route::get('/purchase-grn/pending', [MobizErpController::class, 'warehouse_grnPendingIndex'])->name('purchase-grn/pending');
Route::get('/purchase-grn.view-confirm/{id}', [MobizErpController::class, 'warehouse_grnViewConfirm'])->name('purchase-grn.view-confirm');
Route::post('/purchase-grn.confirm-update', [MobizErpController::class, 'warehouse_grnConfirmUpdate'])->name('purchase-grn.confirm-update');
Route::get('/purchase-grn/confirm/list', [MobizErpController::class, 'warehouse_grnConfirmIndex'])->name('purchase-grn/confirm');

Route::get('/purchase-grn/confirm/list/index', [MobizErpController::class, 'warehouse_grnConfirmListIndex'])->name('purchase-grn/confirm/list/index');

Route::get('/multi-grn-to-purchase', [MobizErpController::class, 'warehouse_grnMultiToPurchase'])->name('multi-grn-to-purchase');


// pos-sales (PosSalesController merged into GoodsOutController, 2026-10-09)
Route::get('/pos-sales/create', [MobizErpController::class, 'sales_posCreate'])->name('pos-sales.create');
Route::post('/pos-sales/store', [MobizErpController::class, 'sales_posStore'])->name('pos-sales/store');
Route::get('/pos-sales/list', [MobizErpController::class, 'sales_posIndex'])->name('pos-sales/list');
Route::get('/pos-sales.view/{id}', [MobizErpController::class, 'sales_posView'])->name('pos-sales.view');

// Correct the route methods and URLs
Route::post('/pos-sales.cancel/{id}', [MobizErpController::class, 'sales_PosSales_cancel'])->name('pos-sales.cancel');
Route::get('/pos-sales/audit-log/{id}', [MobizErpController::class, 'sales_getAuditLog'])->name('pos-sales.audit-log');
// NOTE: paymentStore() did not exist in PosSalesController either - this route was already broken before the merge.
Route::get('/pos/get-product-stock', [MobizErpController::class, 'sales_getProductStock'])->name('pos.get-product-stock');
// NOTE: checkStockStatus() did not exist in PosSalesController either - this route was already broken before the merge.

// "Copy from Previous POS Invoice" — same pattern as warehouse-purchase/by-supplier + for-copy/{id}
Route::get('pos-sales/by-customer', [MobizErpController::class, 'sales_getInvoicesByCustomer'])->name('pos-sales.by-customer');
Route::get('pos-sales/for-copy/{id}', [MobizErpController::class, 'sales_getInvoiceForCopy'])->name('pos-sales.for-copy');
// (2026-11-22) product list as JSON: refreshes the open POS page when a product is added / edited in another tab
Route::get('pos-sales/products', [MobizErpController::class, 'sales_posProducts'])->name('pos-sales.products');
// (2026-12-05) Quotations & proformas: one desk and one builder; the old list / create / edit addresses open them.
// The saves are the same (sales-quotation/store, proforma-invoice/store, proforma-invoice/{id} PUT); a quotation can now be changed.
Route::get('sales-quotes', [\App\Http\Controllers\SalesQuoteController::class, 'index'])->name('sales-quotes');
Route::get('sales-quotes/rows', [\App\Http\Controllers\SalesQuoteController::class, 'rows'])->name('sales-quotes.rows');
Route::get('sales-quotes/{kind}/new', [\App\Http\Controllers\SalesQuoteController::class, 'create'])->where('kind', 'quotation|proforma')->name('sales-quotes.create');
Route::get('sales-quotes/{kind}/{id}/edit', [\App\Http\Controllers\SalesQuoteController::class, 'edit'])->where('kind', 'quotation|proforma')->whereNumber('id')->name('sales-quotes.edit');
Route::post('sales-quotes/{kind}/{id}/cancel', [\App\Http\Controllers\SalesQuoteController::class, 'cancel'])->where('kind', 'quotation|proforma')->whereNumber('id')->name('sales-quotes.cancel');
Route::put('sales-quotation/{id}', [\App\Http\Controllers\SalesQuoteController::class, 'quoteUpdate'])->whereNumber('id')->name('sales-quotation.update');
// proforma-invoice
Route::get('/proforma-invoice/create', [\App\Http\Controllers\SalesQuoteController::class, 'legacyCreate'])->name('proforma-invoice.create');
Route::post('/proforma-invoice/store', [MobizErpController::class, 'proforma_store'])->name('proforma-invoice/store');
Route::get('/proforma-invoice/list', [\App\Http\Controllers\SalesQuoteController::class, 'legacyList'])->name('proforma-invoice/list');
Route::get('/proforma-invoice.view/{id}', [MobizErpController::class, 'proforma_view'])->name('proforma-invoice.view');
Route::post('/proforma-invoice.cancel/{id}', [MobizErpController::class, 'proforma_PosSales_cancel'])->name('proforma-invoice.cancel');
Route::get('proforma-invoice/{id}/edit', [\App\Http\Controllers\SalesQuoteController::class, 'legacyEditProforma'])->name('proforma-invoice.edit');
Route::put('proforma-invoice/{id}', [MobizErpController::class, 'proforma_update'])->name('proforma-invoice.update');

Route::get('proforma-invoice/{id}/print_logo', [MobizErpController::class, 'proforma_print_logo'])->name('proforma-invoice.print-logo');;
Route::get('proforma-invoice/{id}/print_without_logo', [MobizErpController::class, 'proforma_print_withoutlogo'])->name('proforma-invoice.print');;

// sales-quotation
Route::get('/sales-quotation/create', [\App\Http\Controllers\SalesQuoteController::class, 'legacyCreate'])->name('sales-quotation.create');
Route::post('/sales-quotation/store', [MobizErpController::class, 'salesQuote_store'])->name('sales-quotation/store');
Route::get('/sales-quotation/list', [\App\Http\Controllers\SalesQuoteController::class, 'legacyList'])->name('sales-quotation/list');
Route::get('/sales-quotation.view/{id}', [MobizErpController::class, 'salesQuote_view'])->name('sales-quotation.view');
Route::get('/sales-quotation.cancel/{id}', [\App\Http\Controllers\SalesQuoteController::class, 'legacyList'])->name('sales-quotation.cancel');   // (2026-12-05) cancelling is a POST on the desk

Route::get('sales-quotation/{id}/print_logo', [MobizErpController::class, 'salesQuote_print_logo'])->name('sales-quotation.print-logo');;
Route::get('sales-quotation/{id}/print_without_logo', [MobizErpController::class, 'salesQuote_print_withoutlogo'])->name('sales-quotation.print');;


// sales-quotation
Route::get('/store-invoice/create', [MobizErpController::class, 'storeInv_create'])->name('store-invoice.create');
Route::post('/store-invoice/store', [MobizErpController::class, 'storeInv_store'])->name('store-invoice/store');
Route::get('/store-invoice/list', [MobizErpController::class, 'storeInv_index'])->name('store-invoice/list');
Route::get('/store-invoice.view/{id}', [MobizErpController::class, 'storeInv_view'])->name('store-invoice.view');
Route::get('/store-invoice.cancel/{id}', [MobizErpController::class, 'storeInv_PosSales_cancel'])->name('store-invoice.cancel');

Route::get('store-invoice/{id}/print_logo', [MobizErpController::class, 'storeInv_print_logo'])->name('store-invoice.print-logo');;
Route::get('store-invoice/{id}/print_without_logo', [MobizErpController::class, 'storeInv_print_withoutlogo'])->name('store-invoice.print');;

// accounts section

Route::get('accounts-receivable', [MobizErpController::class, 'acReceivable_index']);
Route::post('accounts-receivable-store', [MobizErpController::class, 'acReceivable_store'])->name('accounts.receivable.store');

Route::get('accounts-payable', [MobizErpController::class, 'acPayable_index']);
Route::post('accounts-payable-store', [MobizErpController::class, 'acPayable_store'])->name('accounts.payable.store');

Route::get('/accounts-payment', [MobizErpController::class, 'payments_index']);
Route::get('accounts-payment/create', [MobizErpController::class, 'payments_create']);
Route::post('accounts-payment/store', [MobizErpController::class, 'payments_store'])->name('accounts-payment.store');
Route::get('payment-print/{id}', [MobizErpController::class, 'payments_payment_print'])->name('payment-print');
Route::get('payment-view/{id}', [MobizErpController::class, 'payments_payment_view'])->name('payment-view');
Route::post('payment-cancel/{id}', [MobizErpController::class, 'payments_payment_cancel'])->name('payment-cancel');
Route::get('/accounts-payment-cancel', [MobizErpController::class, 'payments_index_cancel']);
Route::get('/check-payment-cancellable/{id}', [MobizErpController::class, 'payments_checkPaymentCancellable'])->name('check-payment-cancellable');
Route::get('/get-party-options', [MobizErpController::class, 'payments_getPartyOptions'])->name('get.party.options');

Route::get('/accounts-bank-transfer', [MobizErpController::class, 'bankTransfer_index']);
Route::get('accounts-bank-transfer/create', [MobizErpController::class, 'bankTransfer_create']);
Route::post('accounts-bank-transfer/store', [MobizErpController::class, 'bankTransfer_store'])->name('accounts-bank-transfer.store');


// accounts receipt
Route::get('/accounts-receipt', [MobizErpController::class, 'empReceipt_index'])->name('accounts-receipt.index'); // (2026-11-16) name used by a redirect
Route::get('accounts-receipt/create', [MobizErpController::class, 'empReceipt_create']);
Route::post('accounts-receipt/store', [MobizErpController::class, 'empReceipt_store'])->name('accounts-receipt.store');


Route::get('accounts-receipt/{id}/details', [MobizErpController::class, 'empReceipt_showDetails'])->name('accounts-receipt.details');


Route::get('cheque-print/{id}', [MobizErpController::class, 'payments_cheque_print'])->name('cheque-print');

Route::get('/get-details/{id}', [MobizErpController::class, 'payments_getDetails']);
Route::get('/get-gl-options', [MobizErpController::class, 'payments_getGlOptions']);
Route::get('/get-supplier-invoices/{supplierId}', [MobizErpController::class, 'payments_getSupplierInvoices']);
Route::get('/get-customer-invoices/{customerId}', [MobizErpController::class, 'payments_getCustomerInvoices']);
Route::get('/get-employee-invoices/{customerId}', [MobizErpController::class, 'empReceipt_getEmployeeInvoices']);
Route::get('/get-supplier-advance-invoices/{supplierId}', [MobizErpController::class, 'payments_getSupplieradvanceoutstandingInvoices']);
Route::get('/get-customer-advance-invoices/{customerId}', [MobizErpController::class, 'payments_getCustomeradvanceoutstandingInvoices']);


// General ledger (rebuilt 2026-10-26, same URL). LedgerController only ever had index().
Route::get('ledger', [MobizErpController::class, 'ledger_index'])->name('ledger.index');
Route::get('ledger/data', [MobizErpController::class, 'ledger_data'])->name('ledger.data');
Route::get('ledger/voucher', [MobizErpController::class, 'ledger_voucher'])->name('ledger.voucher');
Route::get('ledger/split', [MobizErpController::class, 'ledger_split'])->name('ledger.split');   // (2026-11-25) weekly / monthly / ... comparison
Route::get('ledger/export-excel', [MobizErpController::class, 'ledger_exportExcel'])->name('ledger.export.excel');
Route::get('ledger/export-pdf', [MobizErpController::class, 'ledger_exportPdf'])->name('ledger.export.pdf');
Route::get('account-type-report', [MobizErpController::class, 'acTypeRpt_index']);
// Trial balance from the chart of accounts (rebuilt 2026-10-26, same URL)
Route::get('trial-balance', [MobizErpController::class, 'trialBalance_index'])->name('trial_balance.index');
Route::get('trial-balance/data', [MobizErpController::class, 'trialBalance_data'])->name('trial_balance.data');
Route::get('trial-balance/export-excel', [MobizErpController::class, 'trialBalance_exportExcel'])->name('trial_balance.export.excel');
Route::get('trial-balance/export-pdf', [MobizErpController::class, 'trialBalance_exportPdf'])->name('trial_balance.export.pdf');
Route::get('balance-sheet', [MobizErpController::class, 'bsReport_index'])->name('balance.sheet');
Route::get('balance-sheet/pdf', [MobizErpController::class, 'bsReport_exportPdf'])->name('balance.sheet.pdf');

// Balance sheet straight from the chart of accounts (2026-10-24)
Route::get('balance-sheet-coa', [MobizErpController::class, 'balanceSheet_index'])->name('balance-sheet-coa.index');
Route::get('balance-sheet-coa/data', [MobizErpController::class, 'balanceSheet_data'])->name('balance-sheet-coa.data');
Route::get('balance-sheet-coa/ledger/{id}', [MobizErpController::class, 'balanceSheet_ledger'])->name('balance-sheet-coa.ledger');
Route::get('balance-sheet-coa/export-excel', [MobizErpController::class, 'balanceSheet_exportExcel'])->name('balance-sheet-coa.export.excel');
Route::get('balance-sheet-coa/export-pdf', [MobizErpController::class, 'balanceSheet_exportPdf'])->name('balance-sheet-coa.export.pdf');
Route::get('profit-and-loss', [MobizErpController::class, 'acPnl_index'])->name('profit-and-loss.index');
Route::get('cash-flow-statement', [MobizErpController::class, 'cashFlow_index'])->name('cash-flow-statement');
Route::get('cash-flow-statement/details', [MobizErpController::class, 'cashFlow_details'])->name('cash-flow-statement.details');   // (2026-11-18) drill-down
Route::get('cash-flow-statement/split', [MobizErpController::class, 'cashFlow_split'])->name('cash-flow-statement.split');   // (2026-11-25) weekly / monthly / ... comparison
// (2026-12-02) fund flow statement (working capital basis), next to the cash flow
Route::get('fund-flow-statement', [\App\Http\Controllers\FundFlowController::class, 'index'])->name('fund-flow-statement');
Route::get('fund-flow-statement/details', [\App\Http\Controllers\FundFlowController::class, 'details'])->name('fund-flow-statement.details');
Route::get('fund-flow-statement/split', [\App\Http\Controllers\FundFlowController::class, 'split'])->name('fund-flow-statement.split');   // (2026-12-02) weekly / monthly / ... comparison
Route::get('day-book-statement', [MobizErpController::class, 'dayBook_index'])->name('day-book-statement');
// 

Route::get('pdc-realisation', [MobizErpController::class, 'bankRecoOld_index'])->name('bank.index');
Route::put('bank-reconciliation/update/{id}', [MobizErpController::class, 'bankRecoOld_update'])->name('bank-reconciliation.update');
Route::get('pdc-list-report', [MobizErpController::class, 'bankRecoOld_pdc_list_report'])->name('pdc-list-report');
Route::get('/bank-reconciliation/{id}/audit-logs', [MobizErpController::class, 'bankRecoOld_getAuditLogs'])->name('bank-reconciliation.audit-logs');
Route::get('/bank-reconciliation/{id}/allocations', [MobizErpController::class, 'bankRecoOld_getAllocations'])->name('bank-reconciliation.allocations');
Route::post('/bank-reconciliation/{id}/reversal', [MobizErpController::class, 'bankRecoOld_reversal'])->name('bank-reconciliation.reversal');


Route::prefix('pdc')->name('pdc.')->group(function () {
    Route::get('/',                    [MobizErpController::class, 'pdc_dashboard'])->name('dashboard');
    Route::get('/list',                [MobizErpController::class, 'pdc_index'])->name('index');
    Route::get('/{id}/allocations',    [MobizErpController::class, 'pdc_getAllocations'])->name('allocations');
    Route::get('/{id}/history',        [MobizErpController::class, 'pdc_getHistory'])->name('history');
    Route::get('/{id}/audit-logs',     [MobizErpController::class, 'pdc_getAuditLogs'])->name('audit-logs');

    Route::put('/{id}/clear',          [MobizErpController::class, 'pdc_clear'])->name('clear');
    Route::post('/{id}/cheque-date',   [MobizErpController::class, 'pdc_changeChequeDate'])->name('cheque-date');   // (2026-11-17)
    Route::get('/{id}/check-bounce',   [MobizErpController::class, 'pdc_checkBounce'])->name('check-bounce');
    Route::post('/{id}/bounce',        [MobizErpController::class, 'pdc_markBounced'])->name('bounce');
    Route::post('/{id}/return',        [MobizErpController::class, 'pdc_returnToCustomer'])->name('return');
    Route::post('/{id}/reversal',      [MobizErpController::class, 'pdc_reversal'])->name('reversal');
    Route::get('/{id}/check-reversal', [MobizErpController::class, 'pdc_checkReversal'])->name('check-reversal');
});
// (2026-11-18) these routes were outside the login check: a request without a session hit the controllers
// (pages crashed on Auth::user()). All of them need a login; the public ones (webhooks, signed media links,
// client approval, share links, sign-in) stay outside, below and at the top of this file.
Route::middleware('auth')->group(function () {

// Statement of Account — customers and suppliers share MobizErpController::soa_*; the "party" default picks the side.
Route::get('/soa-report', [MobizErpController::class, 'soa_index'])->defaults('party', 'customer')->name('soa-report.index');
Route::post('/soa-report/show', [MobizErpController::class, 'soa_showReport'])->defaults('party', 'customer')->name('soa-report.show');
Route::post('/soa-report/print', [MobizErpController::class, 'soa_showReport'])->defaults('party', 'customer')->name('soa-report.print');
Route::get('/soa-report/export-excel', [MobizErpController::class, 'soa_exportExcel'])->defaults('party', 'customer')->name('soa.export.excel');
Route::get('/soa/export-group', [MobizErpController::class, 'soa_exportExcelGroup'])->defaults('party', 'customer')->name('soa.export.group');

Route::get('/soa-report-supplier', [MobizErpController::class, 'soa_index'])->defaults('party', 'supplier')->name('soa-report-supplier.index');
Route::post('/soa-report-supplier/show', [MobizErpController::class, 'soa_showReport'])->defaults('party', 'supplier')->name('soa-report-supplier.show');
Route::post('/soa-report-supplier/print', [MobizErpController::class, 'soa_showReport'])->defaults('party', 'supplier')->name('soa-report-supplier.print');
Route::get('/soa-report-supplier/export-excel', [MobizErpController::class, 'soa_exportExcel'])->defaults('party', 'supplier');
Route::get('/soa-supplier-report/export-excel', [MobizErpController::class, 'soa_exportExcel'])->defaults('party', 'supplier')->name('soa-supplier.export.excel');
Route::get('/soa-supplier/export-group', [MobizErpController::class, 'soa_exportExcelGroup'])->defaults('party', 'supplier')->name('soa-supplier.export.group');
Route::get('/soa-report-supplier/journal-reference', [MobizErpController::class, 'soa_getJournalReference']);

// 


// (2026-11-14) employee statement merged into MobizErpController (was SoaReportEmpController)
Route::get('/soa-report-emp', [MobizErpController::class, 'soa_index'])->defaults('party', 'employee')->name('soa-report-emp.index');
Route::post('/soa-report-emp/show', [MobizErpController::class, 'soa_showReport'])->defaults('party', 'employee')->name('soa-report-emp.show');
Route::post('/soa-report-emp/print', [MobizErpController::class, 'soa_showReport'])->defaults('party', 'employee')->name('soa-report-emp.print');
Route::get('/soa-report-emp/export-excel', [MobizErpController::class, 'soa_exportExcel'])->defaults('party', 'employee')->name('soa-emp.export.excel');
// (2026-11-18) statement Email / WhatsApp (snapshot behind a short link)
Route::middleware('auth')->post('/soa-share/{party}/info', [MobizErpController::class, 'soa_shareInfo'])->where('party', 'customer|supplier|employee')->name('soa-share.info');
Route::middleware('auth')->post('/soa-share/{party}/mail', [MobizErpController::class, 'soa_shareMail'])->where('party', 'customer|supplier|employee')->name('soa-share.mail');




Route::get('charges-create', [MobizErpController::class, 'chargesFee_create'])->name('charges.create');
Route::get('charges-index', [MobizErpController::class, 'chargesFee_index'])->name('charges.index');
Route::post('charges-store', [MobizErpController::class, 'chargesFee_store'])->name('charges.store');
Route::get('charges-edit/{id}', [MobizErpController::class, 'chargesFee_edit'])->name('charges.edit');
Route::put('charges-update/{id}', [MobizErpController::class, 'chargesFee_update'])->name('charges.update');
Route::delete('charges/delete/{id}', [MobizErpController::class, 'chargesFee_delete']);

Route::get('journal-entry-create', [MobizErpController::class, 'je_create'])->name('journal.create');
Route::post('/journal-entry-store', [MobizErpController::class, 'je_store'])->name('journal.store');
Route::get('journal-entry-index', [MobizErpController::class, 'je_index'])->name('journal.index');
Route::get('journal-entry-view/{id}', [MobizErpController::class, 'je_view'])->name('journal.view');



// (2026-12-05) Sales returns: one page (drafts, confirmed, reversed, cancelled); create / edit / confirm / reversal unchanged
Route::get('sales-returns', [\App\Http\Controllers\SalesReturnsController::class, 'index'])->name('sales-returns');
Route::get('sales-returns/rows', [\App\Http\Controllers\SalesReturnsController::class, 'rows'])->name('sales-returns.rows');
Route::post('sales-returns/{id}/cancel', [\App\Http\Controllers\SalesReturnsController::class, 'cancelDraft'])->whereNumber('id')->name('sales-returns.cancel');
Route::get('so-return', [\App\Http\Controllers\SalesReturnsController::class, 'legacyList']);
Route::get('so-return/create', [MobizErpController::class, 'sales_soReturnCreate']);
Route::post('so-return/store', [MobizErpController::class, 'sales_soReturnStore']);
// Route::get('so-return/edit/{id}', [MobizErpController::class, 'sales_soReturnEdit']);
// Route::post('so-return/update', [MobizErpController::class, 'sales_soReturnUpdate']);
Route::get('so-return/{id}/view', [MobizErpController::class, 'sales_soReturnView'])->name('so-return.view');
Route::get('so-return/{id}/print', [MobizErpController::class, 'sales_soReturnPrint'])->name('soreturn.print');;
Route::get('so-return/{id}/cancel', [\App\Http\Controllers\SalesReturnsController::class, 'legacyList'])->name('soreturn.cancel');   // (2026-12-05) cancelling a draft is a POST on Sales returns
Route::get('/check-product-cost', [MobizErpController::class, 'sales_checkProductCost'])->name('check-product-cost');
Route::get('so-return/edit/{id}', [MobizErpController::class, 'sales_soReturnEdit'])->name('so-return.edit');
Route::put('so-return/update/{id}', [MobizErpController::class, 'sales_soReturnUpdate'])->name('so-return.update');
Route::post('so-return/confirm/{id}', [MobizErpController::class, 'sales_soReturnConfirm'])->name('so-return.confirm');

//Added on 13 April 2026
Route::get('so-return/cancel-index', [\App\Http\Controllers\SalesReturnsController::class, 'legacyCancelList'])->name('so-return.cancel-index');
Route::post('so-return/reversal/{id}', [MobizErpController::class, 'sales_soReturnReversal'])->name('so-return.reversal');
Route::get('so-return/audit-log/{id}', [MobizErpController::class, 'sales_soReturnAuditLog']);
// Add this route with your other routes
Route::get('/check-sales-return-cancellable/{id}', [MobizErpController::class, 'sales_checkSalesReturnCancellable']);
//Added on 13 April 2026

// Route::get('so-return-old', [MobizErpController::class, 'sales_old']); // NOTE 2026-10-23: no such method in GoodsOutController before the merge either -- route was already broken

// document management system
Route::get('dms-type-create', [MobizErpController::class, 'dms_create'])->name('type.create');
Route::post('dms-type-store', [MobizErpController::class, 'dms_store'])->name('type.store');
Route::get('dms-type-index', [MobizErpController::class, 'dms_index'])->name('type.index');
Route::get('/type/{id}/edit', [MobizErpController::class, 'dms_edit'])->name('type.edit');
Route::put('/type/{id}', [MobizErpController::class, 'dms_update'])->name('type.update');
Route::delete('/type/{id}', [MobizErpController::class, 'dms_destroy'])->name('type.destroy');

Route::get('documents-create', [MobizErpController::class, 'dms_documentcreate'])->name('documents.create');
Route::post('documents-store', [MobizErpController::class, 'dms_documentstore'])->name('documents.store');
Route::get('documents-index', [MobizErpController::class, 'dms_documentindex'])->name('documents.index');
Route::middleware('auth')->post('/documents/renew/{id}', [\App\Http\Controllers\DmsCareController::class, 'renew'])->name('documents.renew');   // (2026-12-05) renewal = new version, was dms_renew
Route::middleware('auth')->post('/documents/{id}/care', [\App\Http\Controllers\DmsCareController::class, 'care'])->name('documents.care');
Route::middleware('auth')->post('/documents/{id}/files', [\App\Http\Controllers\DmsCareController::class, 'attach'])->name('documents.files.add');
Route::get('/documents/edit/{id}', [MobizErpController::class, 'dms_documentedit'])->name('documents.edit');
Route::post('/documents/update/{id}', [MobizErpController::class, 'dms_documentupdate'])->name('documents.update');
Route::get('/documents/attach/{id}', [MobizErpController::class, 'dms_attachForm'])->name('documents.attachForm');
Route::post('/documents/attach/{id}', [MobizErpController::class, 'dms_attachFiles'])->name('documents.attachFiles');

Route::middleware('auth')->get('documents/{id}/view', [\App\Http\Controllers\DmsCareController::class, 'show'])->name('documents.view');   // (2026-12-05) was dms_viewDocument
Route::middleware('auth')->delete('documents/files/{detailId}', [\App\Http\Controllers\DmsCareController::class, 'removeFile'])->name('documents.file.remove');   // (2026-12-05) own company only, was dms_removeFile
Route::delete('documents/{id}', [MobizErpController::class, 'dms_delete'])->name('documents.destroy');
// payroll
Route::get('payroll-create', [MobizErpController::class, 'payrollMaster_create'])->name('payroll.create');
Route::post('payroll-store', [MobizErpController::class, 'payrollMaster_store'])->name('payroll.store');
Route::get('/payroll/detail/export-excel', [MobizErpController::class, 'payrollMaster_exportExcel'])->name('payroll.export');

Route::get('leave-type-create', [MobizErpController::class, 'leaveType_create'])->name('leave-type.create');
Route::post('leave-type-store', [MobizErpController::class, 'leaveType_store'])->name('leave-type.store');
Route::get('leave-type-index', [MobizErpController::class, 'leaveType_index'])->name('leave-types.index');
Route::delete('leave-type/delete/{id}', [MobizErpController::class, 'leaveType_delete']);

Route::get('allowance-create', [MobizErpController::class, 'allowance_create'])->name('allowance.create');
Route::post('allowance-store', [MobizErpController::class, 'allowance_store'])->name('allowance.store');
Route::get('allowance-index', [MobizErpController::class, 'allowance_index'])->name('allowances.index');
Route::delete('allowance/delete/{id}', [MobizErpController::class, 'allowance_delete']);
Route::get('/payroll/allowance/{salaryId}', [MobizErpController::class, 'payrollMaster_viewAllowance'])->name('payroll.allowance.view');
Route::get('/payroll/document-attachment/{docId}', [MobizErpController::class, 'payrollMaster_viewDocumentAttachment'])->name('payroll.document.attachment.view');
Route::get('payroll-index', [MobizErpController::class, 'payrollMaster_index'])->name('payroll.index');
Route::get('payroll-status-index', [MobizErpController::class, 'payrollMaster_index_active_inactive'])->name('payroll.status-index');
Route::get('payroll/view/{id}', [MobizErpController::class, 'payrollMaster_view'])->name('payroll.view');
Route::post('/payroll/{id}/toggle-status', [MobizErpController::class, 'payrollMaster_toggleStatus'])
     ->name('payroll.toggleStatus');
     
Route::get('/payroll/{id}/edit', [MobizErpController::class, 'payrollMaster_edit'])->name('payroll.edit');
Route::post('/payroll/{id}/update', [MobizErpController::class, 'payrollMaster_update'])->name('payroll.update');
Route::delete('/payroll/{id}', [MobizErpController::class, 'payrollMaster_destroy'])->name('payroll.destroy');
Route::get('allowance-edit/{id}', [MobizErpController::class, 'allowance_edit'])->name('allowances.edit');
Route::put('allowance-update/{id}', [MobizErpController::class, 'allowance_update'])->name('allowances.update');
Route::get('leave-type-edit/{id}', [MobizErpController::class, 'leaveType_edit'])->name('leave-types.edit');
Route::put('leave-type-update/{id}', [MobizErpController::class, 'leaveType_update'])->name('leave-types.update');

Route::get('payroll-calculation-create', [MobizErpController::class, 'payroll_create'])->name('payroll-calculation.create');
Route::post('payroll-calculation-store', [MobizErpController::class, 'payroll_store'])->name('payroll-calculation.store');
Route::get('/payroll-calculation-index', [MobizErpController::class, 'payroll_index'])->name('payroll-calculation.index');
Route::get('/payroll-dashboard', [MobizErpController::class, 'payroll_dashboard'])->name('payroll-dashboard');
Route::get('/payroll-dashboard-detail', [MobizErpController::class, 'payroll_dashboardDetail'])->name('payroll-dashboard.detail');
Route::get('/payroll-calculation/{id}', [MobizErpController::class, 'payroll_view'])->name('payroll-calculation.view');



 // NEW JSON-ready route 
Route::post( 'payroll-calculation-store-json', [MobizErpController::class, 'payroll_storeJson'] )
->name('payroll-calculation.store-json');


Route::get('/payroll-calculation/wps/{id}', [MobizErpController::class, 'payroll_wps'])
    ->name('payroll-calculation.wps');


Route::get('/payroll-calculation/{id}/edit', [MobizErpController::class, 'payroll_edit'])->name('payroll-calculation.edit');
Route::put('/payroll-calculation/{id}', [MobizErpController::class, 'payroll_update'])->name('payroll-calculation.update');
Route::delete('/payroll-calculation/{id}', [MobizErpController::class, 'payroll_destroy'])->name('payroll-calculation.destroy');
Route::get('payroll/payslip/detail/{id}/{employee_name}', [MobizErpController::class, 'payrollMaster_payslipDetail'])->name('payroll.payslip.detail');
Route::get('/payroll-calculation.confirm/{id}', [MobizErpController::class, 'payroll_confirm'])->name('payroll-calculation.confirm');
Route::get('payroll-calculation.remit/{id}', [MobizErpController::class, 'payroll_remit'])->name('payroll-calculation.remit');
Route::post('payroll-calculation.remit-post', [MobizErpController::class, 'payroll_remit_store'])->name('payroll-calculation.remit-post');
Route::get('payroll/payslip/print/{id}/{employee_name}', [MobizErpController::class, 'payrollMaster_payslipPrint'])->name('payroll.payslip.print');
Route::get('/payroll-history/{id}', [MobizErpController::class, 'payrollMaster_history'])->name('payroll.history');
Route::get('payroll/{id}/audit', [MobizErpController::class, 'payrollMaster_audit'])->name('payroll.audit');

Route::get('/leased-emp', [MobizErpController::class, 'payroll_leasedIndex'])->name('leased-emp');
Route::get('/leased-calculation.create', [MobizErpController::class, 'payroll_leasedCreate'])->name('leased-calculation.create');
// Route::get('/leased-calculation.confirm/{id}', [MobizErpController::class, 'payroll_leasedConfirm'])->name('leased-calculation.confirm');
Route::delete('/leased-calculation/{id}', [MobizErpController::class, 'payroll_leasedDestroy'])->name('leased-calculation.destroy');
Route::post('leased-calculation/confirm/{id}', [MobizErpController::class, 'payroll_leasedConfirm'])->name('leased-calculation.confirm');

 Route::get('/leased-calculation/{id}', [MobizErpController::class, 'payroll_leasedView'])->name('leased-calculation.view');

// sales commission
Route::get('sales-commission-create', [MobizErpController::class, 'salesCommission_create'])->name('sales-commission.create');
Route::post('sales-commission-store', [MobizErpController::class, 'salesCommission_store'])->name('sales-commission-store');
Route::get('/sales-commission', [MobizErpController::class, 'salesCommission_index'])->name('sales-commission.index');
Route::get('/sales-commission/view/{id}', [MobizErpController::class, 'salesCommission_show'])->name('sales-commission.show');
Route::get('sales-commission/detail', [MobizErpController::class, 'salesCommission_detail'])->name('sales-commission.detail');

// assetc
Route::get('assets-create', [MobizErpController::class, 'asset_create'])->name('assets.create');
Route::post('assets-store', [MobizErpController::class, 'asset_store'])->name('assets.store');
Route::get('assets-index', [MobizErpController::class, 'asset_index'])->name('assets.index');
Route::get('asset-master-edit/{id}', [MobizErpController::class, 'asset_edit'])->name('asset-master.edit');
Route::post('assets.update', [MobizErpController::class, 'asset_update'])->name('assets.update');
Route::get('assets/{id}/confirm', [MobizErpController::class, 'asset_confirm'])->name('assets.confirm');
Route::post('assets/{id}/confirm', [MobizErpController::class, 'asset_confirmUpdate'])->name('assets.confirm.update');
Route::get('assets-sales', [MobizErpController::class, 'asset_sales_index'])->name('assets.sales');
Route::get('asset-master/sale/{id}', [MobizErpController::class, 'asset_sale'])->name('asset-master.sale');
Route::post('asset-master/sale-store/{id}', [MobizErpController::class, 'asset_processSale'])->name('assets.sale.process');
Route::get('assets/view/{id}', [MobizErpController::class, 'asset_view'])->name('assets.view');




// assetc
Route::get('depreciation-create', [MobizErpController::class, 'depreciation_create'])->name('depreciation.create');
Route::post('depreciation-calculation.store', [MobizErpController::class, 'depreciation_store'])->name('depreciation-calculation.store');
Route::get('depreciation-index', [MobizErpController::class, 'depreciation_index'])->name('depreciation-index');
Route::get('/depreciation-calculation/{id}', [MobizErpController::class, 'depreciation_view'])->name('depreciation-calculation.view');
Route::get('/depreciation-calculation.confirm/{id}', [MobizErpController::class, 'depreciation_confirm'])->name('depreciation-calculation.confirm');
Route::delete('/depreciation-calculation/{id}', [MobizErpController::class, 'depreciation_destroy'])->name('depreciation-calculation.destroy');

Route::get('/user/{id}/menu', [\App\Http\Controllers\UserAccessController::class, 'legacyMenu'])->name('store.menu');   // (2026-12-06) now the Web menus tab of User access
Route::post('/user/{id}/menu/store', [MobizErpController::class, 'menu_store'])->name('menu.store');
Route::get('journal-operation-report', [MobizErpController::class, 'journalRpt_index'])->name('journal.operation.report');
Route::get('/journal-report/print', [MobizErpController::class, 'journalRpt_print'])->name('journal-report.print');
Route::get('/journal-report/data', [MobizErpController::class, 'journalRpt_getData'])
    ->name('journal-report.data');  
// Service Type
Route::get('/expense-type',[MobizErpController::class, 'serviceType_index']) ->name('expense-type.index');
Route::get('/expense-type.create',[MobizErpController::class, 'serviceType_create']) ->name('expense-type.create');
Route::post('/expense-type',[MobizErpController::class, 'serviceType_store']) ->name('expense-type.store');
Route::get('/expense-type/{id}/edit',[MobizErpController::class, 'serviceType_edit']) ->name('expense-type.edit');
Route::put('/expense-type/{id}',[MobizErpController::class, 'serviceType_update']) ->name('expense-type.update');
Route::delete('/expense-type/{id}',[MobizErpController::class, 'serviceType_destroy'])->name('expense-type.destroy');


// Revenue Type
Route::get('/service-type',[MobizErpController::class, 'revenueType_index']) ->name('service-type.index');
Route::get('/service-type.create',[MobizErpController::class, 'revenueType_create']) ->name('service-type.create');
Route::post('/service-type',[MobizErpController::class, 'revenueType_store']) ->name('service-type.store');
Route::get('/service-type/{id}/edit',[MobizErpController::class, 'revenueType_edit']) ->name('service-type.edit');
Route::put('/service-type/{id}',[MobizErpController::class, 'revenueType_update']) ->name('service-type.update');
Route::delete('/service-type/{id}',[MobizErpController::class, 'revenueType_destroy'])->name('service-type.destroy');


// asset Type
Route::get('/asset-type',[MobizErpController::class, 'assetType_index']) ->name('asset-type.index');
Route::get('/asset-type.create',[MobizErpController::class, 'assetType_create']) ->name('asset-type.create');
Route::post('/asset-type',[MobizErpController::class, 'assetType_store']) ->name('asset-type.store');
Route::get('/asset-type/{id}/edit',[MobizErpController::class, 'assetType_edit']) ->name('asset-type.edit');
Route::put('/asset-type/{id}',[MobizErpController::class, 'assetType_update']) ->name('asset-type.update');
Route::delete('/asset-type/{id}',[MobizErpController::class, 'assetType_destroy'])->name('asset-type.destroy');
Route::post('/asset-type/{id}/document',[\App\Http\Controllers\AssetTypeDocController::class, 'link'])->whereNumber('id')->name('asset-type.document');   // (2026-12-13) link / add its document (DMS)
Route::delete('/asset-type/{id}/document/{docId}',[\App\Http\Controllers\AssetTypeDocController::class, 'unlink'])->whereNumber('id')->whereNumber('docId')->name('asset-type.document.unlink');

// Re account Posting
  Route::get('accounts/re-post/{id}', [MobizErpController::class, 'sales_re_post']);

  Route::get('/employee-mapping', [MobizErpController::class, 'empMapping_index'])->name('employee-mapping.index');
  Route::get('employee-mapping-create', [MobizErpController::class, 'empMapping_create'])->name('employee-mapping.create');
Route::post('employee-mapping', [MobizErpController::class, 'empMapping_store'])->name('employee-mapping.store');
Route::delete('/employee-mapping/{id}', [MobizErpController::class, 'empMapping_destroy'])->name('employee-mapping.destroy');
Route::post('/employee-mapping/update', [MobizErpController::class, 'empMapping_employeeMappingUpdate'])->name('employee-mapping.update');
Route::get('/get-machine-employees/{device_serial}', [MobizErpController::class, 'empMapping_getMachineEmployees']);


// payroll
// Route::get('/attendance/sync', [MobizErpController::class, 'payroll_calculate'])->name('attendance.sync');
Route::get('/attendance-summary', [MobizErpController::class, 'payroll_summary'])->name('attendance-summary');
Route::get('/attendance-summary/calculate', [MobizErpController::class, 'payroll_calculate'])->name('attendance-summary-calculate');
Route::get('/attendance/employees', [MobizErpController::class, 'payroll_employeeList']);
Route::get('/attendance-detail/{id}', [MobizErpController::class, 'payroll_detail'])->name('attendance.detail');
Route::post('/attendance/confirm', [MobizErpController::class, 'payroll_attendanceConfirm'])->name('attendance.confirm');
Route::get('/attendance/details/all', [MobizErpController::class, 'payroll_allDetails'])->name('attendance.detail.all');

Route::get('/attendance/report', [MobizErpController::class, 'payroll_report']);
Route::get('attendance/report/export', [MobizErpController::class, 'payroll_export'])->name('attendance.export');

Route::get('/attlog/report/employee/{id}', [MobizErpController::class, 'payroll_employee_detail'])->name('punch-detail.user');

// (2026-11-16) was Route::resource('holidays-master', HolidayMasterController::class) - explicit routes, only actions that exist
Route::get('holidays-master', [MobizErpController::class, 'holiday_index'])->name('holidays-master.index');
Route::get('holidays-master/create', [MobizErpController::class, 'holiday_create'])->name('holidays-master.create');
Route::post('holidays-master', [MobizErpController::class, 'holiday_store'])->name('holidays-master.store');
Route::get('holidays-master/{holidays_master}/edit', [MobizErpController::class, 'holiday_edit'])->name('holidays-master.edit');
Route::match(['put', 'patch'], 'holidays-master/{holidays_master}', [MobizErpController::class, 'holiday_update'])->name('holidays-master.update');
Route::delete('holidays-master/{holidays_master}', [MobizErpController::class, 'holiday_destroy'])->name('holidays-master.destroy');

// day close 
Route::get('/pos/counter/close', [MobizErpController::class, 'posClose_index'])->name('pos/counter/close');
Route::get('/pos/counter/new', [MobizErpController::class, 'posClose_create'])->name('pos/counter/new');
Route::post('/pos-counter-close.store', [MobizErpController::class, 'posClose_store'])->name('pos-counter-close.store');


Route::get('/import-attendance', [MobizErpController::class, 'payroll_importAttendanceForm'])->name('attendance.import.form');
Route::post('/import-attendance', [MobizErpController::class, 'payroll_importAttendance'])->name('attendance.import');

Route::get('/price-check-popup', [MobizErpController::class, 'vanSaleReport_price_check_popup'])->name('price_check_popup');
// hrms
// PROJECT MANAGEMENT (pm_*, 2026-11-10) — replaces the unused Projects / Resources / Skills / Camps / Bus screens
Route::prefix('pm')->group(function () {
    Route::get('/', [MobizErpController::class, 'pm_dashboard'])->name('pm.dashboard');
    Route::get('/projects', [MobizErpController::class, 'pm_projects'])->name('pm.projects');
    Route::get('/projects/create', [MobizErpController::class, 'pm_projectCreate'])->name('pm.projects.create');
    Route::post('/projects', [MobizErpController::class, 'pm_projectStore'])->name('pm.projects.store');
    Route::get('/projects/{id}', [MobizErpController::class, 'pm_projectShow'])->whereNumber('id')->name('pm.projects.show');
    Route::get('/projects/{id}/edit', [MobizErpController::class, 'pm_projectEdit'])->whereNumber('id')->name('pm.projects.edit');
    Route::put('/projects/{id}', [MobizErpController::class, 'pm_projectUpdate'])->whereNumber('id')->name('pm.projects.update');
    Route::post('/projects/{id}/month', [MobizErpController::class, 'pm_cycleGenerate'])->whereNumber('id')->name('pm.cycle.generate');
    Route::post('/projects/{id}/deliverables', [MobizErpController::class, 'pm_deliverableStore'])->whereNumber('id')->name('pm.deliverables.store');
    Route::post('/projects/{id}/costs', [MobizErpController::class, 'pm_costSave'])->whereNumber('id')->name('pm.costs.save');
    Route::post('/costs/{id}/action', [MobizErpController::class, 'pm_costAction'])->whereNumber('id')->name('pm.costs.action');
    Route::post('/cycles/{id}/send', [MobizErpController::class, 'pm_cycleSend'])->whereNumber('id')->name('pm.cycle.send');
    Route::get('/deliverables/{id}', [MobizErpController::class, 'pm_deliverableData'])->whereNumber('id')->name('pm.deliverables.data');
    Route::post('/deliverables/{id}', [MobizErpController::class, 'pm_deliverableUpdate'])->whereNumber('id')->name('pm.deliverables.update');
    Route::post('/deliverables/{id}/action', [MobizErpController::class, 'pm_deliverableAction'])->whereNumber('id')->name('pm.deliverables.action');
    Route::post('/deliverables/{id}/comment', [MobizErpController::class, 'pm_comment'])->whereNumber('id')->name('pm.deliverables.comment');
    Route::post('/deliverables/{id}/time', [MobizErpController::class, 'pm_timeLog'])->whereNumber('id')->name('pm.deliverables.time');
    Route::get('/my-work', [MobizErpController::class, 'pm_myWork'])->name('pm.my-work');
    Route::get('/shoots', [MobizErpController::class, 'pm_shoots'])->name('pm.shoots');
    Route::post('/shoots', [MobizErpController::class, 'pm_shootSave'])->name('pm.shoots.save');
    Route::post('/shoots/{id}/delete', [MobizErpController::class, 'pm_shootDelete'])->whereNumber('id')->name('pm.shoots.delete');
    Route::get('/settings', [MobizErpController::class, 'pm_settings'])->name('pm.settings');
    Route::post('/settings/types', [MobizErpController::class, 'pm_settingsTypes'])->name('pm.settings.types');
    Route::post('/settings/workflow', [MobizErpController::class, 'pm_settingsWorkflow'])->name('pm.settings.workflow');
    Route::post('/settings/general', [MobizErpController::class, 'pm_settingsGeneral'])->name('pm.settings.general');
    // client invoicing (job invoice drafts)
    Route::get('/billing', [MobizErpController::class, 'pm_billing'])->name('pm.billing');
    Route::post('/billing/prepare', [MobizErpController::class, 'pm_billPrepare'])->name('pm.billing.prepare');
    Route::post('/billing/create', [MobizErpController::class, 'pm_billCreate'])->name('pm.billing.create');
    // social publishing
    Route::get('/social', [MobizErpController::class, 'pm_social'])->name('pm.social');
    Route::post('/social/posts', [MobizErpController::class, 'pm_socialStore'])->name('pm.social.store');
    Route::get('/social/posts/{id}', [MobizErpController::class, 'pm_socialData'])->whereNumber('id')->name('pm.social.data');
    Route::post('/social/posts/{id}/action', [MobizErpController::class, 'pm_socialAction'])->whereNumber('id')->name('pm.social.action');
    Route::get('/social/connect', [MobizErpController::class, 'pm_socialConnect'])->name('pm.social.connect');
    Route::get('/social/callback', [MobizErpController::class, 'pm_socialCallback'])->name('pm.social.callback');
    Route::post('/social/link', [MobizErpController::class, 'pm_socialLink'])->name('pm.social.link');
    Route::post('/social/manual', [MobizErpController::class, 'pm_socialManual'])->name('pm.social.manual');
    Route::post('/social/accounts/{id}/disconnect', [MobizErpController::class, 'pm_socialDisconnect'])->whereNumber('id')->name('pm.social.disconnect');
});
// old screens (never used) — same route names, now redirect to project management so menu links keep working
foreach (['projects', 'project-resources', 'skills', 'worker-camps', 'camp-rooms', 'bus-management', 'resource-allocations'] as $legacy) {
    Route::get($legacy, [MobizErpController::class, 'pm_legacy'])->name($legacy . '.index');
    Route::get($legacy . '/create', [MobizErpController::class, 'pm_legacy'])->name($legacy . '.create');
}

Route::post('credit/store', [MobizErpController::class, 'creditMgmt_storeCredit'])->name('credit.store');
Route::post('credit-case/store', [MobizErpController::class, 'creditMgmt_storeCase'])->name('credit-case.store');
Route::post('case-assignment/store', [MobizErpController::class, 'creditMgmt_storeAssignment'])->name('case-assignment.store');
Route::get('/get-audit-logs/{id}', [MobizErpController::class, 'receiptReport_getAuditLogs'])->name('fetch.auditlog');

Route::prefix('credit-note-customer')->group(function () {
    Route::get('/', [MobizErpController::class, 'notes_customerCreditNoteIndex'])->name('credit-note.index');
    Route::get('/create', [MobizErpController::class, 'notes_customerCreditNoteCreate'])->name('credit-note.create');
    Route::post('/store', [MobizErpController::class, 'notes_customerCreditNoteStore'])->name('credit-note.store');
    Route::delete('/{id}', [MobizErpController::class, 'notes_noteDestroy'])->name('credit-note.destroy');
    Route::get('/print/{id}', [MobizErpController::class, 'notes_customerCreditNotePrint'])->name('credit-note.print');
    Route::post('/{id}/destroy-with-reason', [MobizErpController::class, 'notes_customerCreditNoteDestroyWithReason'])->name('credit-note.destroyWithReason');
    Route::get('/{id}/check-cancellable', [MobizErpController::class, 'notes_customerCreditNoteCheckCancellable'])->name('credit-note.checkCancellable');
    Route::get('/{id}/audit-logs', [MobizErpController::class, 'notes_customerCreditNoteGetAuditLogs'])->name('credit-note.audit-logs');
    Route::get('/alloc-targets/{customerId}', [MobizErpController::class, 'notes_cnAllocTargets'])->whereNumber('customerId')->name('credit-note.alloc-targets');
    
});
Route::get('customer-credit-note/{id}/edit', [MobizErpController::class, 'notes_customerCreditNoteEdit'])->name('credit-note.edit');
Route::put('customer-credit-note/{id}', [MobizErpController::class, 'notes_customerCreditNoteUpdate'])->name('credit-note.update');
Route::get('credit-note-customer-draft-list', [MobizErpController::class, 'notes_customerCreditNoteDraftList'])->name('credit-note.draft');

Route::prefix('credit-note-supplier')->group(function () {
    Route::get('/', [MobizErpController::class, 'notes_supplierCreditNoteIndex'])->name('credit-note-supplier.index');
    Route::get('/create', [MobizErpController::class, 'notes_supplierCreditNoteCreate'])->name('credit-note-supplier.create');
    Route::post('/store', [MobizErpController::class, 'notes_supplierCreditNoteStore'])->name('credit-note-supplier.store');
    Route::delete('/{id}', [MobizErpController::class, 'notes_noteDestroy'])->name('credit-note-supplier.destroy');
     Route::get('/print/{id}', [MobizErpController::class, 'notes_supplierCreditNotePrint'])->name('credit-note-supplier.print');
     Route::post('/{id}/destroy-with-reason', [MobizErpController::class, 'notes_supplierCreditNoteDestroyWithReason'])->name('credit-note-supplier.destroyWithReason');
     Route::get('/{id}/check-cancellable', [MobizErpController::class, 'notes_supplierCreditNoteCheckCancellable'])->name('credit-note-supplier.checkCancellable');
     Route::get('/{id}/audit-logs', [MobizErpController::class, 'notes_supplierCreditNoteGetAuditLogs'])->name('credit-note-supplier.audit-logs');
    
});
Route::get('supplier-credit-note/{id}/edit', [MobizErpController::class, 'notes_supplierCreditNoteEdit'])->name('credit-note-supplier.edit');
Route::put('supplier-credit-note/{id}', [MobizErpController::class, 'notes_supplierCreditNoteUpdate'])->name('credit-note-supplier.update');
Route::get('/credit-note-supplier-draft-list', [MobizErpController::class, 'notes_supplierCreditNoteDraftList'])->name('credit-note-supplier.draft');

Route::prefix('debit-note-customer')->group(function () {
    Route::get('/', [MobizErpController::class, 'notes_customerDebitNoteIndex'])->name('customer-debit-note.index');
    Route::get('/create', [MobizErpController::class, 'notes_customerDebitNoteCreate'])->name('customer-debit-note.create');
    Route::post('/store', [MobizErpController::class, 'notes_customerDebitNoteStore'])->name('customer-debit-note.store');
    Route::delete('/{id}', [MobizErpController::class, 'notes_noteDestroy'])->name('customer-debit-note.destroy');
    Route::get('/print/{id}', [MobizErpController::class, 'notes_customerDebitNotePrint'])->name('customer-debit-note.print');
    Route::post('/{id}/destroy-with-reason', [MobizErpController::class, 'notes_customerDebitNoteDestroyWithReason'])->name('customer-debit-note.destroyWithReason');
    Route::get('/{id}/check-cancellable', [MobizErpController::class, 'notes_customerDebitNoteCheckCancellable'])->name('customer-debit-note.checkCancellable');
    Route::get('/{id}/audit-logs', [MobizErpController::class, 'notes_customerDebitNoteGetAuditLogs'])->name('customer-debit-note.audit-logs');
    Route::get('/alloc-sources/{customerId}', [MobizErpController::class, 'notes_dnAllocSources'])->whereNumber('customerId')->name('customer-debit-note.alloc-sources');
    });
    Route::get('debit-note-customer-draft-list', [MobizErpController::class, 'notes_customerDebitNoteDraftList'])->name('customer-debit-note.drafts');
    Route::get('customer-debit-note/{id}-edit-draft', [MobizErpController::class, 'notes_customerDebitNoteEdit'])->name('customer-debit-note.edit');
    Route::post('customer-debit-note/{id}-confirm', [MobizErpController::class, 'notes_customerDebitNoteConfirm'])->name('customer-debit-note.confirm');


Route::prefix('debit-note-supplier')->group(function () {
    Route::get('/', [MobizErpController::class, 'notes_supplierDebitNoteIndex'])->name('supplier-debit-note.index');
    Route::get('/create', [MobizErpController::class, 'notes_supplierDebitNoteCreate'])->name('supplier-debit-note.create');
    Route::post('/store', [MobizErpController::class, 'notes_supplierDebitNoteStore'])->name('supplier-debit-note.store');
    Route::delete('/{id}', [MobizErpController::class, 'notes_noteDestroy'])->name('supplier-debit-note.destroy');
     Route::get('/print/{id}', [MobizErpController::class, 'notes_supplierDebitNotePrint'])->name('supplier-debit-note.print');
     Route::post('/{id}/destroy-with-reason', [MobizErpController::class, 'notes_supplierDebitNoteDestroyWithReason'])->name('supplier-debit-note.destroyWithReason');
     Route::get('/{id}/check-cancellable', [MobizErpController::class, 'notes_supplierDebitNoteCheckCancellable'])->name('supplier-debit-note.checkCancellable');
     Route::get('/{id}/audit-logs', [MobizErpController::class, 'notes_supplierDebitNoteGetAuditLogs'])->name('supplier-debit-note.audit-logs');

});
  Route::get('debit-note-supplier-draft-list', [MobizErpController::class, 'notes_supplierDebitNoteDraftList'])->name('supplier-debit-note.drafts');
  Route::get('supplier-debit-note/{id}-edit-draft', [MobizErpController::class, 'notes_supplierDebitNoteEdit'])->name('supplier-debit-note.edit');
  Route::post('supplier-debit-note/{id}-confirm', [MobizErpController::class, 'notes_supplierDebitNoteConfirm'])->name('supplier-debit-note.confirm');

 Route::prefix('party-offset')->group(function () {
    Route::get('/', [MobizErpController::class, 'partyOffset_index'])->name('party-offset.index');
    Route::get('/create', [MobizErpController::class, 'partyOffset_create'])->name('party-offset.create');
    Route::post('/store', [MobizErpController::class, 'partyOffset_store'])->name('party-offset.store');
    Route::get('/{id}/edit', [MobizErpController::class, 'partyOffset_edit'])->name('party-offset.edit');
    Route::post('/{id}/update', [MobizErpController::class, 'partyOffset_update'])->name('party-offset.update');
    Route::get('/print/{id}', [MobizErpController::class, 'partyOffset_print'])->name('party-offset.print');
    Route::post('/{id}/destroy-with-reason', [MobizErpController::class, 'partyOffset_destroyWithReason'])->name('party-offset.destroyWithReason');
});
Route::post('party-offset/{id}-confirm', [MobizErpController::class, 'partyOffset_confirm'])->name('party-offset.confirm');
// (2026-12-10) app connection log (why an app screen came back empty)
Route::get('app-logs', [\App\Http\Controllers\AppLogController::class, 'index'])->name('app-logs');
// (2026-12-09) supplier / customer contra statement (a linked supplier and customer on one statement)
Route::get('soa-contra', [\App\Http\Controllers\ContraStatementController::class, 'index'])->name('soa-contra');
Route::get('soa-contra/show', [\App\Http\Controllers\ContraStatementController::class, 'show'])->name('soa-contra.show');
Route::get('soa-contra/excel', [\App\Http\Controllers\ContraStatementController::class, 'excel'])->name('soa-contra.excel');
Route::get('/party-offset-invoices-for-link/{supplierCustomerId}', [MobizErpController::class, 'partyOffset_invoicesForLink'])->name('party-offset.invoices-for-link');

Route::prefix('payroll-expense')->group(function () {
    Route::get('/', [MobizErpController::class, 'payExp_index'])->name('payroll-expense.index');
    Route::get('/create', [MobizErpController::class, 'payExp_create'])->name('payroll-expense.create');
    Route::post('/store', [MobizErpController::class, 'payExp_store'])->name('payroll-expense.store');
    // old destroy() never existed in the controller; the name is kept so views using it still render
    Route::delete('/{id}', [MobizErpController::class, 'payExp_destroyWithReason'])->name('payroll-expense.destroy');
    Route::get('/print/{id}', [MobizErpController::class, 'payExp_print'])->name('payroll-expense.print');
    Route::post('/{id}/confirm', [MobizErpController::class, 'payExp_confirm'])->name('payroll-expense.confirm');
    Route::get('/{id}/edit',   [MobizErpController::class, 'payExp_edit'])->name('payroll-expense.edit');
    Route::put('/{id}/update', [MobizErpController::class, 'payExp_update'])->name('payroll-expense.update');
    Route::delete('/{id}/destroy-with-reason', [MobizErpController::class, 'payExp_destroyWithReason'])->name('payroll-expense.destroyWithReason');
    
});






// update

// (2026-11-16) /admin/upload-sync-* routes removed (code upload) - see AttendanceImportController
Route::get('final-settlement-create', [MobizErpController::class, 'finalSettle_create'])->name('final-settlement.create');
Route::post('final-settlement-store', [MobizErpController::class, 'finalSettle_store'])->name('final-settlement.store');
Route::get('final-settlement/{id}/print', [MobizErpController::class, 'finalSettle_print'])->name('final-settlement.print');

Route::get('/payroll-leave/application', [MobizErpController::class, 'payroll_leaveApplication'])->name('payroll.leave.application');
// Route::post('/payroll-leave/status-update', [MobizErpController::class, 'payroll_updateLeaveStatus'])->name('payroll.leave.status.update');
Route::post('/payroll-leave/{id}-status-update', [MobizErpController::class, 'payroll_updateSingleLeaveStatus'])->name('payroll.leave.status.single');
Route::get('final-settlement-salary-details', [MobizErpController::class, 'finalSettle_getSalaryDetails'])->name('final-settlement.salary-details');
Route::get('final-settlement-index', [MobizErpController::class, 'finalSettle_index'])->name('final-settlement.index');
Route::get('final-settlement-confirm-{id}', [MobizErpController::class, 'finalSettle_showConfirm'])->name('final-settlement.confirm-view');
Route::post('final-settlement-confirm-{id}', [MobizErpController::class, 'finalSettle_confirm'])->name('final-settlement.confirm');


Route::post('payroll-leave-annual-{id}/approve', [MobizErpController::class, 'payroll_finalApproveAnnual'])->name('payroll.leave.annual.approve.final');

Route::post('payroll-leave-annual-{id}/annual-confirm', [MobizErpController::class, 'payroll_finalconfirmAnnual'])->name('payroll.leave.annual.approve');

Route::post('/payroll-leave/{id}/cancel', [MobizErpController::class, 'payroll_cancelLeave'])->name('payroll.leave.cancel');   // (2026-11-27)
Route::delete('/payroll/leave/{id}/remove', [MobizErpController::class, 'payroll_remove'])
    ->name('payroll.leave.remove');

Route::get('payroll-increment-create', [MobizErpController::class, 'payroll_createIncrement'])->name('payroll.increment.create');
Route::get('payroll-fetch-salary/{id}', [MobizErpController::class, 'payroll_fetchSalary']);
Route::post('payroll-increment', [MobizErpController::class, 'payroll_storeIncrement'])->name('payroll.increment.store');
Route::get('payroll-increment-index', [MobizErpController::class, 'payroll_incrementIndex'])->name('increment.index');

Route::get('/payroll-increment-view/{id}', [MobizErpController::class, 'payroll_viewIncrement'])->name('payroll.increment.view');
Route::get('payroll-increment/{id}/edit', [MobizErpController::class, 'payroll_incrementEdit'])->name('payroll.increment.edit');
Route::post('payroll-increment/{id}/update', [MobizErpController::class, 'payroll_incrementUpdate'])->name('payroll.increment.update');

Route::get('/payroll.increment.approve/{id}', [MobizErpController::class, 'payroll_storeApprove'])->name('payroll.increment.approve');
// (2026-12-07) undo an approval (back to Draft, salary restored) / cancel a Draft
Route::post('/payroll-increment/{id}/undo-approval', [MobizErpController::class, 'payroll_incrementUndoApproval'])->name('payroll.increment.undo');
Route::post('/payroll-increment/{id}/cancel', [MobizErpController::class, 'payroll_incrementCancel'])->name('payroll.increment.cancel');


Route::get('payroll-leave-annual-approve-{id}', [MobizErpController::class, 'payroll_showAnnualLeaveApproval'])->name('payroll.leave.annual.approve.view');
Route::get('payroll.leave.annual.print-{id}', [MobizErpController::class, 'payroll_print'])->name('payroll.leave.annual.print');
Route::get('payroll-leave-rejoin-{id}', [MobizErpController::class, 'payroll_showRejoin'])->name('payroll.leave.rejoin.view');
Route::post('payroll-leave-rejoin-{id}', [MobizErpController::class, 'payroll_storeRejoin'])->name('payroll.leave.rejoin.store');

Route::post('/payroll-leave/{id}/status', [MobizErpController::class, 'payroll_updateLeaveStatus'])->name('payroll.leave.status.update');

Route::post('accounts-bank-transfer-cancel/{id}', [MobizErpController::class, 'bankTransfer_cancel'])
    ->name('accounts-bank-transfer.cancel');
Route::get('accounts-bank-transfer/audit-log/{id}', [MobizErpController::class, 'bankTransfer_auditLog']);

Route::get('production-report', [MobizErpController::class, 'production_production_report'])->name('production.report');
Route::get('production-report/print', [MobizErpController::class, 'production_production_report_print'])->name('production.report.print');
Route::get('consumption-report', [MobizErpController::class, 'production_consumption_report'])->name('consumption.report');
Route::get('consumption-report/print', [MobizErpController::class, 'production_consumption_report_print'])->name('consumption.report.print');

Route::get('sales-commission/approval', [MobizErpController::class, 'salesCommission_approvalIndex'])->name('sales-commission.approval');
Route::put('sales-commission/{id}/approve', [MobizErpController::class, 'salesCommission_approve'])->name('sales-commission.approve');
Route::put('sales-commission/{id}/reject', [MobizErpController::class, 'salesCommission_reject'])->name('sales-commission.reject');

Route::get('audit-log/fetch', [MobizErpController::class, 'vanSaleReport_fetch']);
Route::get('/get-audit-logs/{id}', [MobizErpController::class, 'payments_fetchAuditlog']);
Route::get('warehouse-purchase/audit-log/{id}', [MobizErpController::class, 'warehouse_purchaseAuditLog']);
Route::get('/product/detail/export-excel', [MobizErpController::class, 'production_exportExcel'])->name('product.export');
Route::post('/set-shift-date', function (\Illuminate\Http\Request $request) {
  session(['shift_date' => $request->shift_date]);
  return response()->json(['status' => 'success']);
});

Route::get('sales-commission/{id}/print', [MobizErpController::class, 'salesCommission_print'])->name('sales-commission.print');
Route::get('/print/label', [MobizErpController::class, 'printer_printLabel'])->name('print.label');
Route::get('/print/qrcode', [MobizErpController::class, 'printer_printQRCode'])->name('print.qrcode');

Route::get('stock-value-report', [MobizErpController::class, 'vanStockRpt_stockValueReport'])
     ->name('stock.value.report');

Route::get('/cash-register-index', [MobizErpController::class, 'cashRegister_index'])->name('cash-register.index');
Route::get('/cash-register/create', [MobizErpController::class, 'cashRegister_create'])->name('cash-register.create');
Route::post('/cash-register/store', [MobizErpController::class, 'cashRegister_store'])->name('cash-register.store');
Route::get('/cash-register/edit/{id}', [MobizErpController::class, 'cashRegister_edit'])->name('cash-register.edit');
Route::post('/cash-register/update/{id}', [MobizErpController::class, 'cashRegister_update'])->name('cash-register.update');
Route::delete('/cash-register/delete/{id}', [MobizErpController::class, 'cashRegister_destroy'])->name('cash-register.destroy');

Route::get('payment-method', [MobizErpController::class, 'payMethod_index'])->name('payment-method.index');
Route::get('payment-method/create', [MobizErpController::class, 'payMethod_create'])->name('payment-method.create');
Route::post('payment-method/store', [MobizErpController::class, 'payMethod_store'])->name('payment-method.store');
Route::get('payment-method/{id}/edit', [MobizErpController::class, 'payMethod_edit'])->name('payment-method.edit');
Route::post('payment-method/{id}/update', [MobizErpController::class, 'payMethod_update'])->name('payment-method.update');
Route::delete('payment-method/{id}/delete', [MobizErpController::class, 'payMethod_destroy'])->name('payment-method.destroy');

// (2026-11-16) was Route::resource('currency', CurrencyController::class) - explicit routes, only actions that exist
Route::get('currency', [MobizErpController::class, 'currency_index'])->name('currency.index');
Route::get('currency/create', [MobizErpController::class, 'currency_create'])->name('currency.create');
Route::post('currency', [MobizErpController::class, 'currency_store'])->name('currency.store');
Route::get('currency/{currency}', [MobizErpController::class, 'currency_show'])->name('currency.show');
Route::get('currency/{currency}/edit', [MobizErpController::class, 'currency_edit'])->name('currency.edit');
Route::match(['put', 'patch'], 'currency/{currency}', [MobizErpController::class, 'currency_update'])->name('currency.update');
Route::delete('currency/{currency}', [MobizErpController::class, 'currency_destroy'])->name('currency.destroy');
Route::get('warehouse-purchase/check-payment/{id}', [MobizErpController::class, 'warehouse_purchaseCheckPayment']);
Route::get('/get-currency-rate/{currency_id}', [MobizErpController::class, 'payments_getCurrencyRate']);

Route::get('/currency/selling-rate/{id}', [MobizErpController::class, 'currency_getSellingRate'])
    ->name('currency.selling.rate');

    Route::get('/currency/buying-rate/{id}', [MobizErpController::class, 'currency_getSellingRate'])
    ->name('currency.buying.rate');

Route::post('/barcode/print-job', [MobizErpController::class, 'production_storePrintJob'])->name('barcode.printJob');

Route::prefix('product-ingredients')->group(function () {
    Route::get('/', [MobizErpController::class, 'production_ingredientIndex'])->name('product-ingredients.index');
    Route::get('/create', [MobizErpController::class, 'production_ingredientCreate'])->name('product-ingredients.create');
    Route::post('/store', [MobizErpController::class, 'production_ingredientStore'])->name('product-ingredients.store');
    Route::get('/{id}/edit', [MobizErpController::class, 'production_ingredientEdit'])->name('product-ingredients.edit');
    Route::put('/{id}', [MobizErpController::class, 'production_ingredientUpdate'])->name('product-ingredients.update');
    Route::delete('/{id}', [MobizErpController::class, 'production_ingredientDestroy'])->name('product-ingredients.destroy');
});
Route::get('invoice/check-payment/{id}', [MobizErpController::class, 'sales_checkPayment']);
// warehouse management
// WMS dashboard, reports, customs (2026-11-12)
Route::middleware('auth')->prefix('wms')->name('wms.')->group(function () {
    Route::get('dashboard', [WmsController::class, 'wms_dashboard'])->name('dashboard');
    Route::get('reports/{type?}', [WmsController::class, 'wms_report'])->name('report');
    Route::get('damage-photo/{id}', [WmsController::class, 'wms_damagePhoto'])->whereNumber('id')->name('damage-photo');   // (2026-11-18)
    Route::get('customs/settings', [WmsController::class, 'wms_customsSettings'])->name('customs.settings');
    Route::post('customs/settings', [WmsController::class, 'wms_customsSettingsSave'])->name('customs.settings.save');
    Route::get('boe', [WmsController::class, 'wms_boeIndex'])->name('boe.index');
    Route::get('boe/create', [WmsController::class, 'wms_boeForm'])->name('boe.create');
    Route::post('boe', [WmsController::class, 'wms_boeSave'])->name('boe.store');
    Route::get('boe/{id}', [WmsController::class, 'wms_boeShow'])->whereNumber('id')->name('boe.show');
    Route::get('boe/{id}/edit', [WmsController::class, 'wms_boeForm'])->whereNumber('id')->name('boe.edit');
    Route::post('boe/{id}', [WmsController::class, 'wms_boeSave'])->whereNumber('id')->name('boe.update');
    Route::get('boe/{id}/mirsal', [WmsController::class, 'wms_boeMirsalExport'])->whereNumber('id')->name('boe.mirsal');
    Route::get('item-customs', [WmsController::class, 'wms_itemCustomsIndex'])->name('item-customs.index');
    Route::post('item-customs', [WmsController::class, 'wms_itemCustomsSave'])->name('item-customs.save');
    Route::get('billing', [WmsController::class, 'wms_billing'])->name('billing');
    Route::get('print/asn/{id}', [WmsController::class, 'wms_printAsn'])->whereNumber('id')->name('print.asn');
    Route::get('print/grn/{id}', [WmsController::class, 'wms_printGrn'])->whereNumber('id')->name('print.grn');
    Route::get('print/outbound/{id}', [WmsController::class, 'wms_printOutbound'])->whereNumber('id')->name('print.outbound');
    Route::get('print/delivery/{id}', [WmsController::class, 'wms_printDelivery'])->whereNumber('id')->name('print.delivery');
    Route::get('print/invoice/{id}', [WmsController::class, 'wms_printInvoice'])->whereNumber('id')->name('print.invoice');
    Route::post('billing/generate', [WmsController::class, 'wms_billingGenerate'])->name('billing.generate');
    Route::get('tariffs/{id}/rules', [WmsController::class, 'wms_tariffRules'])->whereNumber('id')->name('tariff.rules');
    Route::post('tariffs/{id}/rules', [WmsController::class, 'wms_tariffRulesSave'])->whereNumber('id')->name('tariff.rules.save');
});
Route::get('asn-index', [WmsController::class, 'asn_index'])->name('asn.index');
Route::get('asn-create', [WmsController::class, 'asn_create'])->name('asn.create');
Route::get('/asn/{id}/view', [WmsController::class, 'asn_view'])->name('asn.view');
// Route::get('/asn/{headerId}/subheader/{subheaderId}', [WmsController::class, 'asn_subheaderDetail'])->name('asn.subheader.detail'); // removed 2026-11-12: the method never existed and nothing calls it
Route::post('asn-store', [WmsController::class, 'asn_store'])->name('asn.store');
// (2026-11-16) was Route::resource('container_master', ContainerTypeMasterController::class) - explicit routes, only actions that exist
Route::get('container_master', [WmsController::class, 'containerType_index'])->name('container_master.index');
Route::get('container_master/create', [WmsController::class, 'containerType_create'])->name('container_master.create');
Route::post('container_master', [WmsController::class, 'containerType_store'])->name('container_master.store');
Route::get('container_master/{container_master}/edit', [WmsController::class, 'containerType_edit'])->name('container_master.edit');
Route::match(['put', 'patch'], 'container_master/{container_master}', [WmsController::class, 'containerType_update'])->name('container_master.update');
Route::delete('container_master/{container_master}', [WmsController::class, 'containerType_destroy'])->name('container_master.destroy');
Route::get('asn/{id}/edit', [WmsController::class, 'asn_edit'])->name('asn.edit');
Route::put('asn/{id}', [WmsController::class, 'asn_update'])->name('asn.update');
Route::get('/asn/{id}/receive', [WmsController::class, 'asn_receive'])->name('asn.receive');
Route::post('/asn/{id}/store-receive', [WmsController::class, 'asn_storeReceive'])->name('asn.storeReceive');
Route::get('/get-asn-units', [WmsController::class, 'asn_getUnits'])->name('asn.getUnits');

Route::get('receive-index', [WmsController::class, 'putaway_indexReceive'])->name('receive.index');
Route::get('create/putaway/{id}', [WmsController::class, 'putaway_create'])->name('putaway.create');
Route::post('/putaway/store/{id}', [WmsController::class, 'putaway_store'])->name('putaway.store');
Route::get('/binmaster-create', [WmsController::class, 'binMaster_create'])->name('binmaster.create');
Route::post('/binmaster/store', [WmsController::class, 'binMaster_store'])->name('binmaster.store');
Route::get('/binmaster-index', [WmsController::class, 'binMaster_index'])->name('binmaster.index');
Route::delete('/binmaster/{id}', [WmsController::class, 'binMaster_destroy'])->name('binmaster.destroy');
Route::get('binmaster/{id}/edit', [WmsController::class, 'binMaster_edit'])->name('binmaster.edit');
Route::post('binmaster/{id}', [WmsController::class, 'binMaster_update'])->name('binmaster.update');

Route::get('putaway/{id}/details', [WmsController::class, 'putaway_details'])->name('putaway.details');
Route::get('receive/{id}/edit', [WmsController::class, 'receive_edit'])->middleware('auth')->whereNumber('id')->name('receive.edit');
Route::post('receive/{id}/update', [WmsController::class, 'receive_update'])->middleware('auth')->whereNumber('id')->name('receive.update');
Route::post('putaway/{id}/save-details', [WmsController::class, 'putaway_confirm'])->name('putaway.saveDetails');


Route::get('/asn/{id}/confirm', [WmsController::class, 'asn_confirm'])->name('asn.confirm');
Route::post('/asn/job/create', [WmsController::class, 'asn_JobNumber'])->name('asn.job.create');
Route::get('/outbound-index', [WmsController::class, 'outbound_index'])->name('outbound.index');
Route::get('/outbound-create', [WmsController::class, 'outbound_create'])->name('outbound.create');
Route::post('/outbound/store', [WmsController::class, 'outbound_store'])->name('outbound.store');
Route::get('/outbound/{id}/view', [WmsController::class, 'outbound_view'])->name('outbound.view');
Route::get('/outbound/{id}/edit', [WmsController::class, 'outbound_edit'])->name('outbound.edit');
Route::put('/outbound/{id}/update', [WmsController::class, 'outbound_update'])->name('outbound.update');
Route::delete('/outbound/{id}/delete', [WmsController::class, 'outbound_destroy'])->name('outbound.destroy');

Route::get('/outbound/{id}/create-picklist', [WmsController::class, 'outbound_create_picklist'])->name('outbound.create-picklist');
Route::post('/picklist/{id}', [WmsController::class, 'picklist_store'])->name('picklist.store');
Route::get('picklist/stock/{detail}', [WmsController::class, 'outbound_getStockForPicklist'])
    ->name('item.stock-for-picklist');
Route::get('/picklist-index', [WmsController::class, 'picklist_index'])->name('picklist.index');
// ✅ (2026-10-23) was '/picklist/{id}/view' - the same URL as the sales pick list view
// (GoodsOutController::picklist_view), and being registered later it replaced it,
// so /picklist/{id}/view gave 404 for sales pick lists. Same route name.
Route::get('/outbound-picklist/{id}/view', [WmsController::class, 'picklist_view'])->name('picklist.view');
Route::get('/picking/create/{id}', [WmsController::class, 'picking_store'])->name('picklist.create-picking');

Route::get('/picking-index', [WmsController::class, 'picking_index'])->name('picking.index');
Route::get('/picking/{id}/view', [WmsController::class, 'picking_view'])->name('picking.view');
Route::get('/update/picking/{id}', [WmsController::class, 'picking_edit'])->name('picking.edit');
 Route::post('/picking/{id}/update', [WmsController::class, 'picking_update'])->name('picking.update');
Route::post('/picking/{id}/complete', [WmsController::class, 'picking_complete'])->name('picking.complete');


Route::get('/packing-index', [WmsController::class, 'packing_index'])->middleware('auth')->name('packing.index');
Route::get('/packing/create/{picking_master}', [WmsController::class, 'packing_create'])->name('packing.create');
Route::post('/packing/store/{picking_master}', [WmsController::class, 'packing_store'])->name('packing.store');
Route::get('/packing/item-picked-qty/{picking_id}/{item_id}', [WmsController::class, 'packing_getPickedQty'])
     ->name('packing.itemPickedQty');
Route::get('/packing/check-qty/{picking_id}/{item_id}/{entered_qty}', 
    [WmsController::class, 'packing_checkQty'])
    ->name('packing.checkQty');


    // charge-masters: was Route::resource(ChargeMasterController) -- same URLs and names (2026-11-12)
Route::get('charge-masters', [WmsController::class, 'chargeMaster_index'])->name('charge-masters.index');
Route::get('charge-masters/create', [WmsController::class, 'chargeMaster_create'])->name('charge-masters.create');
Route::post('charge-masters', [WmsController::class, 'chargeMaster_store'])->name('charge-masters.store');
Route::get('charge-masters/{charge_master}/edit', [WmsController::class, 'chargeMaster_edit'])->name('charge-masters.edit');
Route::put('charge-masters/{charge_master}', [WmsController::class, 'chargeMaster_update'])->name('charge-masters.update');
Route::patch('charge-masters/{charge_master}', [WmsController::class, 'chargeMaster_update']);
Route::delete('charge-masters/{charge_master}', [WmsController::class, 'chargeMaster_destroy'])->name('charge-masters.destroy');
// tariff: was Route::resource(TariffController) -- same URLs and names (2026-11-12)
Route::get('tariff', [WmsController::class, 'tariff_index'])->name('tariff.index');
Route::get('tariff/create', [WmsController::class, 'tariff_create'])->name('tariff.create');
Route::post('tariff', [WmsController::class, 'tariff_store'])->name('tariff.store');
Route::get('tariff/{tariff}/edit', [WmsController::class, 'tariff_edit'])->name('tariff.edit');
Route::put('tariff/{tariff}', [WmsController::class, 'tariff_update'])->name('tariff.update');
Route::patch('tariff/{tariff}', [WmsController::class, 'tariff_update']);
Route::delete('tariff/{tariff}', [WmsController::class, 'tariff_destroy'])->name('tariff.destroy');

Route::get('/palletizations', [WmsController::class, 'pallet_index'])->name('palletizations.index');
Route::get('/palletizations-create', [WmsController::class, 'pallet_create'])->name('palletizations.create');
Route::post('/palletizations/store', [WmsController::class, 'pallet_store'])->name('palletizations.store');
Route::get('palletizations/view/{id}', [WmsController::class, 'pallet_view'])->name('palletizations.view');
Route::delete('palletizations/delete/{id}', [WmsController::class, 'pallet_destroy'])->name('palletizations.destroy');

Route::get('/palletizations/{id}/edit', [WmsController::class, 'pallet_edit'])->name('palletizations.edit');
Route::put('/palletizations/{id}', [WmsController::class, 'pallet_update'])->name('palletizations.update');
Route::post('/palletizations/{id}/complete', [WmsController::class, 'pallet_complete'])->name('palletizations.complete');

// portmasters: was Route::resource(PortMasterController) -- same URLs and names (2026-11-12)
Route::get('portmasters', [WmsController::class, 'portMaster_index'])->name('portmasters.index');
Route::get('portmasters/create', [WmsController::class, 'portMaster_create'])->name('portmasters.create');
Route::post('portmasters', [WmsController::class, 'portMaster_store'])->name('portmasters.store');
Route::get('portmasters/{portmaster}/edit', [WmsController::class, 'portMaster_edit'])->name('portmasters.edit');
Route::put('portmasters/{portmaster}', [WmsController::class, 'portMaster_update'])->name('portmasters.update');
Route::patch('portmasters/{portmaster}', [WmsController::class, 'portMaster_update']);
Route::delete('portmasters/{portmaster}', [WmsController::class, 'portMaster_destroy'])->name('portmasters.destroy');
Route::get('customs-document-index', [WmsController::class, 'custDoc_index'])->name('customer-document.index');
Route::get('customs-document-create', [WmsController::class, 'custDoc_create'])->name('customer-document.create');
Route::post('customs-document-store', [WmsController::class, 'custDoc_store'])->name('customer-document.store');
Route::get('customs-document-show/{id}', [WmsController::class, 'custDoc_show'])->name('customer-document.show');   // Show details
Route::get('customs-document-edit/{id}', [WmsController::class, 'custDoc_edit'])->name('customer-document.edit');   // Show edit form
Route::put('customs-document-update/{id}', [WmsController::class, 'custDoc_update'])->name('customer-document.update'); // Update record
Route::delete('customs-document-destroy/{id}', [WmsController::class, 'custDoc_destroy'])->name('customer-document.destroy');

Route::get('/delivery-index', [WmsController::class, 'delivery_index'])->name('delivery.index');
Route::get('/delivery-create', [WmsController::class, 'delivery_create'])->name('delivery.create');
Route::post('/delivery/store', [WmsController::class, 'delivery_store'])->name('delivery.store');
// Route::get('/delivery/get-options/{type}', [WmsController::class, 'delivery_getOptions']); // removed 2026-11-12: the method never existed and nothing calls it
Route::get('/delivery/{id}/view', [WmsController::class, 'delivery_view']);
Route::get('delivery/{id}/complete', [WmsController::class, 'delivery_complete'])->name('delivery.complete');
Route::post('delivery/{id}/mark-complete', [WmsController::class, 'delivery_markComplete'])->name('delivery.markComplete');
Route::get('delivery/{id}/edit', [WmsController::class, 'delivery_edit'])->name('delivery.edit');  // edit form
Route::post('delivery/{id}/update', [WmsController::class, 'delivery_update'])->name('delivery.update'); // update delivery
Route::delete('delivery/{id}', [WmsController::class, 'delivery_destroy'])->name('delivery.destroy');

// item-master: was Route::resource(ItemMasterController) -- same URLs and names (2026-11-12)
Route::get('item-master', [WmsController::class, 'itemMaster_index'])->name('item-master.index');
Route::get('item-master/create', [WmsController::class, 'itemMaster_create'])->name('item-master.create');
Route::post('item-master', [WmsController::class, 'itemMaster_store'])->name('item-master.store');
Route::get('item-master/{item_master}/edit', [WmsController::class, 'itemMaster_edit'])->name('item-master.edit');
Route::put('item-master/{item_master}', [WmsController::class, 'itemMaster_update'])->name('item-master.update');
Route::patch('item-master/{item_master}', [WmsController::class, 'itemMaster_update']);
Route::delete('item-master/{item_master}', [WmsController::class, 'itemMaster_destroy'])->name('item-master.destroy');

Route::get('receive-asn-report', [WmsController::class, 'asnReport_index']);
Route::get('receive-asn/{id}/view', [WmsController::class, 'asnReport_view']);
Route::get('receive-asn/{id}/print', [WmsController::class, 'asnReport_print']);

Route::get('wms-delivery-report', [WmsController::class, 'delReport_index']);
Route::get('WMS-delivery/{id}/view', [WmsController::class, 'delReport_view']);
Route::get('delivery/{id}/print', [WmsController::class, 'delReport_print']);

// package-type: was Route::resource(PackageTypeController) -- same URLs and names (2026-11-12)
Route::get('package-type', [WmsController::class, 'packageType_index'])->name('package-type.index');
Route::get('package-type/create', [WmsController::class, 'packageType_create'])->name('package-type.create');
Route::post('package-type', [WmsController::class, 'packageType_store'])->name('package-type.store');
Route::get('package-type/{package_type}/edit', [WmsController::class, 'packageType_edit'])->name('package-type.edit');
Route::put('package-type/{package_type}', [WmsController::class, 'packageType_update'])->name('package-type.update');
Route::patch('package-type/{package_type}', [WmsController::class, 'packageType_update']);
Route::delete('package-type/{package_type}', [WmsController::class, 'packageType_destroy'])->name('package-type.destroy');
  Route::get('/warehouses/{warehouse}/bins', [WmsController::class, 'asn_getBins']);


  Route::get('bin-shift/create', [WmsController::class, 'binShift_create']);
  Route::get('bin-shift/lots', [WmsController::class, 'wms_binShiftLots'])->middleware('auth')->name('bin-shift.lots');
  Route::get('bin-shift/list', [WmsController::class, 'binShift_index']);
  Route::post('bin-shift-store', [WmsController::class, 'binShift_store'])->name('bin-shift.store');
  Route::get('bin-shift/view/{id}', [WmsController::class, 'binShift_view'])->name('bin-shift.view');
  Route::get('bin-shift/print/{id}', [WmsController::class, 'binShift_print'])->name('bin-shift.print');
  Route::post('bin-shift/get-stock', [WmsController::class, 'binShift_getStock']);
  Route::post('bin-shift/get-stock-batchwise', [WmsController::class, 'binShift_getStockBatchwise']);
  Route::post('bin-shift/check-stock', [WmsController::class, 'binShift_checkStock'])->name('bin-shift.check.stock');
  Route::get('bin-shift/edit/stock/{id}', [WmsController::class, 'binShift_edit_stock'])->name('bin-shift.edit-stock');
  Route::put('bin-shift/update/{id}', [WmsController::class, 'binShift_update_stock'])->name('bin-shift.update');

  Route::get('wms-stock-take', [WmsController::class, 'stockTake_index'])->name('wms-stock-take.index');
  Route::get('wms-stock-take-create', [WmsController::class, 'stockTake_create']);
  Route::post('wms-stock-take-store', [WmsController::class, 'stockTake_store']);
  Route::get('wms-stock-add-stock/{id}', [WmsController::class, 'stockTake_addTostore']);
  Route::post('wms/stocktake-detail/store', [WmsController::class, 'stockTake_addToStockstore'])->name('wms.stocktake.detail.store');
  Route::get('wms-stock-take-view/{id}', [WmsController::class, 'stockTake_view'])->name('wms-stock-take-view');
  Route::post('wms-adjust-stock-take-store', [WmsController::class, 'stockTake_stock_tacke_adjust_store'])->name('wms-adjust-stock-take.store');
  Route::get('wms-stock-take-complete/{id}', [WmsController::class, 'stockTake_complete'])->name('wms-stock-take-complete');
  Route::get('stocktake-detail/export/{id}', [WmsController::class, 'stockTake_exportToExcel'])
  ->name('stocktake.detail.export');


  Route::get('wms-stock-report', [WmsController::class, 'stockReport_index']);
  Route::get('wms-stock-movement', [WmsController::class, 'stockReport_stock_movement']);
Route::get('/job-order', [WmsController::class, 'jobOrder_index'])->name('job-order.index');
Route::get('/job-order-create', [WmsController::class, 'jobOrder_create'])->name('job-order.create');
Route::post('/job-order-store', [WmsController::class, 'jobOrder_store'])->name('job-order.store');
Route::get('/job-order/job-numbers/{customerId}', [WmsController::class, 'jobOrder_getJobNumbers'])->name('job-order.job-numbers');
Route::get('job-order/{id}/view', [WmsController::class, 'jobOrder_show'])->name('job-order.view');
Route::get('job-order/{id}/edit', [WmsController::class, 'jobOrder_edit'])->name('job-order.edit');
Route::put('job-order/{id}/update', [WmsController::class, 'jobOrder_update'])->name('job-order.update');
Route::post('/job-order/asn-docs', [WmsController::class, 'jobOrder_getAsnDocs'])->name('job-order.asn-docs');
Route::delete('job-order/{id}', [WmsController::class, 'jobOrder_destroy'])->name('job-order.destroy');

Route::get('/job-order-invoice/index', [WmsController::class, 'jobOrder_invoice_index'])->name('invoice-generate.index');
Route::get('/job-order-invoice/create', [WmsController::class, 'jobOrder_invoice_generate'])->name('invoice-generate.create');
Route::get('/get-job-numbers/{customer_id}', [WmsController::class, 'jobOrder_getcustJobNumbers']);
Route::get('/get-job-details', [WmsController::class, 'jobOrder_getJobDetails']);
Route::post('/invoices/store', [WmsController::class, 'jobOrder_createInvoice'])->name('invoices.store');



// CRM — LeadController merged into MobizErpController (lead_*, 2026-11-10); same URLs and route names
Route::post('/check-name-exists', [MobizErpController::class, 'lead_checkNameExists'])->middleware('auth');
Route::post('leads/preview', [MobizErpController::class, 'lead_preview'])->name('leads.preview');
Route::post('leads/import-confirm', [MobizErpController::class, 'lead_importConfirm'])->name('leads.importConfirm');
Route::get('leads/download-template', [MobizErpController::class, 'lead_downloadTemplate'])->name('leads.download-template');
Route::post('leads/export', [MobizErpController::class, 'lead_export'])->name('leads.export');   // (2026-12-15) formatted Excel
Route::get('leads-list', [MobizErpController::class, 'lead_list'])->name('leads.list');
// (2026-12-16) calls / meetings ... per lead owner for a week, a month or any dates
Route::get('leads/activity-report', [MobizErpController::class, 'lead_activityReport'])->name('leads.activity-report');
Route::get('leads/activity-report/data', [MobizErpController::class, 'lead_activityReportData'])->name('leads.activity-report.data');
Route::get('leads/customer-search', [MobizErpController::class, 'lead_customerSearch'])->name('leads.customer-search');
Route::post('leads/settings/stages', [MobizErpController::class, 'lead_settingsStages'])->name('leads.settings.stages');
Route::post('leads/settings/options', [MobizErpController::class, 'lead_settingsOptions'])->name('leads.settings.options');
Route::post('leads/settings/integrations', [MobizErpController::class, 'lead_settingsIntegrations'])->name('leads.settings.integrations');
Route::post('leads/{id}/quick-status', [MobizErpController::class, 'lead_quickStatus'])->whereNumber('id')->name('leads.quick-status');
Route::post('leads/{id}/quick-activity', [MobizErpController::class, 'lead_quickActivity'])->whereNumber('id')->name('leads.quick-activity');
Route::post('leads/{id}/convert', [MobizErpController::class, 'lead_convert'])->whereNumber('id')->name('leads.convert');
// was Route::resource('leads', LeadController::class)
Route::get('leads', [MobizErpController::class, 'lead_index'])->name('leads.index');
Route::get('leads/create', [MobizErpController::class, 'lead_create'])->name('leads.create');
Route::post('leads', [MobizErpController::class, 'lead_store'])->name('leads.store');
Route::get('leads/{lead}', [MobizErpController::class, 'lead_show'])->whereNumber('lead')->name('leads.show');
Route::get('leads/{lead}/edit', [MobizErpController::class, 'lead_edit'])->whereNumber('lead')->name('leads.edit');
Route::match(['put', 'patch'], 'leads/{lead}', [MobizErpController::class, 'lead_update'])->whereNumber('lead')->name('leads.update');
Route::delete('leads/{lead}', [MobizErpController::class, 'lead_destroy'])->whereNumber('lead')->name('leads.destroy');
// lead sources
Route::get('/lead-sources', [MobizErpController::class, 'lead_sourceIndex'])->name('lead-sources.index');
Route::get('/lead-sources-create', [MobizErpController::class, 'lead_sourceCreate'])->name('lead-sources.create');
Route::post('/lead-sources-store', [MobizErpController::class, 'lead_sourceStore'])->name('lead-sources.store');
Route::get('/lead-sources/{id}/edit', [MobizErpController::class, 'lead_sourceEdit'])->name('lead-sources.edit');
Route::post('/lead-sources/{id}/update', [MobizErpController::class, 'lead_sourceUpdate'])->name('lead-sources.update');
Route::delete('lead-sources/{id}', [MobizErpController::class, 'lead_sourceDestroy'])->name('lead-sources.destroy');

// (2026-11-16) was Route::resource('job-master', JobMasterController::class) - explicit routes, only actions that exist
Route::middleware('auth')->get('job-master', [\App\Http\Controllers\JobSetupController::class, 'types'])->name('job-master.index');   // (2026-12-05) was jobMaster_index
Route::middleware('auth')->post('job-master/{id}/toggle', [\App\Http\Controllers\JobSetupController::class, 'toggle'])->name('job-master.toggle');
Route::middleware('auth')->post('job-master/{id}/duplicate', [\App\Http\Controllers\JobSetupController::class, 'duplicate'])->name('job-master.duplicate');
Route::middleware('auth')->get('job-master/create', [\App\Http\Controllers\JobSetupController::class, 'builder'])->name('job-master.create');   // (2026-12-05) builder, was jobMaster_create
Route::middleware('auth')->post('job-master', [\App\Http\Controllers\JobSetupController::class, 'save'])->name('job-master.store');   // (2026-12-05) builder save (JSON), was jobMaster_store
Route::middleware('auth')->get('job-master/{job_master}', [\App\Http\Controllers\JobSetupController::class, 'show'])->name('job-master.show');   // (2026-12-05) was jobMaster_show
Route::middleware('auth')->get('job-master/{job_master}/edit', [\App\Http\Controllers\JobSetupController::class, 'builder'])->name('job-master.edit');   // (2026-12-05) builder, was jobMaster_edit
Route::middleware('auth')->match(['put', 'patch'], 'job-master/{job_master}', [\App\Http\Controllers\JobSetupController::class, 'save'])->name('job-master.update');   // (2026-12-05) builder save (JSON), was jobMaster_update
Route::middleware('auth')->post('job-master/{job_master}/save', [\App\Http\Controllers\JobSetupController::class, 'save'])->name('job-master.save');
Route::delete('job-master/{job_master}', [MobizErpController::class, 'jobMaster_destroy'])->name('job-master.destroy');
Route::get('/get-task-reports', [MobizErpController::class, 'jobMaster_getTaskReports'])->name('get-task-reports');

// (2026-11-16) was Route::resource('quotations', QuotationController::class) - explicit routes, only actions that exist
Route::get('quotations', [MobizErpController::class, 'quotation_index'])->name('quotations.index');
Route::post('quotations/{id}/customer-status', [MobizErpController::class, 'quotation_setCustomerStatus'])->name('quotations.customer-status');   // (2026-12-05)
Route::middleware('auth')->get('quotations/create', [\App\Http\Controllers\QuotationBuilderController::class, 'create'])->name('quotations.create');   // (2026-12-05) builder, was quotation_create
Route::middleware('auth')->get('quotations/builder/customer/{id}', [\App\Http\Controllers\QuotationBuilderController::class, 'customer'])->whereNumber('id')->name('quotations.builder.customer');
Route::post('quotations', [MobizErpController::class, 'quotation_store'])->name('quotations.store');
Route::middleware('auth')->get('quotations/{quotation}/edit', [\App\Http\Controllers\QuotationBuilderController::class, 'edit'])->name('quotations.edit');   // (2026-12-05) builder, was quotation_edit
Route::match(['put', 'patch'], 'quotations/{quotation}', [MobizErpController::class, 'quotation_update'])->name('quotations.update');
Route::delete('quotations/{quotation}', [MobizErpController::class, 'quotation_destroy'])->name('quotations.destroy');

// (2026-11-16) was Route::resource('class-master', ClassMasterController::class) - explicit routes, only actions that exist
Route::middleware('auth')->get('class-master', [\App\Http\Controllers\JobSetupController::class, 'classes'])->name('class-master.index');   // (2026-12-05) was classMaster_index
Route::middleware('auth')->post('class-master/load-nice', [\App\Http\Controllers\JobSetupController::class, 'loadNice'])->name('class-master.load-nice');
Route::get('class-master/create', [MobizErpController::class, 'classMaster_create'])->name('class-master.create');
Route::post('class-master', [MobizErpController::class, 'classMaster_store'])->name('class-master.store');
Route::get('class-master/{class_master}/edit', [MobizErpController::class, 'classMaster_edit'])->name('class-master.edit');
Route::match(['put', 'patch'], 'class-master/{class_master}', [MobizErpController::class, 'classMaster_update'])->name('class-master.update');
Route::delete('class-master/{class_master}', [MobizErpController::class, 'classMaster_destroy'])->name('class-master.destroy');
Route::get('get-job-activities/{job_id}', [MobizErpController::class, 'quotation_getJobActivities']);
Route::get('awaiting-approval-internal-index', [MobizErpController::class, 'quotation_Awaiting_Approval_index']);
Route::post('quotations/{id}/decide', [MobizErpController::class, 'quotation_decide'])->name('quotations.decide');   // (2026-12-05)
Route::get('quotations/datatable', [MobizErpController::class, 'quotation_datatable'])->name('quotations.datatable');
Route::get('/jobs/create-from-quotation/{quotation}', [MobizErpController::class, 'job_createFromQuotation'])->name('jobs.create.from.quotation');
Route::post('/jobs/store-from-quotation', [MobizErpController::class, 'job_storeFromQuotation'])->name('jobs.store.from.quotation');

Route::get('/jobs-dashboard', [MobizErpController::class, 'jobsDash_index'])->name('jobs.dashboard');   // (2026-12-05)
Route::middleware('auth')->get('/jobs-report', [\App\Http\Controllers\JobsReportController::class, 'index'])->name('jobs.report');   // (2026-12-05)
Route::middleware('auth')->get('/jobs-board', [\App\Http\Controllers\JobsBoardController::class, 'index'])->name('jobs.board');   // (2026-12-05)
Route::get('/jobs', [MobizErpController::class, 'job_index'])->name('jobs.index');
Route::get('/jobs/{id}', [MobizErpController::class, 'job_show'])->name('jobs.show');
// (2026-12-05) job workspace, rebuilt: one action at a time (JobWorkController); the classic one stays at jobs.edit-details
Route::middleware('auth')->prefix('jobs/{id}/work')->name('jobs.work')->group(function () {
    Route::get('/', [\App\Http\Controllers\JobWorkController::class, 'show'])->name('');
    Route::get('report/{task}/{report}', [\App\Http\Controllers\JobWorkController::class, 'report'])->whereNumber('task')->whereNumber('report')->name('.report');
    foreach (['assign', 'start', 'finish', 'checklist', 'forms', 'subtask', 'note', 'document', 'addStage', 'addTask'] as $act) {
        Route::post($act, [\App\Http\Controllers\JobWorkController::class, $act])->name('.' . $act);
    }
});
// (2026-11-16) was Route::resource('notification-rule', NotificationRuleController::class) - explicit routes, only actions that exist
Route::get('notification-rule', [MobizErpController::class, 'notifRule_index'])->name('notification-rule.index');
Route::get('notification-rule/create', [MobizErpController::class, 'notifRule_create'])->name('notification-rule.create');
Route::post('notification-rule', [MobizErpController::class, 'notifRule_store'])->name('notification-rule.store');
Route::get('notification-rule/{notification_rule}/edit', [MobizErpController::class, 'notifRule_edit'])->name('notification-rule.edit');
Route::match(['put', 'patch'], 'notification-rule/{notification_rule}', [MobizErpController::class, 'notifRule_update'])->name('notification-rule.update');
Route::delete('notification-rule/{notification_rule}', [MobizErpController::class, 'notifRule_destroy'])->name('notification-rule.destroy');
// Route::resource('notifications', NotificationController::class);

// // Notification routes
// Route::prefix('notifications')->group(function () {
//     Route::get('/', [MobizErpController::class, 'notif_index'])->name('notifications.index');
//     Route::get('/unread-count', [MobizErpController::class, 'notif_unreadCount'])->name('notifications.unread-count');
//     Route::put('/{id}/read', [MobizErpController::class, 'notif_markAsRead'])->name('notifications.mark-read');
//     Route::put('/mark-all-read', [MobizErpController::class, 'notif_markAllAsRead'])->name('notifications.mark-all-read');
//     Route::delete('/{id}', [MobizErpController::class, 'notif_destroy'])->name('notifications.destroy');
// });
// WPS entities (handled by PayrollCalculationController; same URLs and names as the old resource route)
Route::get('wps-entities', [MobizErpController::class, 'payroll_wpsEntityIndex'])->name('wps-entities.index');
Route::get('wps-entities/create', [MobizErpController::class, 'payroll_wpsEntityCreate'])->name('wps-entities.create');
Route::post('wps-entities', [MobizErpController::class, 'payroll_wpsEntityStore'])->name('wps-entities.store');
Route::get('wps-entities/{wps_entity}/edit', [MobizErpController::class, 'payroll_wpsEntityEdit'])->name('wps-entities.edit');
Route::match(['put', 'patch'], 'wps-entities/{wps_entity}', [MobizErpController::class, 'payroll_wpsEntityUpdate'])->name('wps-entities.update');
Route::delete('wps-entities/{wps_entity}', [MobizErpController::class, 'payroll_wpsEntityDestroy'])->name('wps-entities.destroy');
Route::get('/get-supplier-advance/{supplierId}', [MobizErpController::class, 'warehouse_getSupplierAdvance']);


Route::get('/get-active-employees', [MobizErpController::class, 'warehouse_getActiveEmployees'])->name('get-active-employees');
// routes/web.php
Route::get('employee-accruals-report', [MobizErpController::class, 'empAccrualRpt_index']);
Route::get('employee-accruals-report/export', [MobizErpController::class, 'empAccrualRpt_export']);

Route::get('work-center-labor-allocations', [MobizErpController::class, 'laborAlloc_index'])->name('work-center-labor-allocations.index');
Route::get('work-center-labor-allocations/create', [MobizErpController::class, 'laborAlloc_create'])->name('work-center-labor-allocations.create');
Route::get('work-center-labor-allocations/qty-report', [MobizErpController::class, 'laborAlloc_qtyReport'])->name('work-center-labor-allocations.qty-report');   // (2026-12-17) qty per person, ranked
Route::post('work-center-labor-allocations', [MobizErpController::class, 'laborAlloc_store'])->name('work-center-labor-allocations.store');
Route::get('work-center-labor-allocations/{work_center_labor_allocation}', [MobizErpController::class, 'laborAlloc_show'])->whereNumber('work_center_labor_allocation')->name('work-center-labor-allocations.show');
Route::get('work-center-labor-allocations/{work_center_labor_allocation}/edit', [MobizErpController::class, 'laborAlloc_edit'])->whereNumber('work_center_labor_allocation')->name('work-center-labor-allocations.edit');
Route::match(['put', 'patch'], 'work-center-labor-allocations/{work_center_labor_allocation}', [MobizErpController::class, 'laborAlloc_update'])->whereNumber('work_center_labor_allocation')->name('work-center-labor-allocations.update');
Route::delete('work-center-labor-allocations/{work_center_labor_allocation}', [MobizErpController::class, 'laborAlloc_destroy'])->whereNumber('work_center_labor_allocation')->name('work-center-labor-allocations.destroy');
Route::get('work-center-labor/employees', [MobizErpController::class, 'laborAlloc_getEmployees'])
    ->name('work-center-labor.getEmployees');
Route::get('work-center-labor/getMachines', [MobizErpController::class, 'laborAlloc_getMachines'])
    ->name('work-center-labor.getMachines');
    
Route::get('loan-create', [MobizErpController::class, 'payroll_loanCreate'])->name('loan.create');
Route::post('loan-store', [MobizErpController::class, 'payroll_loanStore'])->name('loan.store');
Route::get('loan-index', [MobizErpController::class, 'payroll_loanIndex'])->name('loan.index');
Route::get('loan/register', [MobizErpController::class, 'payroll_loanRegister'])->name('loan.register');
Route::get('loan/register/export/pdf', [MobizErpController::class, 'payroll_loanRegisterExportPdf'])->name('loan.register.pdf');
Route::get('loan/register/export/excel', [MobizErpController::class, 'payroll_loanRegisterExportExcel'])->name('loan.register.excel');
Route::get('loan/register/{id}/installments', [MobizErpController::class, 'payroll_loanRegisterInstallments'])->name('loan.register.installments');

Route::get('loan/{id}', [MobizErpController::class, 'payroll_loanView'])->name('loan.view');
Route::get('loan/edit/{id}', [MobizErpController::class, 'payroll_loanEdit'])->name('loan.edit');
Route::put('loan/update/{id}', [MobizErpController::class, 'payroll_loanUpdate'])->name('loan.update');
Route::get('loan/approve/{id}', [MobizErpController::class, 'payroll_approve'])->name('loan.approve');
Route::put('loan/approve-store/{id}', [MobizErpController::class, 'payroll_approveStore'])->name('loan.approve-store');
Route::get('loan/installments/{id}', [MobizErpController::class, 'payroll_installments'])->name('loan.installments');
Route::get('loan/installment-trail/{emiId}', [MobizErpController::class, 'payroll_installmentTrail'])->name('loan.installment-trail');
Route::get('loan/pay-installment/{id}', [MobizErpController::class, 'payroll_payInstallment'])->name('loan.pay-installment');
Route::post('loan/process-payment/{id}', [MobizErpController::class, 'payroll_processPayment'])->name('loan.process-payment');
Route::post('loan/cancel/{id}', [MobizErpController::class, 'payroll_cancel'])->name('loan.cancel');
Route::get('loan/{id}/early-settlement', [MobizErpController::class, 'payroll_earlySettlement'])->name('loan.early-settlement');
Route::post('loan/{id}/early-settlement', [MobizErpController::class, 'payroll_earlySettlementStore'])->name('loan.early-settlement.store');
Route::get('loan-installment/{emiId}/skip', [MobizErpController::class, 'payroll_skipInstallment'])->name('loan.skip-installment');
Route::post('loan-installment/{emiId}/skip', [MobizErpController::class, 'payroll_skipInstallmentStore'])->name('loan.skip-installment.store');

Route::delete('stock-tacke/{id}', [MobizErpController::class, 'stockTake_destroy'])->name('stock-tacke.destroy');

Route::middleware(['auth'])->group(function () {
    Route::match(['get','post'], '/reports/work-center-batch-cost', [MobizErpController::class, 'workCenterBatchCost_index'])
        ->name('reports.work-center-batch-cost');
  Route::get('/reports/work-center-batch-cost/export', [MobizErpController::class, 'workCenterBatchCost_export'])
    ->name('reports.work-center-batch-cost.export');
  Route::get('/reports/productivity', [MobizErpController::class, 'workCenterBatchCost_productivity'])
    ->name('reports.productivity');
  Route::get('/reports/work-center-production', [MobizErpController::class, 'workCenterBatchCost_production'])
    ->name('reports.work-center-production');
});

Route::get('/overheads/monthly', [MobizErpController::class, 'fohMonthly_create'])->name('overheads.monthly.create');
Route::post('/overheads/monthly', [MobizErpController::class, 'fohMonthly_store'])->name('overheads.monthly.store');
Route::get('/overheads/monthly/index', [MobizErpController::class, 'fohMonthly_index'])->name('overheads.monthly.index');
  Route::get('/{year}/{month}-edit', [MobizErpController::class, 'fohMonthly_edit'])->name('overheads.monthly.edit');
    Route::put('/{year}/{month}/update', [MobizErpController::class, 'fohMonthly_update'])->name('overheads.monthly.update');
    Route::delete('/{year}/{month}/destroy', [MobizErpController::class, 'fohMonthly_destroy'])->name('overheads.monthly.destroy');

    
        Route::get('factory-overheads', [MobizErpController::class, 'foh_index'])->name('factory.overheads.index');
        Route::get('factory-overheads-create', [MobizErpController::class, 'foh_create'])->name('factory.overheads.create');
        Route::post('factory-overheads-store', [MobizErpController::class, 'foh_store'])->name('factory.overheads.store');
        Route::get('factory-overheads-{id}-edit', [MobizErpController::class, 'foh_edit'])->name('factory.overheads.edit');
        Route::put('factory-overheads-{id}-update', [MobizErpController::class, 'foh_update'])->name('factory.overheads.update');
        Route::delete('factory-overheads-{id}-destroy', [MobizErpController::class, 'foh_destroy'])->name('factory.overheads.destroy');
        Route::post('factory-overheads/{id}/restore', [MobizErpController::class, 'foh_restore'])->name('factory.overheads.restore');
         Route::post('factory-overheads/{id}/toggle-status', [MobizErpController::class, 'foh_toggleStatus'])->name('factory.overheads.toggle.status');
// Asset Routes

Route::get('reports/production-cost', [MobizErpController::class, 'prodCostRpt_index'])->name('reports.production-cost');

 Route::get('/signup-requests', [MobizErpController::class, 'custSignup_index'])
        ->name('signup-requests.index');
    Route::get('/signup-requests/{id}', [MobizErpController::class, 'custSignup_show'])
        ->name('signup-requests.show');
    Route::post('/signup-requests/{id}/approve', [MobizErpController::class, 'custSignup_approve'])
        ->name('signup-requests.approve');
    Route::post('/signup-requests/{id}/reject', [MobizErpController::class, 'custSignup_reject'])
        ->name('signup-requests.reject');

        // Indirect Labor Allocation Routes
// (2026-11-16) was Route::resource('indirect-labor-allocations', IndirectLaborAllocationController::class) - explicit routes, only actions that exist
Route::get('indirect-labor-allocations', [MobizErpController::class, 'labourAlloc_index'])->name('indirect-labor-allocations.index');
Route::get('indirect-labor-allocations/create', [MobizErpController::class, 'labourAlloc_create'])->name('indirect-labor-allocations.create');
Route::post('indirect-labor-allocations', [MobizErpController::class, 'labourAlloc_store'])->name('indirect-labor-allocations.store');
Route::get('indirect-labor-allocations/{indirect_labor_allocation}/edit', [MobizErpController::class, 'labourAlloc_edit'])->name('indirect-labor-allocations.edit');
Route::match(['put', 'patch'], 'indirect-labor-allocations/{indirect_labor_allocation}', [MobizErpController::class, 'labourAlloc_update'])->name('indirect-labor-allocations.update');
Route::delete('indirect-labor-allocations/{indirect_labor_allocation}', [MobizErpController::class, 'labourAlloc_destroy'])->name('indirect-labor-allocations.destroy');
Route::get('indirect-labor-edit/{id}', [MobizErpController::class, 'labourAlloc_edit'])
     ->name('indirect-labor-allocations.custom_edit');

Route::get('indirect-labor/getEmployees', [MobizErpController::class, 'labourAlloc_getEmployees'])->name('indirect-labor.getEmployees');
Route::get('/indirect-labor/check-existing', [MobizErpController::class, 'labourAlloc_checkExisting'])->name('indirect-labor.checkExisting');

Route::get('production/cancel', [MobizErpController::class, 'production_cancelIndex'])->name('production.cancel.index');
Route::post('production/cancel/{id}', [MobizErpController::class, 'production_cancel'])->name('production.cancel');
Route::get('production/cancel-pending/{id}', [MobizErpController::class, 'production_cancelPending'])->name('production.cancel.pending');
Route::get('/production-cancel-data', [MobizErpController::class, 'production_cancelAjaxData'])->name('production.cancel.data');


Route::get('pl-builder', [MobizErpController::class, 'plBuilder_index'])->name('pl-builder.index');
Route::get('pl-builder/create', [MobizErpController::class, 'plBuilder_create'])->name('pl-builder.create');
Route::post('pl-builder', [MobizErpController::class, 'plBuilder_store'])->name('pl-builder.store');Route::get('pl-builder/{id}/gl-links', [MobizErpController::class, 'plBuilder_glLinks'])->name('pl-builder.gl-links');
Route::post('pl-builder/{id}/gl-links/store', [MobizErpController::class, 'plBuilder_storeGlLinks'])->name('pl-builder.gl-links.store');
Route::get('pl-builder-{id}-edit', [MobizErpController::class, 'plBuilder_edit'])->name('pl-builder.edit');
Route::put('pl-builder/{id}', [MobizErpController::class, 'plBuilder_update'])->name('pl-builder.update');

// P&L Report Routes
Route::get('/pl-report', [MobizErpController::class, 'plReport_index'])->name('pl.report.index');
Route::post('/pl-report/generate', [MobizErpController::class, 'plReport_generate'])->name('pl.report.generate');
Route::get('/pl-report/export-pdf', [MobizErpController::class, 'plReport_exportPdf'])->name('pl.report.export.pdf');
Route::post('/pl-report/compare-months', [MobizErpController::class, 'plReport_compareMonths'])->name('pl.report.compare');
Route::get('/pl-report/compare', [MobizErpController::class, 'plReport_compareView'])->name('pl.report.compare.view');
Route::get('pl-report/drilldown', [MobizErpController::class, 'plReport_drilldown'])
    ->name('pl.report.drilldown');
Route::get('/pl-report/export-excel', [MobizErpController::class, 'plReport_exportExcel'])->name('pl.report.export.excel');

// Profit & Loss straight from the chart of accounts -- no P&L definition (2026-10-24)
Route::get('profit-loss', [MobizErpController::class, 'profitLoss_index'])->name('profit-loss.index');
Route::get('profit-loss/data', [MobizErpController::class, 'profitLoss_data'])->name('profit-loss.data');
Route::get('profit-loss/split', [MobizErpController::class, 'profitLoss_split'])->name('profit-loss.split');   // (2026-11-25) weekly / monthly / ... comparison
Route::get('profit-loss/ledger/{id}', [MobizErpController::class, 'profitLoss_ledger'])->name('profit-loss.ledger');
Route::get('profit-loss/export-excel', [MobizErpController::class, 'profitLoss_exportExcel'])->name('profit-loss.export.excel');
Route::get('profit-loss/export-pdf', [MobizErpController::class, 'profitLoss_exportPdf'])->name('profit-loss.export.pdf');


Route::get('expense-list-report', [MobizErpController::class, 'warehouse_purchaseExpenseList'])->name('warehouse-purchase.expense-list');

// ---- Purchase Cost Variance Report ----
Route::get('warehouse-purchase/cost-variance-report', [MobizErpController::class, 'warehouse_costVarianceReport'])
    ->name('warehouse-purchase.cost-variance-report');

// ---- Purchase Budget management (Product + Supplier + Period) ----
Route::get('warehouse-purchase/budget', [MobizErpController::class, 'warehouse_budgetIndex'])
    ->name('warehouse-purchase.budget');
Route::get('warehouse-purchase/budget/data', [MobizErpController::class, 'warehouse_budgetData'])
    ->name('warehouse-purchase.budget.data');
Route::get('warehouse-purchase/budget/{id}', [MobizErpController::class, 'warehouse_budgetShow'])
    ->name('warehouse-purchase.budget.show');
Route::post('warehouse-purchase/budget/store', [MobizErpController::class, 'warehouse_budgetStore'])
    ->name('warehouse-purchase.budget.store');
Route::post('warehouse-purchase/budget/{id}/delete', [MobizErpController::class, 'warehouse_budgetDestroy'])
    ->name('warehouse-purchase.budget.delete');
Route::get('warehouse-purchase/budget-suppliers-for-product', [MobizErpController::class, 'warehouse_getSuppliersForProduct'])
    ->name('warehouse-purchase.budget.suppliers-for-product');

Route::middleware('auth')->get('/jobs-{id}-edit', [\App\Http\Controllers\JobInvoicePageController::class, 'create'])->name('jobs.edit');   // (2026-12-05) invoice a job on one page, was job_edit
// (2026-12-05) PUT /jobs/{id} (job_update, classic workspace save) removed

Route::middleware('auth')->get('/jobs/{id}/create-purchase', [\App\Http\Controllers\JobInvoicePageController::class, 'purchase'])->name('jobs.create-purchase');   // (2026-12-05) was job_createPurchase
    
Route::post('/jobs/store-purchase', [MobizErpController::class, 'job_storePurchase'])->name('jobs.store-purchase');


    // (2026-12-05) the classic workspace is gone; the old address (used by notifications) opens the job workspace
    Route::get('/view/edit/job/{id}/', [\App\Http\Controllers\JobWorkController::class, 'legacy'])->name('jobs.edit-details');


Route::get('/print-jobs', [MobizErpController::class, 'production_printJobIndex'])->name('print-jobs.index');
Route::post('/print-jobs/{id}/update-status', [MobizErpController::class, 'production_printJobUpdateStatus'])->name('print-jobs.update-status');
Route::post('/print-jobs/bulk-update', [MobizErpController::class, 'production_printJobBulkUpdate'])->name('print-jobs.bulk-update');
Route::get('/print-jobs-data', [MobizErpController::class, 'production_printJobData'])->name('print-jobs.data');

// (2026-11-16) was Route::resource('trademarks', TrademarkController::class) - explicit routes, only actions that exist
Route::get('trademarks', [MobizErpController::class, 'trademark_index'])->name('trademarks.index');
// (2026-12-05) import a client's existing trademarks from Excel / CSV
Route::middleware('auth')->group(function () {
    Route::get('trademark-import', [\App\Http\Controllers\TrademarkImportController::class, 'form'])->name('trademarks.import');
    Route::get('trademark-import/template', [\App\Http\Controllers\TrademarkImportController::class, 'template'])->name('trademarks.import.template');
    Route::post('trademark-import/preview', [\App\Http\Controllers\TrademarkImportController::class, 'preview'])->name('trademarks.import.preview');
    Route::post('trademark-import/confirm', [\App\Http\Controllers\TrademarkImportController::class, 'confirm'])->name('trademarks.import.confirm');
    Route::post('trademark-import/clear', [\App\Http\Controllers\TrademarkImportController::class, 'clear'])->name('trademarks.import.clear');
});
Route::post('trademarks/{id}/status', [MobizErpController::class, 'trademark_setStatus'])->name('trademarks.status');   // (2026-12-05)
// (2026-12-05) stage 4: trademark documents, renewals, client status link (TrademarkCareController)
Route::middleware('auth')->group(function () {
    Route::post('trademarks/{id}/documents', [\App\Http\Controllers\TrademarkCareController::class, 'docUpload'])->whereNumber('id')->name('trademarks.docs.upload');
    Route::get('trademarks/{id}/documents/{doc}', [\App\Http\Controllers\TrademarkCareController::class, 'docOpen'])->whereNumber('id')->whereNumber('doc')->name('trademarks.docs.open');
    Route::post('trademarks/{id}/documents/{doc}/share', [\App\Http\Controllers\TrademarkCareController::class, 'docUpdate'])->whereNumber('id')->whereNumber('doc')->name('trademarks.docs.share');
    Route::delete('trademarks/{id}/documents/{doc}', [\App\Http\Controllers\TrademarkCareController::class, 'docDelete'])->whereNumber('id')->whereNumber('doc')->name('trademarks.docs.delete');
    Route::get('trademark-renewals', [\App\Http\Controllers\TrademarkCareController::class, 'renewals'])->name('trademarks.renewals');
    Route::post('trademarks/{id}/renewal-quote', [\App\Http\Controllers\TrademarkCareController::class, 'quote'])->whereNumber('id')->name('trademarks.renewal.quote');
    Route::post('trademarks/{id}/remind', [\App\Http\Controllers\TrademarkCareController::class, 'remind'])->whereNumber('id')->name('trademarks.renewal.remind');
    Route::post('trademarks/{id}/renewed', [\App\Http\Controllers\TrademarkCareController::class, 'renewed'])->whereNumber('id')->name('trademarks.renewal.done');
    Route::post('trademark-renewals/fill-dates', [\App\Http\Controllers\TrademarkCareController::class, 'fillDates'])->name('trademarks.renewal.fill');
    Route::get('client-link/{customer}', [\App\Http\Controllers\TrademarkCareController::class, 'linkInfo'])->whereNumber('customer')->name('client-link.info');
    Route::post('client-link/{customer}', [\App\Http\Controllers\TrademarkCareController::class, 'linkToggle'])->whereNumber('customer')->name('client-link.toggle');
});
// the client's status page: no login, the 40-character token is the key
Route::get('client/{token}', [\App\Http\Controllers\TrademarkCareController::class, 'clientPage'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('client.status');
Route::get('client/{token}/doc/{doc}', [\App\Http\Controllers\TrademarkCareController::class, 'clientDoc'])->where('token', '[A-Za-z0-9]{40}')->whereNumber('doc')->middleware('throttle:60,1')->name('client.doc');
// (2026-12-05) proposals: the client opens and answers them from the status page; the email's open-tracking image
Route::get('client/{token}/proposal/{q}', [\App\Http\Controllers\ClientProposalController::class, 'pdf'])->where('token', '[A-Za-z0-9]{40}')->whereNumber('q')->middleware('throttle:30,1')->name('client.proposal');
Route::post('client/{token}/proposal/{q}/answer', [\App\Http\Controllers\ClientProposalController::class, 'answer'])->where('token', '[A-Za-z0-9]{40}')->whereNumber('q')->middleware('throttle:10,1')->name('client.proposal.answer');
Route::get('p/o/{token}.gif', [\App\Http\Controllers\ClientProposalController::class, 'open'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:120,1')->name('proposal.open');
Route::middleware('auth')->post('quotations/{id}/email-proposal', [\App\Http\Controllers\ClientProposalController::class, 'send'])->whereNumber('id')->name('quotations.email-proposal');
Route::get('trademarks/create', [MobizErpController::class, 'trademark_create'])->name('trademarks.create');
Route::post('trademarks', [MobizErpController::class, 'trademark_store'])->name('trademarks.store');
Route::get('trademarks/{trademark}', [MobizErpController::class, 'trademark_show'])->name('trademarks.show');
Route::get('trademarks/{trademark}/edit', [MobizErpController::class, 'trademark_edit'])->name('trademarks.edit');
Route::match(['put', 'patch'], 'trademarks/{trademark}', [MobizErpController::class, 'trademark_update'])->name('trademarks.update');
Route::delete('trademarks/{trademark}', [MobizErpController::class, 'trademark_destroy'])->name('trademarks.destroy');
Route::get('edit-trademark/{id}', [MobizErpController::class, 'trademark_edit'])->name('trademark.edit');
Route::get('/stock-movement-report', [MobizErpController::class, 'stockMoveRpt_page'])->name('stock-movement-report');
Route::get('/stock-movement-report/export', [MobizErpController::class, 'stockMoveRpt_export'])->name('stock-movement-report.export');

Route::get('/quotations/{id}/proposal-pdf', [MobizErpController::class, 'quotation_generateProposalPdf'])
    ->name('quotations.proposal.pdf');
    Route::get('/get-class-description/{id}', [MobizErpController::class, 'quotation_getClassDescription'])
    ->name('get.class.description');

Route::prefix('material-expenses')->group(function () {
    // Main CRUD routes
    Route::get('/', [MobizErpController::class, 'matExp_index'])->name('material-expenses.index');
    Route::get('/create', [MobizErpController::class, 'matExp_create'])->name('material-expenses.create');
    Route::post('/', [MobizErpController::class, 'matExp_store'])->name('material-expenses.store');
    Route::get('/{material_expense}', [MobizErpController::class, 'matExp_show'])->name('material-expenses.show');
    Route::get('edit/{material_expense}', [MobizErpController::class, 'matExp_edit'])->name('material-expenses.edit');
    Route::put('/{material_expense}', [MobizErpController::class, 'matExp_update'])->name('material-expenses.update');
    Route::delete('/{material_expense}', [MobizErpController::class, 'matExp_destroy'])->name('material-expenses.destroy');
    
    Route::post('/{material_expense}/confirm', [MobizErpController::class, 'matExp_confirm'])->name('material-expenses.confirm');
    Route::post('/{material_expense}/cancel', [MobizErpController::class, 'matExp_cancel'])->name('material-expenses.cancel');
    Route::get('/get-product-rate/{productId}', [MobizErpController::class, 'matExp_getProductRate'])->name('material-expenses.get-product-rate');
    Route::get('/audit-log/{id}', [MobizErpController::class, 'matExp_auditLog'])->name('material-expenses.audit-log');
});
// routes/web.php
Route::get('/customers/{customer}/trademarks', [MobizErpController::class, 'quotation_trademarks'])
     ->name('customers.trademarks');

     Route::get('/vat/summary', [MobizErpController::class, 'vatReport_summary']);
Route::get('/vat/sales-details', [MobizErpController::class, 'vatReport_salesDetails']);
Route::get('/vat/purchase-details', [MobizErpController::class, 'vatReport_purchaseDetails']);
Route::get('/vat/doc-lines', [MobizErpController::class, 'vatReport_docLines'])->name('vat.doc-lines');   // (2026-11-15) drill-down
Route::get('/vat/summary/export', [MobizErpController::class, 'vatReport_exportSummary'])->name('vat.summary.export');
// VAT returns (2026-11-04): filing and payment to the tax authority
// Expense accrual vouchers (2026-11-06): expenses owed without a supplier
Route::get('/expense-accrual', [MobizErpController::class, 'expenseAccrual_index'])->name('expense-accrual.index');
Route::get('/expense-accrual/create', [MobizErpController::class, 'expenseAccrual_create'])->name('expense-accrual.create');
Route::post('/expense-accrual', [MobizErpController::class, 'expenseAccrual_store'])->name('expense-accrual.store');
Route::post('/expense-accrual/pay', [MobizErpController::class, 'expenseAccrual_settleMany'])->name('expense-accrual.settle-many');
Route::get('/expense-accrual/{id}', [MobizErpController::class, 'expenseAccrual_show'])->whereNumber('id')->name('expense-accrual.show');
Route::get('/expense-accrual/{id}/print', [MobizErpController::class, 'expenseAccrual_print'])->whereNumber('id')->name('expense-accrual.print');
Route::post('/expense-accrual/{id}/settle', [MobizErpController::class, 'expenseAccrual_settle'])->whereNumber('id')->name('expense-accrual.settle');
Route::post('/expense-accrual/{id}/settlement/{settlementId}/reverse', [MobizErpController::class, 'expenseAccrual_reverseSettlement'])->whereNumber('id')->name('expense-accrual.settlement.reverse');
Route::post('/expense-accrual/{id}/cancel', [MobizErpController::class, 'expenseAccrual_cancel'])->whereNumber('id')->name('expense-accrual.cancel');

Route::get('/vat-returns', [MobizErpController::class, 'vatReturn_index'])->name('vat-returns.index');
Route::post('/vat-alert/snooze', [MobizErpController::class, 'vatAlert_snooze'])->name('vat-alert.snooze');   // (2026-11-18) filing reminder
Route::post('/vat-returns/settings', [MobizErpController::class, 'vatReturn_saveSettings'])->name('vat-returns.settings');
Route::post('/vat-returns', [MobizErpController::class, 'vatReturn_store'])->name('vat-returns.store');
Route::get('/vat-returns/{id}', [MobizErpController::class, 'vatReturn_show'])->name('vat-returns.show');
Route::get('/vat-returns/{id}/lines', [MobizErpController::class, 'vatReturn_lines'])->name('vat-returns.lines');   // (2026-11-18) drill-down
Route::get('/vat-returns/{id}/summary', [MobizErpController::class, 'vatReturn_summaryExport'])->name('vat-returns.summary');   // (2026-11-25) summary Excel / PDF for the admin before filing
Route::post('/vat-returns/{id}/update', [MobizErpController::class, 'vatReturn_update'])->name('vat-returns.update');
Route::post('/vat-returns/{id}/file', [MobizErpController::class, 'vatReturn_file'])->name('vat-returns.file');
Route::post('/vat-returns/{id}/unfile', [MobizErpController::class, 'vatReturn_unfile'])->name('vat-returns.unfile');
Route::post('/vat-returns/{id}/pay', [MobizErpController::class, 'vatReturn_pay'])->name('vat-returns.pay');
Route::post('/vat-returns/{id}/payments/{paymentId}/reverse', [MobizErpController::class, 'vatReturn_reversePayment'])->name('vat-returns.payment.reverse');
Route::post('/vat-returns/{id}/delete', [MobizErpController::class, 'vatReturn_destroy'])->name('vat-returns.destroy');
// UAE corporate tax returns (2026-11-04)
Route::get('/ct-returns', [MobizErpController::class, 'ctReturn_index'])->name('ct-returns.index');
Route::post('/ct-returns/settings', [MobizErpController::class, 'ctReturn_saveSettings'])->name('ct-returns.settings');
Route::post('/ct-returns', [MobizErpController::class, 'ctReturn_store'])->name('ct-returns.store');
Route::get('/ct-returns/{id}', [MobizErpController::class, 'ctReturn_show'])->name('ct-returns.show');
Route::post('/ct-returns/{id}/update', [MobizErpController::class, 'ctReturn_update'])->name('ct-returns.update');
Route::post('/ct-returns/{id}/file', [MobizErpController::class, 'ctReturn_file'])->name('ct-returns.file');
Route::post('/ct-returns/{id}/unfile', [MobizErpController::class, 'ctReturn_unfile'])->name('ct-returns.unfile');
Route::post('/ct-returns/{id}/pay', [MobizErpController::class, 'ctReturn_pay'])->name('ct-returns.pay');
Route::post('/ct-returns/{id}/payments/{paymentId}/reverse', [MobizErpController::class, 'ctReturn_reversePayment'])->name('ct-returns.payment.reverse');
Route::post('/ct-returns/{id}/delete', [MobizErpController::class, 'ctReturn_destroy'])->name('ct-returns.destroy');

Route::get('country', [\App\Http\Controllers\GeoController::class, 'index'])->name('country.index');   // (2026-12-07) countries with their emirates

Route::get('country/create', [MobizErpController::class, 'country_create'])->name('country.create');

Route::post('country', [MobizErpController::class, 'country_store'])->name('country.store');

Route::get('edit-country-{country}/', [MobizErpController::class, 'country_edit'])->name('country.edit');

Route::put('country/{country}', [MobizErpController::class, 'country_update'])->name('country.update');

Route::delete('country/{country}', [MobizErpController::class, 'country_destroy'])->name('country.destroy');
Route::get('country-requirements', [MobizErpController::class, 'country_requirementsIndex'])->name('country.requirements.index');
Route::get('country-requirements/{country}/edit', [MobizErpController::class, 'country_requirementsEdit'])->name('country.requirements.edit');
Route::put('country-requirements/{country}', [MobizErpController::class, 'country_requirementsUpdate'])->name('country.requirements.update');

Route::get('/quotations/print/{id}', [MobizErpController::class, 'quotation_print_quotation'])->name('quotations.print');

// (2026-12-07) emirates / provinces live under their country (Countries page); the old Province pages open it
Route::get('province', [\App\Http\Controllers\GeoController::class, 'legacyProvince'])->name('province.index');
Route::get('province/create', [\App\Http\Controllers\GeoController::class, 'legacyProvince'])->name('province.create');
Route::get('edit-province-{province}/', [\App\Http\Controllers\GeoController::class, 'legacyProvince'])->name('province.edit');
Route::post('country/{country}/provinces', [\App\Http\Controllers\GeoController::class, 'addProvince'])->whereNumber('country')->name('country.provinces.add');
Route::post('province/{id}/rename', [\App\Http\Controllers\GeoController::class, 'renameProvince'])->whereNumber('id')->name('province.rename');
Route::post('province/{id}/delete', [\App\Http\Controllers\GeoController::class, 'deleteProvince'])->whereNumber('id')->name('province.delete');

Route::middleware(['auth'])->group(function () {
    // merged into MobizErpController as dashboard_settings_* (2026-10-29)
    Route::get('user/{id}/dashboard-settings', [MobizErpController::class, 'dashboard_settings_index'])
        ->name('user.dashboard.settings');
    
    Route::post('user/{id}/dashboard-settings', [MobizErpController::class, 'dashboard_settings_store'])
        ->name('user.dashboard.settings.store');
});
// In routes/web.php
Route::middleware(['auth'])->group(function () {
    // Material Costs Routes
    Route::get('material-costs/datatable', [MobizErpController::class, 'production_materialCostDatatable'])->name('material-costs.datatable');
    // was Route::resource('material-costs', ...)->except(['show']); index/create/store/update/destroy
    // are defined below, only the resource's edit URL needs its own line.
    Route::get('material-costs/{material_cost}/edit', [MobizErpController::class, 'production_materialCostEdit'])->name('material-costs.edit');

    Route::get('/material-costs', [MobizErpController::class, 'production_materialCostIndex'])->name('material-costs.index');
    Route::get('/material-costs/create', [MobizErpController::class, 'production_materialCostCreate'])->name('material-costs.create');
    Route::post('/material-costs', [MobizErpController::class, 'production_materialCostStore'])->name('material-costs.store');
    Route::get('/material-costs-edit/{materialCost}', [MobizErpController::class, 'production_materialCostEdit'])->name('material-cost.edit');
    Route::put('/material-costs/{materialCost}', [MobizErpController::class, 'production_materialCostUpdate'])->name('material-cost.update');
    Route::delete('/material-costs/{materialCost}', [MobizErpController::class, 'production_materialCostDestroy'])->name('material-cost.destroy');
    Route::get('material-costs/export', [MobizErpController::class, 'production_materialCostExport'])->name('material-costs.export');
});
Route::middleware(['auth'])->group(function () {
        Route::prefix('activity-groups')->name('activity-groups.')->group(function () {
        Route::get('/', [\App\Http\Controllers\JobSetupController::class, 'groups'])->name('index');   // (2026-12-05) was activityGroup_index
        Route::get('/create', [MobizErpController::class, 'activityGroup_create'])->name('create');
        Route::post('/', [MobizErpController::class, 'activityGroup_store'])->name('store');
        Route::get('edit-{id}', [MobizErpController::class, 'activityGroup_edit'])->name('edit');
        Route::put('/{id}', [MobizErpController::class, 'activityGroup_update'])->name('update');
        Route::delete('/{id}', [MobizErpController::class, 'activityGroup_destroy'])->name('destroy');
      
    });});

Route::get('/ajax/customers', [MobizErpController::class, 'production_getCustomers'])
    ->name('ajax.customers');
    // (2026-11-16) was Route::resource('production-machines', ProductionMachineController::class) - explicit routes, only actions that exist
    Route::get('production-machines', [MobizErpController::class, 'prodMachine_index'])->middleware('auth')->name('production-machines.index');
    Route::get('production-machines/create', [MobizErpController::class, 'prodMachine_create'])->middleware('auth')->name('production-machines.create');
    Route::post('production-machines', [MobizErpController::class, 'prodMachine_store'])->middleware('auth')->name('production-machines.store');
    Route::get('production-machines/{production_machine}', [MobizErpController::class, 'prodMachine_show'])->middleware('auth')->name('production-machines.show');
    Route::get('production-machines/{production_machine}/edit', [MobizErpController::class, 'prodMachine_edit'])->middleware('auth')->name('production-machines.edit');
    Route::match(['put', 'patch'], 'production-machines/{production_machine}', [MobizErpController::class, 'prodMachine_update'])->middleware('auth')->name('production-machines.update');
    Route::delete('production-machines/{production_machine}', [MobizErpController::class, 'prodMachine_destroy'])->middleware('auth')->name('production-machines.destroy');

Route::get('/quality-control', [MobizErpController::class, 'production_qcIndex'])->name('quality-control.index');
Route::get('/quality-control/create', [MobizErpController::class, 'production_qcCreate'])->name('quality-control.create');
Route::post('/quality-control/store', [MobizErpController::class, 'production_qcStore'])->name('quality-control.store');
    // NOTE: must be registered BEFORE quality-control/{id} below - that's a
    // wildcard and would otherwise swallow /quality-control/datatable
    // (treating "datatable" as $id), same class of bug already called out
    // for invoice/approvals vs invoice/{id} elsewhere in this file.
    Route::get('quality-control/datatable', [MobizErpController::class, 'production_qcDatatable'])
    ->name('quality-control.datatable');

    // QC dashboard + batch traceability (QualityControlController). Kept
    // above quality-control/{id} with the other fixed paths, and on their own
    // prefixes so no {id} wildcard can swallow them.
    Route::get('qc-dashboard', [MobizErpController::class, 'production_qcDashboard'])->name('qc.dashboard');
    // QC daily sheets (finished product inspection / sample retention) — fill per production of a date, then print
    Route::get('qc-daily', [MobizErpController::class, 'production_qcDailyIndex'])->name('qc.daily');
    Route::post('qc-daily', [MobizErpController::class, 'production_qcDailySave'])->name('qc.daily.save');
    Route::get('qc-daily/print', [MobizErpController::class, 'production_qcDailyPrint'])->name('qc.daily.print');
    Route::get('qc-daily/list', [MobizErpController::class, 'production_qcDailyList'])->name('qc.daily.list');
    Route::get('qc-dashboard/drill', [MobizErpController::class, 'production_qcDashboardDrill'])->name('qc.dashboard.drill');
    Route::get('batch-trace', [MobizErpController::class, 'production_batchTrace'])->name('qc.batch-trace');
    Route::get('batch-trace/data', [MobizErpController::class, 'production_batchTraceData'])->name('qc.batch-trace.data');
    Route::get('batch-trace/search', [MobizErpController::class, 'production_batchSearch'])->name('qc.batch-search');

    // Product recall (mock & actual) — form OS/FSMS/F25 (QualityControlController).
    // Fixed paths first; {id} routes are numeric-only so nothing else can match them.
    Route::get('recalls', [MobizErpController::class, 'production_recallIndex'])->name('qc.recall.index');
    Route::get('recalls/create', [MobizErpController::class, 'production_recallCreate'])->name('qc.recall.create');
    Route::get('recalls/preview', [MobizErpController::class, 'production_recallPreview'])->name('qc.recall.preview');
    Route::post('recalls', [MobizErpController::class, 'production_recallStore'])->name('qc.recall.store');
    Route::get('recalls/{id}', [MobizErpController::class, 'production_recallShow'])->whereNumber('id')->name('qc.recall.show');
    Route::post('recalls/{id}', [MobizErpController::class, 'production_recallUpdate'])->whereNumber('id')->name('qc.recall.update');
    Route::post('recalls/{id}/lines', [MobizErpController::class, 'production_recallLinesSave'])->whereNumber('id')->name('qc.recall.lines');
    Route::post('recalls/{id}/refresh', [MobizErpController::class, 'production_recallRefresh'])->whereNumber('id')->name('qc.recall.refresh');
    Route::post('recalls/{id}/submit', [MobizErpController::class, 'production_recallSubmit'])->whereNumber('id')->name('qc.recall.submit');
    Route::post('recalls/{id}/reopen', [MobizErpController::class, 'production_recallReopen'])->whereNumber('id')->name('qc.recall.reopen');
    Route::get('recalls/{id}/print', [MobizErpController::class, 'production_recallPrint'])->whereNumber('id')->name('qc.recall.print');
    // QC form documents: form number / revision / effective date per form and location (2026-11-13)
    Route::get('qc-forms', [MobizErpController::class, 'production_formDocsIndex'])->name('qc.forms');
    Route::post('qc-forms', [MobizErpController::class, 'production_formDocsSave'])->name('qc.forms.save');
    Route::post('qc-forms/{id}/delete', [MobizErpController::class, 'production_formDocsDelete'])->whereNumber('id')->name('qc.forms.delete');
    Route::get('quality-control/{id}', [MobizErpController::class, 'production_qcShow'])->whereNumber('id')->name('quality-control.show');
    // (2026-11-14) edit / update under /quality-control - they were at the bare /{id}/edit and /{id},
    // which other modules also use, so the wrong route could answer
    Route::get('quality-control/{id}/edit', [MobizErpController::class, 'production_qcEdit'])->whereNumber('id')->name('quality-control.edit');
    Route::put('quality-control/{id}', [MobizErpController::class, 'production_qcUpdate'])->whereNumber('id')->name('quality-control.update');
    Route::get('quality-control/print/{id}', [MobizErpController::class, 'production_qcPrint'])
    ->name('quality-control.print');

Route::get('qc-parameter-types', [MobizErpController::class, 'qcParamType_index'])->name('qc-parameter-types.index');
Route::get('qc-parameter-types/create', [MobizErpController::class, 'qcParamType_create'])->name('qc-parameter-types.create');
Route::post('qc-parameter-types/store', [MobizErpController::class, 'qcParamType_store'])->name('qc-parameter-types.store');
Route::get('qc-parameter-types/edit/{id}', [MobizErpController::class, 'qcParamType_edit'])->name('qc-parameter-types.edit');
Route::post('qc-parameter-types/update', [MobizErpController::class, 'qcParamType_update'])->name('qc-parameter-types.updates');
Route::post('qc-parameter-types/delete/{id}', [MobizErpController::class, 'qcParamType_delete'])->name('qc-parameter-types.delete');

Route::get('/soa-report/journal-reference', [MobizErpController::class, 'soa_getJournalReference'])->name('soa-report.journal-reference');

Route::get('multi-employee-payment/create', [MobizErpController::class, 'empPayment_createMultiEmployee'])->name('multi-employee-payment.create');
Route::post('multi-employee-payment/store', [MobizErpController::class, 'empPayment_storeMultiEmployee'])->name('multi-employee-payment.store');

Route::get('get-all-employee-invoices', [MobizErpController::class, 'empPayment_getAllEmployeeInvoices'])->name('get.all.employee.invoices');

Route::get('card-reconciliation/create', [MobizErpController::class, 'cardReco_create'])->name('card-reconciliation.create');
Route::post('card-reconciliation/store', [MobizErpController::class, 'cardReco_store'])->name('card-reconciliation.store');
Route::get('card-reconciliation',  [MobizErpController::class, 'cardReco_index'])->name('card-reconciliation.index');
   Route::get('card-reconciliation/{id}', [MobizErpController::class, 'cardReco_show'])->name('card-reconciliation.show');
Route::post('card-reconciliation/{id}/reverse', [MobizErpController::class, 'cardReco_reversal'])
    ->name('card-reconciliation.reverse');
Route::get('card-reconciliation/{id}/audit-logs', [MobizErpController::class, 'cardReco_getAuditLogs'])
    ->name('card-reconciliation.audit-logs');
Route::get('card-reconciliation/{id}/check-reversal', [MobizErpController::class, 'cardReco_checkReversal'])->name('card-reconciliation.check-reversal');

// card-reconciliation/{id} show was listed twice here; the duplicate was removed (2026-10-23).

// MERGE 2026-10-15: PurchaseGrnController::checkProductQCRequired() does not exist, so this route always failed. Restore once the method is written.
// Route::get('/check-product-qc-required', [WarehouseController::class, 'checkProductQCRequired'])
//    ->name('check.product-qc-required');
    
Route::get('/check-qc-approval', [MobizErpController::class, 'warehouse_grnCheckQCApproval'])->name('check-qc-approval');
    Route::get('/production-plan', [MobizErpController::class, 'production_productionPlanIndex'])->name('production-plan.index');
    // (2026-12-12) production planner: schedule board, what-if, priorities / pins, settings, history, shareable report
    Route::get('/production-plan/board', [MobizErpController::class, 'productionPlanner_boardJson'])->name('production-plan.board');
    Route::post('/production-plan/preview', [MobizErpController::class, 'productionPlanner_preview'])->name('production-plan.preview');
    Route::post('/production-plan/order/{id}', [MobizErpController::class, 'productionPlanner_updateOrder'])->whereNumber('id')->name('production-plan.order');
    Route::get('/production-plan/order/{id}/history', [MobizErpController::class, 'productionPlanner_orderHistory'])->whereNumber('id')->name('production-plan.order-history');
    Route::post('/production-plan/save', [MobizErpController::class, 'productionPlanner_save'])->name('production-plan.save');
    Route::post('/production-plan/settings', [MobizErpController::class, 'productionPlanner_settings'])->name('production-plan.settings');
    Route::get('/production-plan/history', [MobizErpController::class, 'productionPlanner_history'])->name('production-plan.history');
    Route::get('/production-plan/report', [MobizErpController::class, 'productionPlanner_report'])->name('production-plan.report');
    Route::post('/production-plan/report/share', [MobizErpController::class, 'productionPlanner_reportShare'])->name('production-plan.report.share');
    Route::get('/production-plan/create', [MobizErpController::class, 'production_productionPlanCreate'])->name('production-plan.create');
    Route::post('/production-plan/generate', [MobizErpController::class, 'production_productionPlanGenerate'])->name('production-plan.generate');
    Route::get('/production-plan/details/{id}', [MobizErpController::class, 'production_productionPlanDetails'])->name('production-plan.details');

// (2026-11-16) was Route::resource('payment-channels', PaymentChannelController::class) - explicit routes, only actions that exist
Route::get('payment-channels', [MobizErpController::class, 'payChannel_index'])->name('payment-channels.index');
Route::get('payment-channels/create', [MobizErpController::class, 'payChannel_create'])->name('payment-channels.create');
Route::post('payment-channels', [MobizErpController::class, 'payChannel_store'])->name('payment-channels.store');
Route::get('payment-channels/{payment_channel}', [MobizErpController::class, 'payChannel_show'])->name('payment-channels.show');
Route::get('payment-channels/{payment_channel}/edit', [MobizErpController::class, 'payChannel_edit'])->name('payment-channels.edit');
Route::match(['put', 'patch'], 'payment-channels/{payment_channel}', [MobizErpController::class, 'payChannel_update'])->name('payment-channels.update');
Route::delete('payment-channels/{payment_channel}', [MobizErpController::class, 'payChannel_destroy'])->name('payment-channels.destroy');
// routes/web.php


// Route::prefix('bank-reconciliation')->name('reconciliation.')->group(function () {
//     Route::get('/', [MobizErpController::class, 'bankReco_index'])->name('index');
//     Route::get('/create', [MobizErpController::class, 'bankReco_create'])->name('create');
//     Route::post('/', [MobizErpController::class, 'bankReco_store'])->name('store');
//     Route::get('/{id}/edit', [MobizErpController::class, 'bankReco_edit'])->name('edit');
//     Route::get('/{id}/advanced', [MobizErpController::class, 'bankReco_advanced'])->name('advanced');
//     Route::post('/resuggest', [MobizErpController::class, 'bankReco_resuggestLine'])->name('resuggest');
//     Route::get('/{id}/show', [MobizErpController::class, 'bankReco_show'])->name('show');
//     Route::post('/{id}/upload', [MobizErpController::class, 'bankReco_uploadStatement'])->name('upload');
//     Route::post('/{id}/complete', [MobizErpController::class, 'bankReco_complete'])->name('complete');
//     Route::delete('/{id}', [MobizErpController::class, 'bankReco_destroy'])->name('destroy');
//     Route::get('/{id}/reconciliation-report', [MobizErpController::class, 'bankReco_reconciliationReport'])->name('reconciliation-report');
// });

Route::prefix('bank-reconciliation')->name('reconciliation.')->group(function () {
    Route::get('/',                           [MobizErpController::class, 'bankReco_index'])->name('index');
    Route::get('/create',                     [MobizErpController::class, 'bankReco_create'])->name('create');
    Route::post('/',                          [MobizErpController::class, 'bankReco_store'])->name('store');
    Route::get('/{id}/edit',                  [MobizErpController::class, 'bankReco_edit'])->name('edit');
    Route::get('/{id}/advanced',              [MobizErpController::class, 'bankReco_advanced'])->name('advanced');
    Route::post('/resuggest',                 [MobizErpController::class, 'bankReco_resuggestLine'])->name('resuggest');
    Route::get('/{id}/show',                  [MobizErpController::class, 'bankReco_show'])->name('show');
    Route::post('/{id}/upload',               [MobizErpController::class, 'bankReco_uploadStatement'])->name('upload');
    // Route::post('/{id}/complete',             [MobizErpController::class, 'bankReco_complete'])->name('complete');
    Route::delete('/{id}',                    [MobizErpController::class, 'bankReco_destroy'])->name('destroy');
    Route::get('/{id}/reconciliation-report', [MobizErpController::class, 'bankReco_reconciliationReport'])->name('reconciliation-report');
    Route::post('/match-ajax',                [MobizErpController::class, 'bankReco_matchAjax'])->name('match.ajax');
    Route::post('/unmatch-ajax',              [MobizErpController::class, 'bankReco_unmatchAjax'])->name('unmatch.ajax');
    Route::post('/accept-all-suggestions/{sessionId}', [MobizErpController::class, 'bankReco_acceptAllSuggestions'])->name('accept-all-suggestions');
});

Route::post('/reconciliation/auto-match/{session}', [MobizErpController::class, 'bankReco_autoMatchRemaining'])->name('reconciliation.auto-match');
Route::post('/reconciliation/bank-only',             [MobizErpController::class, 'bankReco_bankOnlyMatch'])->name('reconciliation.bank.only');
Route::get('reconciliation/report',                  [MobizErpController::class, 'bankReco_report'])->name('reconciliation.report');
Route::get('reconciliation/export-report',           [MobizErpController::class, 'bankReco_exportReport'])->name('reconciliation.export-report');


Route::post('/reconciliation/complete/{id}', [MobizErpController::class, 'bankReco_complete'])->name('reconciliation.complete');

// Route::get('allocation-advance-payment', [MobizErpController::class,'advance_payment_page']);
// Route::post('advance-payment-store', [MobizErpController::class,'advance_payment_store']);
    Route::get('/vansale/print-aieque/{id}', [MobizErpController::class, 'vanSaleReport_aieque_print_logo'])->name('vansale.print.store15');
Route::get('advance-receipt-allocation', [MobizErpController::class, 'advance_collection_new_filter'])->name('advance-collection-new.filter');
Route::post('advance-collection-new-store', [MobizErpController::class, 'advance_collection_new_store'])->name('advance-collection-new.store');
Route::post('credit-allocation/{voucher}/undo', [MobizErpController::class, 'ca_undo'])->name('credit-allocation.undo');
// Supplier credit allocation (2026-11-14): supplier credit notes / purchase returns against bills, without a payment
Route::get('supplier-allocation', [MobizErpController::class, 'sca_index'])->name('supplier-allocation.index');
Route::post('supplier-allocation', [MobizErpController::class, 'sca_store'])->name('supplier-allocation.store');
Route::get('supplier-allocation/open/{supplierId}', [MobizErpController::class, 'sca_open'])->whereNumber('supplierId')->name('supplier-allocation.open');
Route::post('supplier-allocation/{voucher}/undo', [MobizErpController::class, 'sca_undo'])->name('supplier-allocation.undo');


Route::get('accounts-payment-advance-allocation', [MobizErpController::class, 'payments_advanceAllocation'])->name('accounts-payment.advance-allocation');
Route::post('accounts-payment/store-advance-allocation', [MobizErpController::class, 'payments_storeAdvanceAllocation'])->name('accounts-payment.store-advance-allocation');
Route::get('accounts-payment/get-advance-payments', [MobizErpController::class, 'payments_getAdvancePayments']);
// Route::get('/fix-stock-records', [MaterialExpenseController::class, 'fixStockRecords'])->name('fix-stock-records'); // removed 2026-11-11: fixStockRecords() never existed in MaterialExpenseController -- route was already broken
Route::get('bank-charge', [MobizErpController::class, 'bankCharge_index'])->name('bank-charge.index');
Route::get('bank-charge-create', [MobizErpController::class, 'bankCharge_create'])->name('bank-charge.create');
Route::post('/bank-charges/store', [MobizErpController::class, 'bankCharge_store'])->name('bank-charges.store');

Route::get('/production-summary', [MobizErpController::class, 'production_productionSummary'])->name('production.summary');
    

// Route::get('/sales-margin', [SalesMarginReportController::class, 'index'])    ->name('sales-margin.index');    
// Route::get('/sales-margin/chart-data', [SalesMarginReportController::class, 'getChartData'])    ->name('sales-margin.chart');
// Route::get('reports/sales-margin/export', [SalesMarginReportController::class, 'export'])->name('sales-margin.export');
Route::get('/sales-margin', [MobizErpController::class, 'production_salesMarginIndex'])
    ->name('sales-margin.index');
Route::get('/sales-margin/split', [MobizErpController::class, 'production_salesMarginSplit'])
    ->name('sales-margin.split');   // (2026-11-28) period comparison

// AJAX: kick off the background export job. Returns {job_id} immediately.
Route::post('/sales-margin/export', [MobizErpController::class, 'production_salesMarginExport'])
    ->name('sales-margin.export');

// AJAX: poll this every 2-3s with the job_id returned above.
Route::get('/sales-margin/export/status/{jobId}', [MobizErpController::class, 'production_salesMarginExportStatus'])
    ->name('sales-margin.export.status');

// Regular browser navigation once status = done (triggers a file download).
Route::get('/sales-margin/export/download/{jobId}', [MobizErpController::class, 'production_salesMarginExportDownload'])
    ->name('sales-margin.export.download');



Route::get('/minimum-selling-price', [MobizErpController::class, 'minSellRpt_index'])
    ->name('minimum-selling-price.index');
 
Route::patch('/minimum-selling-price/{product}/standard-margin', [MobizErpController::class, 'minSellRpt_updateStandardMargin'])
    ->name('minimum-selling-price.standard-margin.update');
 
Route::get('/minimum-selling-price/export', [MobizErpController::class, 'minSellRpt_exportExcel'])
    ->name('minimum-selling-price.export');

    // routes/web.php
Route::middleware(['auth'])->group(function () {
    // HR Notification Routes (Admin/HR only)
    Route::prefix('hr-notifications')->name('hr-notifications.')->group(function () {
        Route::get('/', [MobizErpController::class, 'hrNotif_index'])->name('index');
        Route::get('/create', [MobizErpController::class, 'hrNotif_create'])->name('create');
        Route::post('/', [MobizErpController::class, 'hrNotif_store'])->name('store');
        Route::get('/{notificationId}/attachment', [MobizErpController::class, 'hrNotif_downloadAttachment'])->whereNumber('notificationId')->name('attachment'); // (2026-11-16) for the show page
        Route::get('/{hrNotification}', [MobizErpController::class, 'hrNotif_show'])->name('show');
        Route::delete('/{hrNotification}', [MobizErpController::class, 'hrNotif_destroy'])->name('destroy');
    });

  
});


// routes/web.php

Route::middleware(['auth'])->group(function () {
    // Unified notification routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [MobizErpController::class, 'unifiedNotif_getUserNotifications']);
        Route::get('/unread-count', [MobizErpController::class, 'unifiedNotif_getUnreadCount']);
        Route::post('/mark-all-read', [MobizErpController::class, 'unifiedNotif_markAllAsRead'])->name('mark-all-read');
        Route::post('/clear-all', [MobizErpController::class, 'unifiedNotif_clearAll'])->name('clear-all');
        Route::delete('/{id}', [MobizErpController::class, 'unifiedNotif_destroy'])->name('destroy');
        Route::post('/{id}/read', [MobizErpController::class, 'unifiedNotif_markAsRead'])->name('mark-read');
           Route::get('/{id}/download-attachment', [MobizErpController::class, 'unifiedNotif_downloadAttachment'])->name('download-attachment');
        // Attachment routes
        Route::get('/download/{notificationId}', [MobizErpController::class, 'unifiedNotif_downloadAttachment'])->name('download');
         Route::get('/notifications/{id}/download-attachment', [MobizErpController::class, 'unifiedNotif_downloadAttachment'])
        ->name('notifications.download-attachment');
});
    });
        Route::get('notification-index', [MobizErpController::class, 'notif_notification_index'])->name('notification.index');

Route::get('/quotations/{id}/groups', [MobizErpController::class, 'quotation_getQuotationGroups'])->name('quotations.groups');
// (2026-11-16) was Route::resource('financial-years', FinancialYearController::class) - explicit routes, only actions that exist
Route::get('financial-years', [MobizErpController::class, 'finYear_index'])->name('financial-years.index');
Route::get('financial-years/create', [MobizErpController::class, 'finYear_create'])->name('financial-years.create');
Route::post('financial-years', [MobizErpController::class, 'finYear_store'])->name('financial-years.store');
Route::get('financial-years/{financial_year}/edit', [MobizErpController::class, 'finYear_edit'])->name('financial-years.edit');
Route::match(['put', 'patch'], 'financial-years/{financial_year}', [MobizErpController::class, 'finYear_update'])->name('financial-years.update');
Route::delete('financial-years/{financial_year}', [MobizErpController::class, 'finYear_destroy'])->name('financial-years.destroy');
Route::post('financial-years/{id}/close', [MobizErpController::class, 'finYear_close'])->name('financial-years.close');

    // Posting Web receipt

    // Posting App receipt

// Route::resource('opening-pdc', OpeningPDCController::class);

// Route::post('opening-pdc/preview', [MobizErpController::class, 'custOpenPdc_preview'])
//     ->name('opening-pdc.preview');

// Route::post('opening-pdc/import-confirm', [MobizErpController::class, 'custOpenPdc_importConfirm'])
//     ->name('opening-pdc.importConfirm');

// ✅ Custom routes FIRST
Route::post('opening-pdc/preview', [MobizErpController::class, 'custOpenPdc_preview'])
    ->name('opening-pdc.preview');

Route::post('opening-pdc/import-confirm', [MobizErpController::class, 'custOpenPdc_importConfirm'])
    ->name('opening-pdc.importConfirm');

// ✅ Resource route AFTER
// (2026-11-16) was Route::resource('opening-pdc-customer', OpeningPDCController::class) - explicit routes, only actions that exist
Route::get('opening-pdc-customer', [MobizErpController::class, 'custOpenPdc_index'])->name('opening-pdc-customer.index');
Route::get('opening-pdc-customer/create', [MobizErpController::class, 'custOpenPdc_create'])->name('opening-pdc-customer.create');
Route::post('opening-pdc-customer', [MobizErpController::class, 'custOpenPdc_store'])->name('opening-pdc-customer.store');
Route::get('opening-pdc-customer/{opening_pdc_customer}/edit', [MobizErpController::class, 'custOpenPdc_edit'])->name('opening-pdc-customer.edit');
Route::match(['put', 'patch'], 'opening-pdc-customer/{opening_pdc_customer}', [MobizErpController::class, 'custOpenPdc_update'])->name('opening-pdc-customer.update');
Route::delete('opening-pdc-customer/{opening_pdc_customer}', [MobizErpController::class, 'custOpenPdc_destroy'])->name('opening-pdc-customer.destroy');

// (2026-11-16) was Route::resource('role', RolController::class) - explicit routes, only actions that exist
Route::get('role', [MobizErpController::class, 'role_index'])->name('role.index');
Route::get('role/create', [MobizErpController::class, 'role_create'])->name('role.create');
Route::post('role', [MobizErpController::class, 'role_store'])->name('role.store');
Route::get('role/{role}', [MobizErpController::class, 'role_show'])->name('role.show');
Route::get('role/{role}/edit', [MobizErpController::class, 'role_edit'])->name('role.edit');
Route::match(['put', 'patch'], 'role/{role}', [MobizErpController::class, 'role_update'])->name('role.update');
Route::delete('role/{role}', [MobizErpController::class, 'role_destroy'])->name('role.destroy');
Route::get('/quotations/{id}/audit-logs', [MobizErpController::class, 'quotation_auditLogs'])
    ->name('quotations.audit.logs');

    Route::get('/bulding', [MobizErpController::class, 'building_index'])->name('bulding.index');
Route::get('/bulding/create', [MobizErpController::class, 'building_create'])->name('bulding.create');
Route::post('/bulding/store', [MobizErpController::class, 'building_store'])->name('bulding.store');
Route::get('/bulding/{id}/edit', [MobizErpController::class, 'building_edit'])->name('bulding.edit');
Route::put('/bulding/{id}', [MobizErpController::class, 'building_update'])->name('bulding.update');
Route::delete('/bulding/{id}/delete', [MobizErpController::class, 'building_destroy'])->name('bulding.destroy');

// (2026-11-16) was Route::resource('units', UnitsController::class) - explicit routes, only actions that exist
Route::get('units', [MobizErpController::class, 'propUnit_index'])->name('units.index');
Route::get('units/create', [MobizErpController::class, 'propUnit_create'])->name('units.create');
Route::post('units', [MobizErpController::class, 'propUnit_store'])->name('units.store');
Route::get('units/{unit}/edit', [MobizErpController::class, 'propUnit_edit'])->name('units.edit');
Route::match(['put', 'patch'], 'units/{unit}', [MobizErpController::class, 'propUnit_update'])->name('units.update');
Route::delete('units/{unit}', [MobizErpController::class, 'propUnit_destroy'])->name('units.destroy');

// (2026-11-16) was Route::resource('unit-type', UnitTypeController::class) - explicit routes, only actions that exist
Route::get('unit-type', [MobizErpController::class, 'unitType_index'])->name('unit-type.index');
Route::get('unit-type/create', [MobizErpController::class, 'unitType_create'])->name('unit-type.create');
Route::post('unit-type', [MobizErpController::class, 'unitType_store'])->name('unit-type.store');
Route::get('unit-type/{unit_type}/edit', [MobizErpController::class, 'unitType_edit'])->name('unit-type.edit');
Route::match(['put', 'patch'], 'unit-type/{unit_type}', [MobizErpController::class, 'unitType_update'])->name('unit-type.update');
Route::delete('unit-type/{unit_type}', [MobizErpController::class, 'unitType_destroy'])->name('unit-type.destroy');
// (2026-11-16) was Route::resource('id-type', IdTypeController::class) - explicit routes, only actions that exist
Route::get('id-type', [MobizErpController::class, 'idType_index'])->name('id-type.index');
Route::get('id-type/create', [MobizErpController::class, 'idType_create'])->name('id-type.create');
Route::post('id-type', [MobizErpController::class, 'idType_store'])->name('id-type.store');
Route::get('id-type/{id_type}/edit', [MobizErpController::class, 'idType_edit'])->name('id-type.edit');
Route::match(['put', 'patch'], 'id-type/{id_type}', [MobizErpController::class, 'idType_update'])->name('id-type.update');
Route::delete('id-type/{id_type}', [MobizErpController::class, 'idType_destroy'])->name('id-type.destroy');
// (2026-11-16) was Route::resource('doc-type', DocTypeController::class) - explicit routes, only actions that exist
Route::get('doc-type', [MobizErpController::class, 'docType_index'])->name('doc-type.index');
Route::get('doc-type/create', [MobizErpController::class, 'docType_create'])->name('doc-type.create');
Route::post('doc-type', [MobizErpController::class, 'docType_store'])->name('doc-type.store');
Route::get('doc-type/{doc_type}/edit', [MobizErpController::class, 'docType_edit'])->name('doc-type.edit');
Route::match(['put', 'patch'], 'doc-type/{doc_type}', [MobizErpController::class, 'docType_update'])->name('doc-type.update');
Route::delete('doc-type/{doc_type}', [MobizErpController::class, 'docType_destroy'])->name('doc-type.destroy');
// (2026-11-16) was Route::resource('charge-code', ChargeCodeController::class) - explicit routes, only actions that exist
Route::get('charge-code', [MobizErpController::class, 'chargeCode_index'])->name('charge-code.index');
Route::get('charge-code/create', [MobizErpController::class, 'chargeCode_create'])->name('charge-code.create');
Route::post('charge-code', [MobizErpController::class, 'chargeCode_store'])->name('charge-code.store');
Route::get('charge-code/{charge_code}/edit', [MobizErpController::class, 'chargeCode_edit'])->name('charge-code.edit');
Route::match(['put', 'patch'], 'charge-code/{charge_code}', [MobizErpController::class, 'chargeCode_update'])->name('charge-code.update');
Route::delete('charge-code/{charge_code}', [MobizErpController::class, 'chargeCode_destroy'])->name('charge-code.destroy');

// (2026-11-16) was Route::resource('tenant', TenantMasterController::class) - explicit routes, only actions that exist
Route::get('tenant', [MobizErpController::class, 'tenant_index'])->name('tenant.index');
Route::get('tenant/create', [MobizErpController::class, 'tenant_create'])->name('tenant.create');
Route::post('tenant', [MobizErpController::class, 'tenant_store'])->name('tenant.store');
Route::get('tenant/{tenant}/edit', [MobizErpController::class, 'tenant_edit'])->name('tenant.edit');
Route::match(['put', 'patch'], 'tenant/{tenant}', [MobizErpController::class, 'tenant_update'])->name('tenant.update');
Route::delete('tenant/{tenant}', [MobizErpController::class, 'tenant_destroy'])->name('tenant.destroy');

// (2026-11-24) Rentbiz > Cheque & Cash Requests (menu url rent-requests: every page below needs that menu)
Route::get('rent-requests', [RentRequestController::class, 'index'])->name('rent-requests.index');
Route::get('rent-requests/contract/new', [RentRequestController::class, 'contractForm'])->name('rent-requests.contract.new');
Route::get('rent-requests/contract/{id}', [RentRequestController::class, 'contractForm'])->whereNumber('id')->name('rent-requests.contract');
Route::post('rent-requests/contract', [RentRequestController::class, 'saveContract'])->name('rent-requests.contract.store');
Route::post('rent-requests/contract/{id}', [RentRequestController::class, 'saveContract'])->whereNumber('id')->name('rent-requests.contract.save');
Route::post('rent-requests/contract/{id}/delete', [RentRequestController::class, 'deleteContract'])->whereNumber('id')->name('rent-requests.contract.delete');
Route::post('rent-requests/entries/{id}/delete', [RentRequestController::class, 'deleteEntry'])->whereNumber('id')->name('rent-requests.delete');
Route::post('rent-requests/import', [RentRequestController::class, 'import'])->name('rent-requests.import');
Route::get('rent-requests/import-template', [RentRequestController::class, 'importTemplate'])->name('rent-requests.template');
Route::post('rent-requests/generate', [RentRequestController::class, 'generate'])->name('rent-requests.generate');
Route::post('rent-requests/undo', [RentRequestController::class, 'undoLast'])->name('rent-requests.undo');
Route::post('rent-requests/settings', [RentRequestController::class, 'saveSettings'])->name('rent-requests.settings');
Route::get('rent-requests/request/{id}/print', [RentRequestController::class, 'printRequest'])->whereNumber('id')->name('rent-requests.print');
Route::get('rent-requests/request/{id}/excel', [RentRequestController::class, 'excelRequest'])->whereNumber('id')->name('rent-requests.excel');
Route::get('rent-requests/export', [RentRequestController::class, 'exportEntries'])->name('rent-requests.export');

Route::get('/jobs/{jobId}/tasks/{taskId}/reports/{reportId}/generate', [MobizErpController::class, 'job_generateTaskReport'])
    ->name('jobs.reports.generate');
    Route::get('/task-list', [MobizErpController::class, 'job_report'])->name('job.report');

    Route::get('/get-reference-nos', [MobizErpController::class, 'journalRpt_getReferenceNos'])->name('get.reference.nos');
    Route::post('/journal/cancel/{id}', [MobizErpController::class, 'je_cancel'])->name('journal.cancel');
    Route::get('/journal/audit-log/{id}', [MobizErpController::class, 'je_getAuditLog'])->name('journal.audit-log');
    Route::get('/audit-stock-report', [MobizErpController::class, 'auditStock_auditStock'])->name('audit.stock.report');
    Route::get('/audit-product-history', [MobizErpController::class, 'auditStock_auditProductHistory'])->name('audit.product.history');
    Route::get('/prod-stock-reconciliation', [MobizErpController::class, 'auditStock_prodStockReconciliation'])->name('prod.stock.reconciliation');


Route::post('/customer/check-duplicate', [MobizErpController::class, 'sales_customerCheckDuplicate'])->name('customer.checkDuplicate');
Route::post('/tasks/reassign', [MobizErpController::class, 'job_reassignTask'])->name('tasks.reassign');


// (2026-12-05) jobs.create.invoice (step 2 of the old two-step invoice) removed
Route::get('/jobs/{id}/invoice-confirmation', [\App\Http\Controllers\JobInvoicePageController::class, 'legacy'])->name('jobs.invoice.confirmation');   // (2026-12-05) old address
Route::post('/jobs/store-invoice', [MobizErpController::class, 'jobInv_storeInvoice'])->name('jobs.store.invoice');
Route::get('job-invoice-draft', [MobizErpController::class, 'jobInv_draftInvoices'])->name('invoices.draft.index');
Route::get('invoices/view/{id}', [MobizErpController::class, 'jobInv_viewInvoice'])->name('invoices.view');
Route::post('approve/{id}', [MobizErpController::class, 'jobInv_approveInvoice'])->name('invoices.approve');
Route::post('reject/{id}', [MobizErpController::class, 'jobInv_rejectInvoice'])->name('invoices.reject');
    
 
// (2026-11-28) Material Request (was "Product Transfer Request", /request-product-transfer/...): raw materials for a
// production order, requested from a store location to the production location. Old addresses redirect.
Route::prefix('material-request')->group(function () {
    Route::get('/list', [MobizErpController::class, 'materialRequest_index'])->name('material-request.list');
    Route::get('/draft-list', [MobizErpController::class, 'materialRequest_draftIndex'])->name('material-request.draft-list');
    Route::get('/orders', [MobizErpController::class, 'materialRequest_orders'])->name('material-request.orders');   // (2026-11-28) by production order
    Route::get('/create', [MobizErpController::class, 'materialRequest_create'])->name('material-request.create');
    Route::post('/store', [MobizErpController::class, 'materialRequest_store'])->name('material-request.store');
    Route::get('/edit/{id}', [MobizErpController::class, 'materialRequest_edit'])->name('material-request.edit');
    Route::post('/update/{id}', [MobizErpController::class, 'materialRequest_update'])->name('material-request.update');
    Route::get('/confirm-page/{id}', [MobizErpController::class, 'materialRequest_confirmPage'])->name('material-request.confirm-page');
    Route::post('/confirm/{id}', [MobizErpController::class, 'materialRequest_confirm'])->name('material-request.confirm');
    Route::get('/view/{id}', [MobizErpController::class, 'materialRequest_view'])->name('material-request.view');
    Route::get('/print/{id}', [MobizErpController::class, 'materialRequest_print'])->name('material-request.print');
    // the production order's pending raw materials (what can still be requested)
    Route::get('/order-materials', [MobizErpController::class, 'materialRequest_orderMaterials'])->name('material-request.order-materials');   // ?orders=1,2,3
    Route::get('/order-materials/{orderId}', [MobizErpController::class, 'materialRequest_orderMaterials']);

    // AJAX routes
    Route::post('/get-stock', [MobizErpController::class, 'materialRequest_getStock']);
    Route::get('/get-stock-batchwise', [MobizErpController::class, 'materialRequest_getStockBatchwise'])->name('get-stock-batchwise');
    Route::post('/check-stock', [MobizErpController::class, 'materialRequest_checkStock']);
    Route::post('/check-batch-stock', [MobizErpController::class, 'materialRequest_checkBatchStock'])->name('material-request.check-batch-stock');
    Route::post('/request-stock-batchwise', [MobizErpController::class, 'materialRequest_getStockBatchwise'])->name('material-request.request-stock-batchwise');
    Route::get('/get-shifts/{warehouseId}', [MobizErpController::class, 'materialRequest_getShifts'])->name('material-request.get-shifts');
});
Route::get('/get-shifts/{warehouseId}', [MobizErpController::class, 'materialRequest_getShifts']);
// old addresses (bookmarks, menus not yet updated)
Route::get('request-product-transfer/{rest?}', function ($rest = 'list') {
    return redirect('material-request/' . $rest, 301);
})->where('rest', '.*');
Route::get('/get-outstanding-invoices/{customerId}', [MobizErpController::class, 'notes_customerDebitNoteGetOutstandingInvoices'])->name('get.outstanding.invoices');
// Option A: Use a different URL structure
Route::get('/unapproved-activities', [MobizErpController::class, 'quotation_unapprovedActivitiesList'])->name('unapproved.activities.list');
Route::get('/unapproved-activities-job', [MobizErpController::class, 'quotation_unapprovedActivitiesListFromJob'])->name('unapproved.activities.job');

// Menu Matrix Routes
// (2026-12-06) User access: web menus and app programs per user, or the users of one menu
Route::get('/user-access-list', [\App\Http\Controllers\UserAccessController::class, 'index'])->name('user.access');
Route::post('/user-access/store', [\App\Http\Controllers\UserAccessController::class, 'saveMenuUsers'])->name('user.access.store');
Route::post('/job-invoice/{id}/cancel', [MobizErpController::class, 'jobInv_cancelJobInvoice'])->name('job.invoice.cancel');

Route::get('shift-report', [MobizErpController::class, 'production_shift_report_index'])->name('shift.report.index');
Route::get('shift-report/details', [MobizErpController::class, 'production_shift_report_details'])->name('shift.report.details');

// Shift-wise Production Confirmation Routes
Route::get('/pending-shift-wise-production', [MobizErpController::class, 'production_shiftPendingList'])->name('production.shift.pending');
Route::post('/production/shift/confirm/{shiftId}/{date}', [MobizErpController::class, 'production_confirmShiftProductions'])->name('production.shift.confirm');
Route::post('/production/shift-confirm-all', [MobizErpController::class, 'production_confirmAllShifts'])->name('production.shift.confirm.all');
Route::post('check-stock-batchwise', [MobizErpController::class, 'warehouse_stockTransferGetStockBatchwise'])->name('check.stock.batchwise');



Route::prefix('inter-branch-stock-transfer')->group(function () {

    Route::get('/', [MobizErpController::class, 'ibst_index'])
        ->name('inter-branch-stock-transfer.index');

    Route::get('/draft-index', [MobizErpController::class, 'ibst_draftIndex'])
        ->name('inter-branch-stock-transfer.draft-index');

    Route::get('/create', [MobizErpController::class, 'ibst_create'])
        ->name('inter-branch-stock-transfer.create');

    Route::post('/store', [MobizErpController::class, 'ibst_store'])
        ->name('inter-branch-stock-transfer.store');

    Route::post('/inter-branch-get-stock-batchwise', [MobizErpController::class, 'ibst_getStockBatchwise'])
        ->name('inter-branch-stock-transfer.get-stock-batchwise');

    Route::post('/get-locations-by-branch', [MobizErpController::class, 'ibst_getLocationsByBranch'])
        ->name('inter-branch-stock-transfer.get-locations-by-branch');

    Route::get('/{id}/edit', [MobizErpController::class, 'ibst_edit'])
        ->name('inter-branch-stock-transfer.edit');

    Route::put('/{id}', [MobizErpController::class, 'ibst_update'])
        ->name('inter-branch-stock-transfer.update');

    Route::post('/{id}/confirm', [MobizErpController::class, 'ibst_confirm'])
        ->name('inter-branch-stock-transfer.confirm');

    Route::delete('/{id}', [MobizErpController::class, 'ibst_destroy'])
        ->name('inter-branch-stock-transfer.destroy');

    Route::get('/{id}', [MobizErpController::class, 'ibst_show'])
        ->name('inter-branch-stock-transfer.show');
            Route::get('/confirm-page/{id}', [MobizErpController::class, 'ibst_confirmPage'])->name('inter-branch-stock-transfer.confirm-page');
});

Route::post('/change-branch', function (Illuminate\Http\Request $request) {
session(['selected_branch' => $request->branch_id]);
return response()->json([
'success' => true
    ]);
})->middleware('auth');

// (2026-11-16) was Route::resource('vas-activity', VasActivityController::class) - explicit routes, only actions that exist
Route::get('vas-activity', [WmsController::class, 'vasActivity_index'])->name('vas-activity.index');
Route::get('vas-activity/create', [WmsController::class, 'vasActivity_create'])->name('vas-activity.create');
Route::post('vas-activity', [WmsController::class, 'vasActivity_store'])->name('vas-activity.store');
Route::get('vas-activity/{vas_activity}/edit', [WmsController::class, 'vasActivity_edit'])->name('vas-activity.edit');
Route::match(['put', 'patch'], 'vas-activity/{vas_activity}', [WmsController::class, 'vasActivity_update'])->name('vas-activity.update');
Route::delete('vas-activity/{vas_activity}', [WmsController::class, 'vasActivity_destroy'])->name('vas-activity.destroy');

Route::prefix('vas-definition')->group(function () {
    Route::get('/list', [WmsController::class, 'vasDef_index'])->name('vas-definition.list');
    Route::get('/create', [WmsController::class, 'vasDef_create'])->name('vas-definition.create');
    Route::post('/store', [WmsController::class, 'vasDef_store'])->name('vas-definition.store');
    Route::get('/view/{id}', [WmsController::class, 'vasDef_view'])->name('vas-definition.view');
    Route::get('/edit/{id}', [WmsController::class, 'vasDef_edit'])->name('vas-definition.edit');
    Route::post('/update/{id}', [WmsController::class, 'vasDef_update'])->name('vas-definition.update');
    Route::post('/delete/{id}', [WmsController::class, 'vasDef_delete'])->name('vas-definition.delete'); // (2026-11-16) was GET - a link could delete
});
Route::get('/vas-definition/get-product-units/{productId}', [WmsController::class, 'vasDef_getProductUnits'])->name('vas-definition.get-units');

// routes/web.php

Route::prefix('vas')->group(function () {
    Route::get('/', [MobizErpController::class, 'production_vasIndex'])->name('vas.list');
    Route::get('/pending', [MobizErpController::class, 'production_vasPending'])->name('vas.pending');
    Route::get('/create', [MobizErpController::class, 'production_vasCreate'])->name('vas.create');
    Route::post('/store', [MobizErpController::class, 'production_vasStore'])->name('vas.store');
    Route::get('/view/{id}', [MobizErpController::class, 'production_vasView'])->name('vas.view');
    Route::get('/edit/{id}', [MobizErpController::class, 'production_vasEdit'])->name('vas.edit');
    Route::put('/update/{id}', [MobizErpController::class, 'production_vasUpdate'])->name('vas.update');
    Route::delete('/delete/{id}', [MobizErpController::class, 'production_vasDelete'])->name('vas.delete');
    Route::get('/confirm/{id}', [MobizErpController::class, 'production_vasConfirmPage'])->name('vas.confirm.page');
    Route::post('/confirm/{id}', [MobizErpController::class, 'production_vasConfirm'])->name('vas.confirm.post');
    Route::get('/cancel-list', [MobizErpController::class, 'production_vasCancelIndex'])->name('vas.cancel.index');
    Route::get('/cancel/{id}', [MobizErpController::class, 'production_vasCancelPage'])->name('vas.cancel.page');
    Route::post('/cancel/{id}', [MobizErpController::class, 'production_vasCancel'])->name('vas.cancel');
    Route::post('/get-vas-definition-details', [MobizErpController::class, 'production_getVasDefinitionDetails'])->name('get-vas-definition-details');
});

Route::get('/vas-report', [MobizErpController::class, 'production_vasReport'])->name('vas.report');
Route::get('/vas-report/print', [MobizErpController::class, 'production_vasReportPrint'])->name('vas.report.print');
Route::get('/stock-check', [MobizErpController::class, 'branchStock_stock_check'])->name('stock.check');

Route::get('/ledger-report-customer', [MobizErpController::class, 'custLedger_index'])->name('customer.ledger.index');
Route::get('/ledger-report-customer/split', [MobizErpController::class, 'custLedger_split'])->name('customer-ledger.split');   // (2026-11-25)
Route::post('/ledger-report-customer/show', [MobizErpController::class, 'custLedger_showReport'])->name('customer-ledger.show');

Route::get('/ledger-report-supplier', [MobizErpController::class, 'suppLedger_index'])->name('supplier.ledger.index');
Route::get('/ledger-report-supplier/split', [MobizErpController::class, 'suppLedger_split'])->name('supplier-ledger.split');   // (2026-11-25)
Route::post('/ledger-report-supplier/show', [MobizErpController::class, 'suppLedger_showReport'])->name('supplier-ledger.show');

// (2026-11-16) was Route::resource('opening-balance-supplier', SupplierOpeningBalanceController::class) - explicit routes, only actions that exist
Route::get('opening-balance-supplier', [MobizErpController::class, 'suppOpenBal_index'])->name('opening-balance-supplier.index');
Route::get('opening-balance-supplier/create', [MobizErpController::class, 'suppOpenBal_create'])->name('opening-balance-supplier.create');
Route::post('opening-balance-supplier', [MobizErpController::class, 'suppOpenBal_store'])->name('opening-balance-supplier.store');
Route::delete('opening-balance-supplier/{opening_balance_supplier}', [MobizErpController::class, 'suppOpenBal_destroy'])->name('opening-balance-supplier.destroy');
// (2026-11-16) removed GET /opening-balance-supplier/{id}/delete - its method was commented out; delete uses destroy
Route::get('/opening-balance-supplier-export-invoices', [MobizErpController::class, 'suppOpenBal_export_invoices']);

Route::post('opening-pdc-supplier/preview', [MobizErpController::class, 'suppOpenPdc_preview'])->name('opening-pdc-supplier.preview');
Route::post('opening-pdc-supplier/import-confirm', [MobizErpController::class, 'suppOpenPdc_importConfirm'])->name('opening-pdc-supplier.importConfirm');
// (2026-11-16) was Route::resource('opening-pdc-supplier', SupplierOpeningPDCController::class) - explicit routes, only actions that exist
Route::get('opening-pdc-supplier', [MobizErpController::class, 'suppOpenPdc_index'])->name('opening-pdc-supplier.index');
Route::get('opening-pdc-supplier/create', [MobizErpController::class, 'suppOpenPdc_create'])->name('opening-pdc-supplier.create');
Route::post('opening-pdc-supplier', [MobizErpController::class, 'suppOpenPdc_store'])->name('opening-pdc-supplier.store');
Route::get('opening-pdc-supplier/{opening_pdc_supplier}/edit', [MobizErpController::class, 'suppOpenPdc_edit'])->name('opening-pdc-supplier.edit');
Route::match(['put', 'patch'], 'opening-pdc-supplier/{opening_pdc_supplier}', [MobizErpController::class, 'suppOpenPdc_update'])->name('opening-pdc-supplier.update');
Route::delete('opening-pdc-supplier/{opening_pdc_supplier}', [MobizErpController::class, 'suppOpenPdc_destroy'])->name('opening-pdc-supplier.destroy');
Route::get('/aging-report-supplier', [MobizErpController::class, 'main_supplierAgingReport'])->name('aging-report-supplier');

Route::get('/warehouse-stock-transactions-delete', [MobizErpController::class, 'whStockTxn_index']) ->name('warehouse-stock-transactions.index');
Route::delete('/warehouse-stock-transactions/delete-all', [MobizErpController::class, 'whStockTxn_deleteAll'])->name('warehouse-stock-transactions.delete-all');
Route::get('/warehouse-stock-transactions/product', [MobizErpController::class, 'whStockTxn_getProductTransactions'])->name('warehouse-stock-transactions.product');
// Customer Opening Routes
Route::get('/opening-list-customer', [MobizErpController::class, 'custOpenList_index'])->name('customer-opening.index');
Route::post('/customer-opening/show', [MobizErpController::class, 'custOpenList_showReport'])->name('customer-opening.show');

Route::get('/opening-list-supplier', [MobizErpController::class, 'suppOpenList_index'])->name('supplier-opening.index');
Route::post('/supplier-opening/show', [MobizErpController::class, 'suppOpenList_showReport'])->name('supplier-opening.show');

Route::get('/product-setup', [MobizErpController::class, 'productSetup_index'])->name('productsetup.index');
Route::get('/product-setup/create', [MobizErpController::class, 'productSetup_create'])->name('productsetup.create');
Route::post('/productsetup/store', [MobizErpController::class, 'productSetup_store'])->name('productsetup.store');
Route::get('productsetup/{id}/edit', [MobizErpController::class, 'productSetup_edit'])->name('productsetup.edit');
Route::put('productsetup/{id}', [MobizErpController::class, 'productSetup_update'])->name('productsetup.update');
Route::get('/bank-reconciliation/{id}/check-reversal', [MobizErpController::class, 'bankRecoOld_checkReversal'])->name('check-reversal');
Route::get('/payment-list-report', [MobizErpController::class, 'payments_paymentReport'])->name('accounts.payment.report');
Route::get('/search-production-numbers', [MobizErpController::class, 'production_searchProductionNumbers'])->name('search.production.numbers');
Route::get('/search-products', [MobizErpController::class, 'production_searchProducts'])->name('search.products');
Route::get('/search-components', [MobizErpController::class, 'production_searchComponents'])->name('search.components');
Route::get('/production-cost-detail', [MobizErpController::class, 'production_costDetail'])->name('production.cost.detail');

// Cost Sheet Report
Route::get('/cost-sheet-report', [MobizErpController::class, 'production_costSheetReport'])->name('cost.sheet.report');
Route::get('/cost-sheet-detail/{invoice_no}', [MobizErpController::class, 'production_costSheetDetail'])->name('cost.sheet.detail');
Route::get('/cost-sheet-export/{invoice_no}', [MobizErpController::class, 'production_costSheetExport'])->name('cost.sheet.export');
Route::get('/cost-sheet-print/{invoice_no}', [MobizErpController::class, 'production_costSheetPrint'])->name('cost.sheet.print');

Route::get('accounts-receipt/audit-log/{id}', [MobizErpController::class, 'empReceipt_getAuditLogs'])->name('accounts-receipt.audit-log');
Route::get('payment-collection/audit-log/{id}', [MobizErpController::class, 'receiptReport_paymentcollectiongetAuditLogs'])->name('payment-collection.audit-log');
Route::post('/other-invoice/preview-opening-balance',[MobizErpController::class, 'openingBalance_previewOpeningBalance'])->name('previewOpeningBalance');
Route::post('/other-invoice/confirm-opening-balance',[MobizErpController::class, 'openingBalance_confirmOpeningBalance'])->name('confirmOpeningBalance');

Route::get('quotations/by-customer', [MobizErpController::class, 'quotation_getQuotationsByCustomer'])->name('quotations.by-customer');
Route::get('quotations/for-copy/{id}', [MobizErpController::class, 'quotation_getQuotationForCopy'])->name('quotations.for-copy');

    Route::get('/supplier-groups/{id}/add-supplier', [MobizErpController::class, 'supplierGroup_addSupplierView'])->name('supplier-group.add-supplier');
    Route::post('/supplier-groups/{id}/add-supplier', [MobizErpController::class, 'supplierGroup_addSupplier'])->name('supplier-group.store-supplier');
    Route::delete('/supplier-groups/{id}/remove-supplier/{supplierId}', [MobizErpController::class, 'supplierGroup_removeSupplier'])->name('supplier-group.remove-supplier');
    Route::post('supplier/linkPriceGroup', [MobizErpController::class, 'supplierGroup_linkPriceGroupToSupplier'])->name('suppliers.linkPriceGroup');

    // Job Task Routes - Add these inside your routes group
Route::prefix('jobs/{jobId}/tasks/{taskId}')->group(function () {
    Route::get('/subtasks', [MobizErpController::class, 'job_getTaskSubtasks'])->name('jobs.tasks.subtasks');
    Route::get('/checklists', [MobizErpController::class, 'job_getTaskChecklists'])->name('jobs.tasks.checklists');
    Route::get('/forms', [MobizErpController::class, 'job_getTaskForms'])->name('jobs.tasks.forms');
    Route::get('/reports', [MobizErpController::class, 'job_getTaskReports'])->name('jobs.tasks.reports');
});
    Route::get('/user-logs-report', [MobizErpController::class, 'userMaster_userlogreport'])->name('reports.user-logs');
    Route::get('/reports/user-logs/export', [MobizErpController::class, 'userMaster_export'])->name('reports.user-logs.export');
    Route::get('/payment-allocation', [MobizErpController::class, 'payAllocRpt_index']) ->name('reports.payment-allocation.index');
    Route::get('/payment-allocation/export', [MobizErpController::class, 'payAllocRpt_export'])->name('reports.payment-allocation.export');

    Route::get('/receipt-allocation', [MobizErpController::class, 'rcptAllocRpt_index']) ->name('reports.receipt-allocation.index');
    Route::get('/receipt-allocation/export', [MobizErpController::class, 'rcptAllocRpt_export']) ->name('reports.receipt-allocation.export');
    Route::get('/receipt-allocation/{id}/{type}', [MobizErpController::class, 'rcptAllocRpt_show']) ->name('reports.receipt-allocation.show');
    Route::get('/get-customers-employees', [MobizErpController::class, 'rcptAllocRpt_getCustomersEmployees'])->name('get.customers.employees');

Route::post('/product/rate-matrix/save', [MobizErpController::class, 'production_saveRateMatrix'])->name('product.rate-matrix.save');
Route::get('/product/rate-matrix/load', [MobizErpController::class, 'production_loadRateMatrix'])->name('product.rate-matrix.load');


Route::get('/salesman-summary', [MobizErpController::class, 'salesmanSummary_index'])->name('salesman-summary.index');
Route::post('/salesman-summary/show', [MobizErpController::class, 'salesmanSummary_showReport'])->name('salesman-summary.show');
Route::post('/salesman-summary/export', [MobizErpController::class, 'salesmanSummary_exportExcel'])->name('salesman-summary.export');
Route::get('cn-dn-list', [MobizErpController::class, 'noteRpt_index'])->name('reports.note-report');

Route::middleware(['auth'])->group(function () {

    Route::get('/security-cheques', [MobizErpController::class, 'secCheque_index'])->name('security-cheques.index');
    Route::get('/security-cheques/create', [MobizErpController::class, 'secCheque_create'])->name('security-cheques.create');
    Route::post('/security-cheques', [MobizErpController::class, 'secCheque_store'])->name('security-cheques.store');
    Route::get('/security-cheques/{id}', [MobizErpController::class, 'secCheque_show'])->name('security-cheques.show');
    Route::get('/security-cheques/{id}/edit', [MobizErpController::class, 'secCheque_edit'])->name('security-cheques.edit');
    Route::put('/security-cheques/{id}', [MobizErpController::class, 'secCheque_update'])->name('security-cheques.update');
    Route::post('/security-cheques/{id}/status', [MobizErpController::class, 'secCheque_updateStatus'])->name('security-cheques.status');
    Route::get('/security-cheques/{id}/replace', [MobizErpController::class, 'secCheque_replaceForm'])->name('security-cheques.replace');
    Route::post('/security-cheques/{id}/replace', [MobizErpController::class, 'secCheque_replace'])->name('security-cheques.replace.store');

});

Route::get('/customers/get-customer-list', [MobizErpController::class, 'secCheque_getCustomerList'])->name('customers.getCustomerList');
Route::get('/suppliers/get-supplier-list', [MobizErpController::class, 'secCheque_getSupplierList'])->name('suppliers.getSupplierList');


Route::prefix('contracts')->middleware(['auth'])->group(function () {
    Route::get('/', [MobizErpController::class, 'contract_index'])->name('contracts.index');
    Route::get('/data', [MobizErpController::class, 'contract_data'])->name('contracts.data');
    Route::get('/create', [MobizErpController::class, 'contract_create'])->name('contracts.create');
    Route::post('/', [MobizErpController::class, 'contract_store'])->name('contracts.store');
    Route::get('/{id}', [MobizErpController::class, 'contract_show'])->name('contracts.show');
    Route::get('/{id}/edit', [MobizErpController::class, 'contract_edit'])->name('contracts.edit');
    Route::put('/{id}', [MobizErpController::class, 'contract_update'])->name('contracts.update');
    Route::get('/{id}/renew', [MobizErpController::class, 'contract_renewForm'])->name('contracts.renew.form');
    Route::post('/{id}/renew', [MobizErpController::class, 'contract_renew'])->name('contracts.renew');
    Route::get('/{id}/amendments', [MobizErpController::class, 'contract_amendments'])->name('contracts.amendments');
    Route::get('/ajax/customer-list', [MobizErpController::class, 'contract_getCustomerList'])->name('contracts.customer-list');
    Route::get('/ajax/supplier-list', [MobizErpController::class, 'contract_getSupplierList'])->name('contracts.supplier-list');
    Route::get('/ajax/contract-list', [MobizErpController::class, 'contract_getContractList'])->name('contracts.contract-list');
    Route::post('contracts/{contract}/terminate', [MobizErpController::class, 'contract_terminate'])->name('contracts.terminate');
});

}); 
}); // (2026-11-18) end of the login check added around the routes above

// social media files fetched by Facebook / Instagram while publishing — signed, expiring link, no login
Route::get('/social-media/{post}/{name}', [MobizErpController::class, 'pm_socialMedia'])->whereNumber('post')->where('name', '[A-Za-z0-9._-]+')->middleware('signed')->name('pm.social.media');
// client approval page (project management) — no login
Route::get('/client-approval/{token}', [MobizErpController::class, 'pm_approvalPage'])->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:60,1')->name('pm.approve');
Route::post('/client-approval/{token}', [MobizErpController::class, 'pm_approvalRespond'])->where('token', '[A-Za-z0-9]{20,64}')->middleware('throttle:20,1')->name('pm.approve.respond');

// CRM webhooks (2026-11-10) — called by Meta, no login; CSRF off
Route::match(['get', 'post'], '/webhooks/meta', [MobizErpController::class, 'lead_metaWebhook'])
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->name('webhooks.meta');
Route::match(['get', 'post'], '/webhooks/whatsapp', [MobizErpController::class, 'lead_waWebhook'])
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->name('webhooks.whatsapp');

require __DIR__.'/auth.php';


// (2026-11-25) Group company (company of type Group with its own login): dashboard, setup, fund transfers, balances
Route::middleware('auth')->prefix('group')->name('group.')->group(function () {
    Route::get('/', [\App\Http\Controllers\GroupController::class, 'dashboard'])->name('dashboard');
    Route::get('setup', [\App\Http\Controllers\GroupController::class, 'setup'])->name('setup');
    Route::post('setup', [\App\Http\Controllers\GroupController::class, 'setupSave'])->name('setup.save');
    Route::get('transfers', [\App\Http\Controllers\GroupController::class, 'transfers'])->name('transfers');
    Route::get('transfers-approve', [\App\Http\Controllers\GroupController::class, 'approveList'])->name('transfers.approve-list');
    Route::get('transfers/new', [\App\Http\Controllers\GroupController::class, 'create'])->name('transfer.create');
    Route::post('transfers', [\App\Http\Controllers\GroupController::class, 'store'])->name('transfer.store');
    Route::get('transfers/{id}', [\App\Http\Controllers\GroupController::class, 'show'])->whereNumber('id')->name('transfer.show');
    Route::post('transfers/{id}/approve', [\App\Http\Controllers\GroupController::class, 'approve'])->whereNumber('id')->name('transfer.approve');
    Route::post('transfers/{id}/reject', [\App\Http\Controllers\GroupController::class, 'reject'])->whereNumber('id')->name('transfer.reject');
    Route::post('transfers/{id}/cancel', [\App\Http\Controllers\GroupController::class, 'cancel'])->whereNumber('id')->name('transfer.cancel');
    Route::get('balances', [\App\Http\Controllers\GroupController::class, 'balances'])->name('balances');
    // (2026-11-25) consolidated reports
    Route::get('reports/pl', [\App\Http\Controllers\GroupReportController::class, 'pl'])->name('reports.pl');
    Route::get('reports/bs', [\App\Http\Controllers\GroupReportController::class, 'bs'])->name('reports.bs');
    Route::get('reports/tb', [\App\Http\Controllers\GroupReportController::class, 'tb'])->name('reports.tb');
    Route::get('reports/cf', [\App\Http\Controllers\GroupReportController::class, 'cf'])->name('reports.cf');
    Route::get('reports/fund-flow', [\App\Http\Controllers\GroupReportController::class, 'ff'])->name('reports.ff');
    Route::get('reports/mapping', [\App\Http\Controllers\GroupReportController::class, 'mappingPage'])->name('reports.mapping');
    Route::post('reports/mapping', [\App\Http\Controllers\GroupReportController::class, 'mappingSave'])->name('reports.mapping.save');
    Route::get('reports/ic-trade', [\App\Http\Controllers\GroupReportController::class, 'icTradePage'])->name('reports.ic-trade');
    Route::post('reports/ic-trade', [\App\Http\Controllers\GroupReportController::class, 'icTradeSave'])->name('reports.ic-trade.save');
});

// (2026-11-26) inter-company invoices -> purchases, in the buying company's login
Route::middleware('auth')->prefix('ic-invoices')->name('ic-invoices.')->group(function () {
    Route::get('/', [\App\Http\Controllers\IcInvoiceController::class, 'index'])->name('index');
    // (2026-11-26) the "Approve inter-company invoices" menu (it also gives the right to approve) opens the list to approve
    Route::redirect('approve', '/ic-invoices?tab=pending')->name('approve-list');
    Route::get('{id}', [\App\Http\Controllers\IcInvoiceController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('{id}/approve', [\App\Http\Controllers\IcInvoiceController::class, 'approve'])->whereNumber('id')->name('approve');
    Route::post('{id}/reject', [\App\Http\Controllers\IcInvoiceController::class, 'reject'])->whereNumber('id')->name('reject');
    Route::post('{id}/reopen', [\App\Http\Controllers\IcInvoiceController::class, 'reopen'])->whereNumber('id')->name('reopen');
});

// Freight forwarding (2026-11-12)
// (2026-11-21) standard sea port (UN/LOCODE) and airport (IATA) search for port boxes on any page (reference data only)
Route::middleware('auth')->get('std-locations', [FreightForwardingController::class, 'locations'])->name('std.locations');

Route::middleware('auth')->prefix('freight')->name('ff.')->group(function () {
    Route::get('/', [FreightForwardingController::class, 'index'])->name('index');
    Route::get('create', [FreightForwardingController::class, 'create'])->name('create');
    Route::post('/', [FreightForwardingController::class, 'store'])->name('store');
    Route::get('upload', [FreightForwardingController::class, 'upload'])->name('upload');
    Route::post('upload', [FreightForwardingController::class, 'parse'])->name('parse');
    Route::get('{id}', [FreightForwardingController::class, 'show'])->whereNumber('id')->name('show');
    Route::get('{id}/edit', [FreightForwardingController::class, 'edit'])->whereNumber('id')->name('edit');
    Route::post('{id}', [FreightForwardingController::class, 'update'])->whereNumber('id')->name('update');
    Route::post('{id}/delete', [FreightForwardingController::class, 'destroy'])->whereNumber('id')->name('destroy');
    Route::post('{id}/events', [FreightForwardingController::class, 'addEvent'])->whereNumber('id')->name('event');
    Route::post('{id}/charges', [FreightForwardingController::class, 'saveCharges'])->whereNumber('id')->name('charges');
    Route::post('{id}/bill', [FreightForwardingController::class, 'bill'])->whereNumber('id')->name('bill');
    Route::post('{id}/asn', [FreightForwardingController::class, 'createAsn'])->whereNumber('id')->name('asn');
    Route::post('{id}/docs', [FreightForwardingController::class, 'uploadDoc'])->whereNumber('id')->name('doc.upload');
    Route::get('{id}/docs/{doc}', [FreightForwardingController::class, 'doc'])->whereNumber('id')->whereNumber('doc')->name('doc');
    Route::post('{id}/docs/{doc}/delete', [FreightForwardingController::class, 'deleteDoc'])->whereNumber('id')->whereNumber('doc')->name('doc.delete');
    Route::get('{id}/print/{type}', [FreightForwardingController::class, 'printDoc'])->whereNumber('id')->name('print');
});

// (2026-11-22) enquiry form of the public website: outside the login groups (no login; JSON; CORS for
// www.mobiz.ae in config/cors.php; CSRF exception in VerifyCsrfToken)
Route::post('website-lead', [MobizErpController::class, 'website_lead'])->middleware('throttle:5,1')->name('website.lead');
