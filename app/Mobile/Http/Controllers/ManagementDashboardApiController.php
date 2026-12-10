<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MobizErpController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * (2026-12-07) The app's new management dashboard and its PDC screen.
 *
 * The figures come from the web dashboard's own widgets (MobizErpController::dashboard_app), so the app and the web
 * show the same numbers for the same period. Always needs the app's login token; only users given the "Management
 * dashboard" program in App access (or with no app-access list yet, as before).
 *
 *   GET management/dashboard?period=today|week|month|last_month|quarter|year|custom&from=&to=&parts=kpis,collections,...
 *   GET management/pdc?due=overdue|today|week|later|all&direction=in|out|all&q=&page=&per=
 *   GET management/collections?period=...&kind=all|cash|cheque|bank&user_id=&q=&page=&per=
 *   GET management/receivables?filter=all|overdue|over_limit|credit&sort=balance|overdue|days|name&q=&page=&per=
 *   GET management/receivables/{customer id}
 *   GET management/attention/{kind}                 (2026-12-10) draft_invoices | draft_purchases | docs_expired | docs_soon
 *   GET management/credit-requests                  (2026-12-10) pending bill type / credit limit changes
 *   POST management/credit-requests/{id}/approve | reject   (remarks)
 *
 * Replies: { "success": bool, "data": ..., "messages": [ ... ] } like the rest of the app API.
 */
class ManagementDashboardApiController extends Controller
{
    public function dashboard(Request $request)
    {
        return $this->run($request, 'Could not load the dashboard', fn ($erp) => $erp->dashboard_app($request));
    }

    public function pdc(Request $request)
    {
        return $this->run($request, 'Could not load cheques', fn ($erp) => $erp->pdc_app($request));
    }

    /** (2026-12-09) receipts of the period: GET management/collections?period=&kind=&user_id=&q=&page= */
    public function collections(Request $request)
    {
        return $this->run($request, 'Could not load collections', fn ($erp) => $erp->collections_app($request));
    }

    /** (2026-12-09) customers who owe: GET management/receivables?filter=&sort=&q=&page= */
    public function receivables(Request $request)
    {
        return $this->run($request, 'Could not load receivables', fn ($erp) => $erp->receivables_app($request));
    }

    /** (2026-12-09) one customer's open items: GET management/receivables/{id} */
    public function receivable(Request $request, $id)
    {
        return $this->run($request, 'Could not load the customer', fn ($erp) => $erp->receivable_app($request, (int) $id));
    }

    /** (2026-12-10) rows behind a "Waiting on you" item: GET management/attention/{kind} (draft_invoices | draft_purchases | docs_expired | docs_soon) */
    public function attention(Request $request, string $kind)
    {
        return $this->run($request, 'Could not load the list', fn ($erp) => $erp->dashboard_appAttentionList($kind));
    }

    /** (2026-12-10) pending bill type / credit limit changes: GET management/credit-requests */
    public function creditRequests(Request $request)
    {
        return $this->run($request, 'Could not load credit requests', fn ($erp) => $erp->sales_customerCreditRequestsApp());
    }

    /** (2026-12-10) POST management/credit-requests/{id}/approve | reject (remarks: needed to reject) */
    public function creditDecide(Request $request, $id, string $decision)
    {
        $out = null;
        $res = $this->run($request, 'Could not save the decision', function ($erp) use ($request, $id, $decision, &$out) {
            try {
                return ['message' => $erp->sales_customerCreditDecideCore((int) $id, $decision === 'approve', $request->input('remarks'))];
            } catch (\Throwable $e) {
                $out = $e->getMessage();   // the reason for the user (not management, no reason, already decided ...)
                return null;
            }
        });
        return $out !== null ? $this->no($out, 422) : $res;
    }

    private function run(Request $request, string $what, \Closure $build)
    {
        try {
            $user = Auth::guard('api')->user();
        } catch (\Throwable $e) {
            $user = null;
        }
        if (!$user) {
            return $this->no('Please log in again.', 401);
        }
        if (\App\Services\AppAccess::has($user, \App\Services\AppAccess::MANAGEMENT_DASHBOARD) === false) {
            return $this->no('You do not have the management dashboard. Ask your admin (App access).', 403);
        }
        try {
            // the web dashboard code reads the signed-in user (company, role): sign the app user in for this request only
            Auth::guard('web')->setUser($user);
            Auth::shouldUse('web');
            return response()->json(['success' => true, 'data' => $build(app(MobizErpController::class)), 'messages' => []]);
        } catch (\Throwable $e) {
            Log::error('App management dashboard: ' . $what . ': ' . $e->getMessage(), ['line' => $e->getLine(), 'file' => $e->getFile()]);
            return $this->no($what . '. Please try again.', 500);
        }
    }

    private function no(string $message, int $status)
    {
        return response()->json(['success' => false, 'data' => new \stdClass(), 'messages' => [$message]], $status);
    }
}
