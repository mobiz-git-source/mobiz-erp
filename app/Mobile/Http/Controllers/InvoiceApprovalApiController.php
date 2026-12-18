<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MobizErpController;
use App\Models\GoodsOut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * (2026-11-23) Invoice approval from the mobile app: the same list, review, approve and reject as the web page
 * (Invoice > Approvals). Approve / reject run the web's own code (MobizErpController::sales_approveInvoiceCore /
 * sales_rejectInvoiceCore), so posting, stock and notifications are identical.
 *
 * Always needs the app's login token (whatever MOBILE_AUTH_MODE is): the user is the token's user, never a user_id
 * sent by the app. Only the invoice's approver sees and acts on it.
 *
 * Replies: { "success": bool, "data": ..., "messages": [ ... ] } like the rest of the app API.
 */
class InvoiceApprovalApiController extends Controller
{
    private const REASONS = [
        'cogs_exceeds_revenue' => ['Cost above sale price', 'Sent for approval because the cost (COGS) is above the sale rate on one or more lines. Loss-making lines are marked.'],
        'discount_exceeds_vat' => ['Discount above VAT', 'Sent for approval because the discount is more than the VAT amount.'],
        'credit_limit'         => ['Credit limit / days', 'Sent for approval because the customer is over the credit limit or has an invoice older than the credit days. Approving posts the invoice and its outstanding.'],
        'credit_limit_cogs'    => ['Credit + cost above price', 'The customer is over the credit limit / credit days, and the cost is above the sale rate on one or more lines.'],
        'scrap_sale'           => ['Scrap sale', 'Inventory sold at a loss. On approval the cost goes to Inventory Write-off and the sale value to Scrap Sales, plus VAT.'],
        'cost_deviation'       => ['Cost deviation', 'Sent for approval because the cost differs from the expected cost.'],
    ];

    private const CONFIRM = [
        'discount_exceeds_vat' => 'This posts the invoice even though the discount is more than the VAT.',
        'credit_limit'         => 'This posts the invoice and its outstanding even though the customer is over the credit limit / credit days.',
        'credit_limit_cogs'    => 'This posts the invoice and its outstanding even though the customer is over the credit limit / credit days.',
        'scrap_sale'           => 'This posts the scrap sale: cost to Inventory Write-off, sale value to Scrap Sales.',
    ];

    /**
     * GET invoice-approvals/summary - for the menu and badge: is this user an invoice approver (management role, or has
     * invoices assigned to approve) and how many wait for them.
     */
    public function summary()
    {
        if (!$user = $this->user()) return $this->unauth();
        try {
            $pending = (int) DB::table('goods_out')->where('store_id', $user->store_id)->where('approver_id', $user->id)
                ->where('status', 5)->whereNull('deleted_at')->count();
            // (2026-12-06) the "Invoice approval" program of the user's app access; with no list yet, the web role's management flag
            $isMgmt = \App\Services\AppAccess::has($user, \App\Services\AppAccess::INVOICE_APPROVAL)
                ?? DB::table('users')->join('user_rol', 'user_rol.id', '=', 'users.rol_id')
                    ->where('users.id', $user->id)->where('user_rol.is_management', 1)->whereNull('user_rol.deleted_at')->exists();
            // invoices assigned to the user to approve always show, so none get stuck
            return $this->ok(['is_approver' => $isMgmt || $pending > 0, 'pending_count' => $pending]);
        } catch (\Throwable $e) {
            return $this->fail($e, 'Could not load approvals');
        }
    }

