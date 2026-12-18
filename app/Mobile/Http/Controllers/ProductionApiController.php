<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MobizErpController;
use App\Services\AppAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * (2026-12-16) Production entry and labour allocation in the app (until now on the web only).
 * The work is done by the web code (MobizErpController production_app* / laborAlloc_app*), so the checks are the same:
 * the current shift, the BOM of the shift's area, packing units, damage warehouse, one allocation per date + shift +
 * work center, qty (KG) when the work center needs it ...
 *
 *   GET  production/board                               current shift, open orders and their items, this shift's entries
 *   GET  production/form?product_id=&bom_id=            BOMs, components / by-products per unit, unit, batch, expiry
 *   POST production/save                                order_id, product_id, bom_id, unit, quantity, damaged_quantity,
 *                                                       components[{product_id, unit_id, actual}], by_products[...];
 *                                                       packing: label_prod_date, label_expiry_date, label_batch_no, type
 *                                                       (default|export|private|local), distributor_id, manufacturer_details_required
 *   GET  production/distributors?q=                     customers to pick as distributor (Export / Private)
 *   GET  labour/board?date=                             the day's allocations + productions with no labour yet
 *   GET  labour/employees?date=&shift_id=&work_center_id=   people (who is present, qty, where else that day)
 *   POST labour/save                                    date, shift_id, work_center_id, employees[{employee_id, is_present, total_qty_kg, remarks}]
 *
 * Programs (App access): "Production entry" (url production_entry), "Labour allocation" (url labour_allocation).
 * Replies: { "success": bool, "data": ..., "messages": [ ... ] }
 */
class ProductionApiController extends Controller
{
    public function board(Request $request)
    {
        return $this->run(AppAccess::PRODUCTION_ENTRY, 'Could not load production', fn ($erp) => $erp->production_appBoard($request));
    }

    public function form(Request $request)
    {
        return $this->run(AppAccess::PRODUCTION_ENTRY, 'Could not load the item', fn ($erp) => $erp->production_appForm($request));
    }

    public function save(Request $request)
    {
        return $this->run(AppAccess::PRODUCTION_ENTRY, 'Could not save the production', fn ($erp) => $erp->production_appSave($request), true);
    }

    public function distributors(Request $request)
    {
        return $this->run(AppAccess::PRODUCTION_ENTRY, 'Could not load the distributors', fn ($erp) => $erp->production_appDistributors($request));
    }

    public function labourBoard(Request $request)
    {
        return $this->run(AppAccess::LABOUR_ALLOCATION, 'Could not load labour allocations', fn ($erp) => $erp->laborAlloc_appBoard($request));
    }

    public function labourEmployees(Request $request)
    {
        return $this->run(AppAccess::LABOUR_ALLOCATION, 'Could not load the employees',
            fn ($erp) => $erp->laborAlloc_getEmployees($request)->getData(true));
    }

    public function labourSave(Request $request)
    {
        return $this->run(AppAccess::LABOUR_ALLOCATION, 'Could not save the allocation', fn ($erp) => $erp->laborAlloc_appSave($request), true);
    }

    /** $isSave: the result is ['ok' => bool, 'message' => ...]: a refusal is answered with success false and the reason */
    private function run(string $program, string $what, \Closure $build, bool $isSave = false)
    {
        try {
            $user = Auth::guard('api')->user();
        } catch (\Throwable $e) {
            $user = null;
        }
        if (!$user) return $this->no('Please log in again.', 401);
        if (AppAccess::has($user, $program) === false) {
            return $this->no('This program is not given to your login. Ask your admin (User access > App programs).', 403);
        }
        try {
            // the web code reads the signed-in user (company, production location): sign the app user in for this request only
            Auth::guard('web')->setUser($user);
            Auth::shouldUse('web');
            $data = $build(app(MobizErpController::class));
            if ($isSave && is_array($data) && array_key_exists('ok', $data)) {
                return $data['ok']
                    ? response()->json(['success' => true, 'data' => $data, 'messages' => [$data['message'] ?? 'Saved.']])
                    : $this->no($data['message'] ?? $what, 422);
            }
            return response()->json(['success' => true, 'data' => $data, 'messages' => []]);
        } catch (\RuntimeException $e) {
            return $this->no($e->getMessage(), 422);
        } catch (\Throwable $e) {
            // e.g. "No current shift is set for your production location." from the shift sequence
            if (str_contains($e->getMessage(), 'shift')) return $this->no($e->getMessage(), 422);
            Log::error('App production: ' . $what . ': ' . $e->getMessage(), ['line' => $e->getLine(), 'file' => $e->getFile()]);
            return $this->no($what . '. Please try again.', 500);
        }
    }

    private function no(string $message, int $status)
    {
        return response()->json(['success' => false, 'data' => new \stdClass(), 'messages' => [$message]], $status);
    }
}
