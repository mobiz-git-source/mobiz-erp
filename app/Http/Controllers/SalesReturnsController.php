<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-05) Sales orders, stage 4: one Sales returns page instead of "SO Return" and "SO Return Cancel".
 * Draft (status 1) -> Confirmed (2, posted) -> Reversed (0 with a reversal number); a draft can be Cancelled (0).
 * The saves are the ones the old pages used: so-return/create + store, so-return/edit/{id} + update + confirm,
 * so-return/reversal/{id} (after check-sales-return-cancellable). Only cancelling a draft is here, as a POST with a
 * company check (the old GET link had none).
 */
class SalesReturnsController extends Controller
{
    public const STATES = ['draft' => 'Draft', 'confirmed' => 'Confirmed', 'reversed' => 'Reversed', 'cancelled' => 'Cancelled'];

    private function sid(): int { return (int) Auth::user()->store_id; }
    private function dec(): int { return (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2); }

    public function index(Request $request)
    {
        return view('sales-returns.index', [
            'state' => array_key_exists((string) $request->state, self::STATES) ? $request->state : 'all',
            'users' => User::Store()->orderBy('name')->get(['id', 'name']),
            'from' => now()->subMonths(3)->toDateString(), 'to' => now()->toDateString(), 'dec' => $this->dec(),
        ]);
    }

    private function stateSql(): string
    {
        $rev = Schema::hasColumn('so_return', 'reversal_invoice_no') ? "COALESCE(r.reversal_invoice_no, '') <> ''" : '0';
        return "CASE WHEN r.status = 1 THEN 'draft' WHEN r.status = 2 THEN 'confirmed' WHEN r.status = 0 AND $rev THEN 'reversed' ELSE 'cancelled' END";
    }

    public function rows(Request $request)
    {
        $sid = $this->sid();
        $state = (string) $request->input('state', 'all');
        $q = trim((string) $request->input('q', ''));
        $from = $request->input('from') ?: now()->subMonths(3)->toDateString();
        $to = $request->input('to') ?: now()->toDateString();
        $uid = (int) $request->input('user_id');
        $st = $this->stateSql();

        // drafts are listed whatever their date (they are waiting for someone); the rest for the dates chosen
        $base = DB::table('so_return as r')->leftJoin('customers as c', 'c.id', '=', 'r.customer_id')
            ->where('r.store_id', $sid)->whereNull('r.deleted_at')
            ->where(fn ($w) => $w->where('r.status', 1)->orWhereBetween('r.in_date', [$from, $to . ' 23:59:59']))
            ->when($uid > 0, fn ($x) => $x->where('r.user_id', $uid));
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $base->where(fn ($w) => $w->where('r.invoice_no', 'like', $like)->orWhere('c.name', 'like', $like)->orWhere('c.code', 'like', $like));
        }
        $counts = (clone $base)->selectRaw("$st AS s, COUNT(*) n, COALESCE(SUM(r.grand_total),0) v")->groupByRaw($st)->get()->keyBy('s');
        $list = clone $base;
        if (array_key_exists($state, self::STATES)) $list->whereRaw("$st = ?", [$state]);

        $sort = ['date' => 'r.in_date', 'no' => 'r.id', 'value' => 'r.grand_total', 'customer' => 'c.name'][$request->input('sort')] ?? 'r.id';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $per = min(100, max(10, (int) $request->input('per', 25)));
        $page = max(1, (int) $request->input('page', 1));
        $total = (clone $list)->count();
        $cols = ['r.id', 'r.invoice_no', 'r.in_date', 'r.grand_total', 'r.total_tax', 'r.user_id', 'r.customer_id', 'c.name as customer', 'c.code'];
        foreach (['reversal_invoice_no', 'cancel_reason', 'cancelled_at'] as $c) if (Schema::hasColumn('so_return', $c)) $cols[] = 'r.' . $c;
        $rows = $list->orderBy($sort, $dir)->orderByDesc('r.id')->offset(($page - 1) * $per)->limit($per)->selectRaw("$st AS state")->addSelect($cols)->get();
        $lines = DB::table('so_return_detail')->whereIn('goods_out_id', $rows->pluck('id')->all() ?: [0])->whereNull('deleted_at')
            ->groupBy('goods_out_id')->selectRaw('goods_out_id, COUNT(*) n')->pluck('n', 'goods_out_id');
        $un = DB::table('users')->whereIn('id', $rows->pluck('user_id')->filter()->unique()->all() ?: [0])->pluck('name', 'id');
        $dec = $this->dec();
        $c = fn ($k, $f) => $f === 'n' ? (int) ($counts[$k]->n ?? 0) : round((float) ($counts[$k]->v ?? 0), $dec);
        return response()->json([
            'rows' => $rows->map(fn ($r) => [
                'id' => $r->id, 'no' => $r->invoice_no, 'date' => $r->in_date ? Carbon::parse($r->in_date)->format('d-M-Y') : '', 'state' => $r->state,
                'customer' => $r->customer ?? '—', 'code' => $r->code, 'user' => $un[$r->user_id] ?? null, 'value' => (float) $r->grand_total, 'vat' => (float) $r->total_tax,
                'lines' => (int) ($lines[$r->id] ?? 0), 'reversal' => $r->reversal_invoice_no ?? null, 'reason' => $r->cancel_reason ?? null,
                'in_date' => $r->in_date ? substr((string) $r->in_date, 0, 10) : null,
            ]),
            'total' => $total, 'page' => $page, 'per' => $per,
            'counts' => ['draft' => $c('draft', 'n'), 'confirmed' => $c('confirmed', 'n'), 'reversed' => $c('reversed', 'n'), 'cancelled' => $c('cancelled', 'n'),
                'all' => array_sum(array_map(fn ($x) => (int) $x->n, $counts->all()))],
            'kpi' => ['draft_v' => $c('draft', 'v'), 'confirmed_v' => $c('confirmed', 'v'), 'reversed_v' => $c('reversed', 'v'),
                'customers' => (int) (clone $base)->where('r.status', 2)->distinct()->count('r.customer_id')],
        ]);
    }

    /** cancel a draft (nothing was posted): status 0, as the old link did, with the company check it lacked */
    public function cancelDraft($id)
    {
        $r = DB::table('so_return')->where('id', (int) $id)->where('store_id', $this->sid())->whereNull('deleted_at')->first();
        if (!$r) abort(404);
        if ((int) $r->status !== 1) {
            return back()->with('error', 'Return ' . $r->invoice_no . ' is not a draft. A confirmed return is reversed (it posts back), not cancelled.');
        }
        $upd = ['status' => 0, 'updated_at' => now()];
        if (Schema::hasColumn('so_return', 'cancelled_at')) $upd['cancelled_at'] = now();
        DB::table('so_return')->where('id', $r->id)->update($upd);
        try { \App\Models\AuditLog::saveaccount((string) $r->invoice_no, (int) $r->id, 'Draft cancelled', 'SO Return draft cancelled', 'SO Return'); } catch (\Throwable $e) {}
        return back()->with('success', 'Draft return ' . $r->invoice_no . ' cancelled.');
    }

    /** old addresses */
    public function legacyList() { session()->reflash(); return redirect()->route('sales-returns'); }
    public function legacyCancelList() { session()->reflash(); return redirect()->route('sales-returns', ['state' => 'confirmed']); }
}