    /** GET invoice-approvals?tab=pending|done  - pending: waiting for me; done: what I approved / rejected (60 days) */
    public function index(Request $request)
    {
        if (!$user = $this->user()) return $this->unauth();
        try {
            $tab = $request->input('tab', 'pending') === 'done' ? 'done' : 'pending';
            $q = DB::table('goods_out as g')
                ->leftJoin('customers as c', 'c.id', '=', 'g.customer_id')
                ->leftJoin('users as u', 'u.id', '=', 'g.user_id')
                ->where('g.store_id', $user->store_id)
                ->where('g.approver_id', $user->id)
                ->whereNull('g.deleted_at');
            if ($tab === 'pending') {
                $q->where('g.status', 5);
            } else {
                $since = now()->subDays(60);
                $q->where(function ($w) use ($since) {
                    $w->where(fn ($a) => $a->where('g.approval_status', '1')->where('g.approved_on', '>=', $since))
                      ->orWhere(fn ($r) => $r->whereNotNull('g.rejected_on')->where('g.rejected_on', '>=', $since));
                });
            }
            $rows = $q->orderByDesc('g.id')->limit(200)->get([
                'g.id', 'g.invoice_no', 'g.in_date', 'g.created_at', 'g.grand_total', 'g.bill_type', 'g.approval_reason',
                'g.status', 'g.approved_on', 'g.rejected_on', 'c.name as customer_name', 'c.code as customer_code',
                'u.name as created_by',
            ]);
            $dec = $this->decimals($user->store_id);

            $data = $rows->map(function ($r) use ($dec) {
                $reason = $r->approval_reason ?: 'cogs_exceeds_revenue';
                return [
                    'id' => (int) $r->id,
                    'invoice_no' => $r->invoice_no,
                    'date' => $r->in_date,
                    'sent_at' => $r->created_at ? date('Y-m-d H:i', strtotime($r->created_at)) : null,
                    'customer' => $r->customer_name,
                    'customer_code' => $r->customer_code,
                    'created_by' => $r->created_by,
                    'grand_total' => round((float) $r->grand_total, $dec),
                    'is_pos' => ($r->bill_type ?? '') === 'POS',
                    'reason' => $reason,
                    'reason_label' => self::REASONS[$reason][0] ?? 'Needs approval',
                    'state' => (int) $r->status === 5 ? 'pending' : ($r->rejected_on ? 'rejected' : 'approved'),
                    'decided_at' => $r->rejected_on ?: $r->approved_on,
                ];
            })->values();

            return $this->ok([
                'tab' => $tab,
                'pending_count' => $tab === 'pending' ? $data->count() : (int) DB::table('goods_out')->where('store_id', $user->store_id)
                    ->where('approver_id', $user->id)->where('status', 5)->whereNull('deleted_at')->count(),
                'currency_decimals' => $dec,
                'invoices' => $data,
            ]);
        } catch (\Throwable $e) {
            return $this->fail($e, 'Could not load approvals');
        }
    }

    /** GET invoice-approvals/{id} - everything the approver reviews (same figures as the web page) */
    public function show($id)
    {
        if (!$user = $this->user()) return $this->unauth();
        try {
            $master = GoodsOut::with('customers')->find($id);
            if (!$master || (int) $master->store_id !== (int) $user->store_id || (int) $master->approver_id !== (int) $user->id) {
                return $this->no('This invoice is not one of your approvals.', 404);
            }
            $d = app(MobizErpController::class)->sales_approvalData($master);
            $reason = $d['approvalReason'];
            $creator = DB::table('users')->where('id', $master->user_id)->value('name');
            // (2026-12-18) the approver sees the customer's ageing before every approval (the web shows it for credit ones)
            $aging = $d['aging'] ?? app(MobizErpController::class)->sales_customerAgingFor($master);

            return $this->ok([
                'id' => (int) $master->id,
                'invoice_no' => $master->invoice_no,
                'date' => $master->in_date,
                'is_pos' => ($master->bill_type ?? '') === 'POS',
                'state' => (int) $master->status === 5 ? 'pending' : ($master->rejected_on ? 'rejected' : ((string) $master->approval_status === '1' ? 'approved' : 'closed')),
                'customer' => [
                    'id' => (int) $master->customer_id,
                    'name' => optional($master->customers)->name,
                    'code' => optional($master->customers)->code,
                ],
                'created_by' => $creator,
                'narration' => $master->narration ?? null,
                'reason' => $reason,
                'reason_label' => self::REASONS[$reason][0] ?? 'Needs approval',
                'reason_text' => self::REASONS[$reason][1] ?? 'This invoice needs approval before it is posted.',
                'confirm_text' => self::CONFIRM[$reason] ?? 'This posts the invoice even though the cost is above the sale price.',
                'credit_note' => $d['creditNote'],
                'aging' => $aging ? [
                    'credit_limit' => $aging['credit_limit'],
                    'credit_days' => $aging['credit_days'],
                    'total_outstanding' => $aging['total'],
                    'overdue' => $aging['overdue'],
                    'buckets' => collect($aging['buckets'])->map(fn ($v, $k) => ['label' => $k . ' days', 'amount' => $v])->values(),
                    'oldest_open' => collect($aging['oldest'])->map(fn ($r) => [
                        'invoice_no' => $r['invoice_no'], 'date' => $r['date'], 'age_days' => (int) $r['age'], 'open' => $r['open'],
                    ])->values(),
                    // (2026-12-18) every open item, as the Aging Report's detail view (credits too)
                    'open_count' => (int) ($aging['open_count'] ?? 0),
                    'items' => collect($aging['items'] ?? [])->map(fn ($r) => [
                        'invoice_no' => $r['invoice_no'], 'date' => $r['date'], 'age_days' => (int) $r['age'], 'bucket' => str_replace('–', '-', (string) $r['bucket']) . ' days',
                        'open' => $r['open'], 'due_date' => $r['due'], 'overdue' => (bool) $r['overdue'], 'this' => (bool) $r['this'],
                    ])->values(),
                ] : null,
                'lines' => collect($d['lines'])->map(fn ($l) => [
                    'product' => $l['name'],
                    'type' => $l['type'],
                    'quantity' => (float) $l['quantity'],
                    'rate' => (float) $l['mrp'],
                    'revenue' => $l['revenue'],
                    'cost' => $l['cost'],
                    'margin' => $l['margin'],
                    'is_loss' => (bool) $l['is_loss'],
                    'zero_revenue' => (bool) $l['zero_revenue'],
                ])->values(),
                'totals' => [
                    'sales' => $d['totalSales'],
                    'discount' => $d['discountAmount'],
                    'net_sales' => $d['netSales'],
                    'cost' => $d['totalCost'],
                    'margin' => $d['totalMargin'],
                    'vat' => $d['vatAmount'],
                    'grand_total' => round((float) $master->grand_total, $d['currencyDecimals']),
                ],
                'currency_decimals' => $d['currencyDecimals'],
                // a line at rate 0 can never be posted: the app shows Reject only
                'can_approve' => (int) $master->status === 5 && !$d['hasZeroRevenueLine'],
                'can_reject' => (int) $master->status === 5,
                'approve_blocked_reason' => $d['hasZeroRevenueLine'] ? 'A line has a sale rate of 0, so this invoice cannot be posted. Reject it and correct the invoice.' : null,
            ]);
        } catch (\Throwable $e) {
            return $this->fail($e, 'Could not load the invoice');
        }
    }

