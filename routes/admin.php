<?php

/*
| (2026-11-18) Mobiz admin site (was /var/www/erpadmin). Loaded by RouteServiceProvider only for config('admin.host'),
| with the 'admin' middleware group (own session cookie and guard) and names prefixed 'admin.' (route('admin.store.index')),
| so nothing here replaces an ERP route or name.
*/

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Admin\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Admin\Http\Controllers\DashboardController;
use App\Admin\Http\Middleware\SuperAdmin;
use App\Admin\Http\Controllers\CompanyTypeController;
use App\Admin\Http\Controllers\StoreController;
use App\Admin\Http\Controllers\CountryController;
use App\Admin\Http\Controllers\ConfigTypeController;
use App\Admin\Http\Controllers\ConfigCodeController;
use App\Admin\Http\Controllers\AdminConfigurationController;
use App\Admin\Http\Controllers\StoreAppiconController;
use App\Admin\Http\Controllers\MenuController;
use App\Admin\Http\Controllers\BranchController;
use App\Admin\Http\Controllers\PayrollSetupController;

Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('home');
Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1')->name('login.post');
Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

Route::middleware(SuperAdmin::class)->group(function () {
    Route::get('/clear', function () {
        Artisan::call('optimize:clear');   // the ERP's caches (it serves this site)
        return '<h1>cleared</h1>';
    })->name('clear');
    // (2026-12-01) the Companies page is the admin home; the old dashboard address goes there
    Route::get('dashboard', fn () => redirect()->route('admin.store.index'))->name('dashboard');
    Route::resource('company-type', CompanyTypeController::class);
    Route::resource('country', CountryController::class);
    // (2026-12-07) emirates / provinces are under their country (Countries page); the old Province pages open it
    Route::get('province', fn () => redirect()->route('admin.country.index'))->name('province.index');
    Route::get('province/{any}', fn () => redirect()->route('admin.country.index'))->where('any', '.*');
    Route::post('country/{country}/provinces', [CountryController::class, 'addProvince'])->whereNumber('country')->name('country.provinces.add');
    Route::post('province/{id}/rename', [CountryController::class, 'renameProvince'])->whereNumber('id')->name('province.rename');
    Route::post('province/{id}/delete', [CountryController::class, 'deleteProvince'])->whereNumber('id')->name('province.delete');
    Route::resource('store', StoreController::class);
    Route::get('store-vew/{id}', [StoreController::class,'store_view'])->name('store.view');
    Route::get('store/settings/{id}', [StoreController::class,'edit_settings'])->name('edit.settings');   // (2026-12-01) -> Setup page, Company settings
    Route::get('edit/settings/icon/{id}', [StoreAppiconController::class,'index'])->name('edit.settings.icon');
    Route::get('store_app_icons/create/{id}', [StoreAppiconController::class,'create'])->name('store_app_icons/create');
    Route::post('store_app_icons.store', [StoreAppiconController::class,'store'])->name('store_app_icons.store');
    Route::get ('store_app_icons.destroy/{id}', [StoreAppiconController::class,'destroy'])->name('store_app_icons.destroy');
    Route::post('store_app_icons/{storeId}/toggle',  [StoreAppiconController::class, 'toggle'])->name('store_app_icons.toggle');
    Route::post('app-icons/save', [StoreAppiconController::class, 'save'])->name('app_icons.save');   // (2026-12-01) add / change an icon
    
    Route::post('settings', [StoreController::class,'store_settings'])->name('store.settings');

    Route::get('store-active/{id}', [StoreController::class,'store_active']);
    Route::get('store-deactive/{id}', [StoreController::class,'store_deactive']);
    // (2026-12-01) the old expired / buffer / active / inactive lists are filters of the Companies page
    Route::get('due-date', fn () => redirect()->to(route('admin.store.index') . '?f=expired'));
    Route::get('active-store', fn () => redirect()->to(route('admin.store.index') . '?f=active'));
    Route::get('deactive-store', fn () => redirect()->to(route('admin.store.index') . '?f=inactive'));
    Route::get('buffer-days', fn () => redirect()->to(route('admin.store.index') . '?f=expiring'));
    Route::get('store-renewal/{id}', [StoreController::class,'store_renewal']);
    Route::get('store/renewal', [StoreController::class,'store_renewal'])->name('store.renewal');
    Route::post('store/renewal', [StoreController::class,'store_renewal_post'])->name('store.renewal.post');
    // (2026-12-01) config type / config code / admin configuration removed: not linked anywhere and not read by the ERP
    // Route::resource('store_app_icons', StoreAppiconController::class)->only(['index', 'create', 'store', 'destroy']);

    Route::get('/store/{id}/menu', [MenuController::class, 'index'])->name('store.menu');
    Route::post('/menu/store', [MenuController::class, 'store'])->name('menu.store');

    Route::get('/menu-detail-updation/{id}', [MenuController::class, 'menu_detail_updation']);
    Route::get('/store/{id}/branch', [BranchController::class, 'branch'])->name('store.branch');
    // (2026-11-25) group company: is this company a group, and its member companies
    Route::get('/store/{id}/group', [\App\Admin\Http\Controllers\GroupCompanyController::class, 'edit'])->name('store.group');
    Route::post('/store/{id}/group', [\App\Admin\Http\Controllers\GroupCompanyController::class, 'update'])->name('store.group.update');
    Route::post('/store/branch/store', [BranchController::class, 'branch_store'])->name('store.branch.store');
    Route::post('/store/branch/update/{id}', [BranchController::class, 'branch_update'])->name('store.branch.update');
    Route::delete('/store/branch/delete/{id}', [BranchController::class, 'branch_delete'])->name('store.branch.delete');
    Route::post('/branch/{id}/set-default', [BranchController::class, 'setDefault'])->name('branch.set.default');
    Route::get('/store/setup/{storeId}', [StoreController::class, 'store_setup'])->name('store.setup');
    Route::post('/store/setup/update', [StoreController::class, 'update_system_setup'])->name('store.setup.update');
    Route::delete('/store/setup/{id}', [StoreController::class, 'delete_system_setup'])->name('store.setup.delete');
    Route::get('/payroll/setup/{store_id}', [PayrollSetupController::class, 'index'])->name('payroll.setup');
Route::post('/payroll/setup/store', [PayrollSetupController::class, 'store'])->name('payroll.setup.store');

Route::get('menus',          [MenuController::class, 'menu_index'])->name('menus.index');
Route::get('menus/create',   [MenuController::class, 'create'])->name('menus.create');
Route::post('menus',         [MenuController::class, 'menu_store'])->name('menus.store');
Route::post('menus/reorder', [MenuController::class, 'menu_reorder'])->name('menus.reorder');   // (2026-11-26) drag-and-drop order
Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
Route::delete('menus/{id}',  [MenuController::class, 'menu_destroy'])->name('menus.destroy');

Route::get('/menu-primary', [MenuController::class, 'primary_index'])->name('menu-primary.index');
Route::get('/menu-primary/create', [MenuController::class, 'primary_create'])->name('menu-primary.create');
Route::post('/menu-primary', [MenuController::class, 'primary_store'])->name('menu-primary.store');
Route::get('/menu-primary/{id}/edit', [MenuController::class, 'primary_edit'])->name('menu-primary.edit');
Route::put('/menu-primary/{id}', [MenuController::class, 'primary_update'])->name('menu-primary.update');
Route::delete('/menu-primary/{id}', [MenuController::class, 'primary_destroy'])->name('menu-primary.destroy');   // (2026-12-01) only when it has no menus
});

// anything else on the admin address: not found (the ERP's pages are not served here)
Route::any('{any}', fn () => abort(404))->where('any', '.*')->name('notfound');