    /** POST invoice-approvals/{id}/approve  { "remarks": "..." } */
    public function approve(Request $request, $id)
    {
        if (!$user = $this->user()) return $this->unauth();
        $master = GoodsOut::find($id);
        if (!$master || (int) $master->store_id !== (int) $user->store_id) {
            return $this->no('Invoice not found.', 404);
        }
        try {
            $msg = app(MobizErpController::class)->sales_approveInvoiceCore($master, (string) $request->input('remarks', ''));
            return $this->ok(['id' => (int) $master->id, 'invoice_no' => $master->invoice_no, 'state' => 'approved'], $msg);
        } catch (\Throwable $e) {
            Log::warning('App invoice approve refused / failed', ['invoice_id' => $master->id, 'user_id' => $user->id, 'error' => $e->getMessage()]);
            return $this->no($e->getMessage(), 422);
        }
    }

    /** POST invoice-approvals/{id}/reject  { "reason": "..." } */
    public function reject(Request $request, $id)
    {
        if (!$user = $this->user()) return $this->unauth();
        $master = GoodsOut::find($id);
        if (!$master || (int) $master->store_id !== (int) $user->store_id) {
            return $this->no('Invoice not found.', 404);
        }
        try {
            $msg = app(MobizErpController::class)->sales_rejectInvoiceCore($master, (string) $request->input('reason', ''), $request);
            return $this->ok(['id' => (int) $master->id, 'invoice_no' => $master->invoice_no, 'state' => 'rejected'], $msg);
        } catch (\Throwable $e) {
            Log::warning('App invoice reject refused / failed', ['invoice_id' => $master->id, 'user_id' => $user->id, 'error' => $e->getMessage()]);
            return $this->no($e->getMessage(), 422);
        }
    }

    // ---------------------------------------------------------------------------------------------------------------

    private function user()
    {
        try {
            return Auth::guard('api')->user();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function decimals($storeId): int
    {
        return (int) (DB::table('currency')->where('store_id', $storeId)->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
    }

    private function ok($data, string $message = '')
    {
        return response()->json(['success' => true, 'data' => $data, 'messages' => $message !== '' ? [$message] : []]);
    }

    private function no(string $message, int $status)
    {
        return response()->json(['success' => false, 'data' => new \stdClass(), 'messages' => [$message]], $status);
    }

    private function unauth()
    {
        return $this->no('Please log in again.', 401);
    }

    private function fail(\Throwable $e, string $what)
    {
        Log::error('App invoice approvals: ' . $what . ': ' . $e->getMessage(), ['trace' => substr($e->getTraceAsString(), 0, 1500)]);
        return $this->no($what . ': ' . $e->getMessage(), 500);
    }
}
