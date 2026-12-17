<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-05) Sales orders, stage 2: one Deliveries board for the warehouse and delivery steps, instead of
 * Create PickList / Delivery Note / Delivery Schedule / Delivery Reschedule / Invoice Confirmation / DN Cancel.
 * Each tab is a queue, and its button does the step with the same save as before:
 *   pick      open orders not on a pick list          -> Create pick list   (sale-to-picklist.store, order_id[id])
 *   deliver   pick lists without a live delivery note -> Create DN          (delivery-note/{pick list}/edit, unchanged)
 *   schedule  delivery notes with no delivery date    -> Schedule           (sale-to-schedule.store, sales_id[dn], driver, date)
 *   out       scheduled, not delivered yet            -> Reschedule         (same save)
 *   invoice   delivery notes not invoiced yet         -> Confirm invoice    (sale-to-confirm?orders[]=so|dn|pl, unchanged)
 * Cancelling a delivery note is here too (cancel()), with checks the old link did not have.
 */
class DeliveriesController extends Controller
{
    public const TABS = ['pick' => 'To pick', 'deliver' => 'To deliver', 'schedule' => 'To schedule', 'out' => 'Out for delivery', 'invoice' => 'To invoice'];

    private function sid(): int { return (int) Auth::user()->store_id; }

    public static function version(int $sid): int { return (int) Cache::get('deliv:v:' . $sid, 0); }
    public static function bump(?int $sid = null): void
    {
        $sid = $sid ?: (int) Auth::user()->store_id;
        Cache::forever('deliv:v:' . $sid, self::version($sid) + 1);
        if (class_exists(SalesOrderDeskController::class)) { try { SalesOrderDeskController::bump($sid); } catch (\Throwable $e) {} }
    }

    public function index(Request $request)
    {
        $sid = $this->sid();
        return view('deliveries.index', [
            'tab' => array_key_exists((string) $request->tab, self::TABS) ? $request->tab : 'pick',
            'tabs' => self::TABS,
            'users' => User::SalesPeople()->orderBy('name')->get(['id', 'name']),
            'drivers' => User::Driver()->Store()->orderBy('name')->get(['id', 'name']),
            'dec' => (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2),
        ]);
    }

    /** every queue of the company, as plain rows (kept a minute; any step done on the board starts afresh) */
    private function queues(int $sid, bool $fresh): array
    {
        $key = 'deliv:' . $sid . ':' . self::version($sid);
        if ($fresh) Cache::forget($key);
        return Cache::remember($key, 60, function () use ($sid) {
            $has = fn ($c) => Schema::hasColumn('goods_out_order', $c);
            $sched = $has('scheduled_date') ? 'scheduled_date' : 'schedule_date';

            // (2026-12-07, 2nd pass) one query per queue. The first pass read the open orders' ids and then asked for
            // their lines / pick lists 1000-2000 ids at a time: company 16 has thousands of orders never closed, so
            // that was 20+ queries of about a second each (avg 5-6 s a refresh). Joined from the open orders, MySQL
            // reads each table once.
            // (2026-12-07, 3rd pass) "open" also means something is still not invoiced, as on the Sales orders desk:
            // close_status is only set when an order is closed by hand, so company 16 had 15,000+ finished orders
            // (2025-2026) still counted as open and read on every refresh. Uses index idx_godd_open_cov.
            // (2026-12-10) the open orders' ids come from the open LINES (OpenOrders, index on is_open): checking the lines
            // of every order whose header says open was 15,547 lookups for ~3,200 real ones (EXPLAIN, SQL 60)
            $openIds = \App\Support\OpenOrders::ids($sid);
            $open = fn ($q) => $q->where('o.store_id', $sid)->whereNull('o.deleted_at')->where('o.status', '!=', 0)->where('o.close_status', 0)
                ->when($openIds !== null, fn ($x) => $x->whereIn('o.id', $openIds ?: [0]),
                    fn ($x) => $x->whereExists(fn ($y) => $y->select(DB::raw(1))->from('goods_out_order_detail as ux')->whereColumn('ux.goods_out_id', 'o.id')
                        ->whereNull('ux.deleted_at')->where('ux.quantity', '>', 0)->whereRaw('COALESCE(ux.invoiced_quantity, 0) < ux.quantity')));

            // pick: open orders not on a pick list (as Orders to pick); an order with no lines has nothing to pick
            $pick = $open(DB::table('goods_out_order as o'))->where('o.convert_to_picklist', 0)
                ->join('goods_out_order_detail as l', fn ($j) => $j->on('l.goods_out_id', '=', 'o.id')->whereNull('l.deleted_at'))
                ->groupBy('o.id', 'o.invoice_no', 'o.in_date', 'o.grand_total', 'o.user_id', 'o.customer_id', 'o.' . $sched)
                ->selectRaw('o.id, o.invoice_no, o.in_date, o.grand_total, o.user_id, o.customer_id, o.' . $sched . ' sched, COUNT(*) n, COALESCE(SUM(l.quantity),0) q')
                ->orderByDesc('o.id')->get();

            // deliver: live pick lists without a live delivery note, one row per pick list + open order
            $deliver = $open(DB::table('goods_out_order as o'))
                ->join('pick_list_detail as d', 'd.so_id', '=', 'o.id')
                ->join('pick_list as pl', 'pl.id', '=', 'd.goods_out_id')
                ->whereNull('d.deleted_at')->where('d.status', 1)
                ->where('pl.store_id', $sid)->whereNull('pl.deleted_at')->where('pl.status', 1)
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('delivery_note as dn')->whereColumn('dn.picklist_id', 'pl.id')
                    ->where('dn.status', 1)->whereNull('dn.deleted_at'))
                ->groupBy('pl.id', 'pl.invoice_no', 'pl.in_date', 'pl.picking_status', 'pl.user_id', 'o.id', 'o.invoice_no', 'o.customer_id', 'o.user_id', 'o.' . $sched)
                ->selectRaw('pl.id pl_id, pl.invoice_no pl_no, pl.in_date pl_date, pl.picking_status, pl.user_id pl_user, o.id so_id, o.invoice_no so_no, o.customer_id,
                    o.user_id, o.' . $sched . ' sched, COUNT(*) n, COALESCE(SUM(d.quantity),0) q')
                ->orderByDesc('pl.id')->get();

            // delivery notes not invoiced yet (schedule / out / invoice)
            $dnCols = ['dn.id', 'dn.invoice_no as dn_no', 'dn.in_date', 'dn.so_id', 'dn.picklist_id', 'dn.driver_id', 'dn.schedule_date', 'dn.deliverd', 'dn.invoice_id',
                'o.invoice_no as so_no', 'o.customer_id', 'o.user_id', 'o.grand_total', 'pl.invoice_no as pl_no'];
            $dns = DB::table('delivery_note as dn')->join('goods_out_order as o', 'o.id', '=', 'dn.so_id')
                ->leftJoin('pick_list as pl', 'pl.id', '=', 'dn.picklist_id')
                ->where('dn.store_id', $sid)->where('o.store_id', $sid)->where('dn.status', 1)->whereNull('dn.deleted_at')->where('dn.convert_to_sale', 0)
                ->where('o.status', '!=', 0)->where('o.close_status', 0)
                ->orderByDesc('dn.id')->get($dnCols);

            // (2026-12-17) each delivery note's own value: its pick lines' delivered qty at the order line's price (incl. VAT).
            // The order's whole value was shown on every note, so two notes of one order looked like twice the order
            $dnVal = [];
            $pls = $dns->pluck('picklist_id')->filter()->unique()->values();
            if ($pls->isNotEmpty()) {
                $qty = Schema::hasColumn('pick_list_detail', 'delivered_qty') ? 'COALESCE(d.delivered_qty, d.quantity)' : 'd.quantity';
                foreach ($pls->chunk(1000) as $ch) {
                    $rows = DB::table('pick_list_detail as d')->join('goods_out_order_detail as l', 'l.id', '=', 'd.so_detail_id')
                        ->whereIn('d.goods_out_id', $ch->values())->whereNull('d.deleted_at')->where('d.status', 1)
                        ->groupBy('d.goods_out_id', 'd.so_id')
                        ->selectRaw("d.goods_out_id pl, d.so_id so, SUM($qty * COALESCE(l.amount, 0) / NULLIF(l.quantity, 0)) v")->get();
                    foreach ($rows as $x) $dnVal[$x->pl . '|' . $x->so] = (float) $x->v;
                }
            }

            $names = function ($ids, $table) { return DB::table($table)->whereIn('id', collect($ids)->filter()->unique()->values()->all() ?: [0])->pluck('name', 'id'); };
            $cust = DB::table('customers')->whereIn('id', $pick->pluck('customer_id')->merge($deliver->pluck('customer_id'))->merge($dns->pluck('customer_id'))->filter()->unique()->values()->all() ?: [0])
                ->get(['id', 'name', 'code'])->keyBy('id');
            $users = $names($pick->pluck('user_id')->merge($deliver->pluck('user_id'))->merge($dns->pluck('user_id'))->merge($dns->pluck('driver_id')), 'users');
            $d = fn ($v) => $v ? substr((string) $v, 0, 10) : null;

            $out = ['pick' => [], 'deliver' => [], 'schedule' => [], 'out' => [], 'invoice' => []];
            foreach ($pick as $o) {
                $c = $cust[$o->customer_id] ?? null;
                $out['pick'][] = ['id' => $o->id, 'so_id' => $o->id, 'so' => $o->invoice_no, 'date' => $d($o->in_date), 'customer' => $c->name ?? '—', 'code' => $c->code ?? null,
                    'user_id' => (int) $o->user_id, 'user' => $users[$o->user_id] ?? null, 'due' => $d($o->sched), 'lines' => (int) $o->n, 'qty' => (float) $o->q,
                    'value' => (float) $o->grand_total];
            }
            foreach ($deliver as $r) {
                $c = $cust[$r->customer_id] ?? null;
                $out['deliver'][] = ['id' => $r->pl_id . '-' . $r->so_id, 'pl_id' => $r->pl_id, 'pl' => $r->pl_no, 'date' => $d($r->pl_date), 'so_id' => $r->so_id, 'so' => $r->so_no,
                    'customer' => $c->name ?? '—', 'code' => $c->code ?? null, 'user_id' => (int) $r->user_id, 'user' => $users[$r->user_id] ?? null, 'due' => $d($r->sched),
                    'picked' => strtoupper((string) $r->picking_status) === 'Y', 'lines' => (int) $r->n, 'qty' => (float) $r->q];
            }
            foreach ($dns as $r) {
                $c = $cust[$r->customer_id] ?? null;
                $row = ['id' => $r->id, 'dn' => $r->dn_no, 'date' => $d($r->in_date), 'so_id' => $r->so_id, 'so' => $r->so_no, 'pl_id' => $r->picklist_id, 'pl' => $r->pl_no,
                    'customer' => $c->name ?? '—', 'code' => $c->code ?? null, 'user_id' => (int) $r->user_id, 'user' => $users[$r->user_id] ?? null,
                    'driver_id' => (int) $r->driver_id, 'driver' => $r->driver_id ? ($users[$r->driver_id] ?? null) : null, 'due' => $d($r->schedule_date),
                    'delivered' => (int) $r->deliverd === 1, 'value' => round($dnVal[$r->picklist_id . '|' . $r->so_id] ?? (float) $r->grand_total, 2), 'order_value' => (float) $r->grand_total, 'key' => $r->so_id . '|' . $r->id . '|' . $r->picklist_id];
                $out['invoice'][] = $row;
                if (!$row['delivered'] && empty($r->invoice_id)) $out[$r->schedule_date ? 'out' : 'schedule'][] = $row;
            }
            return $out;
        });
    }

    public function rows(Request $request)
    {
        $sid = $this->sid();
        $tab = array_key_exists((string) $request->tab, self::TABS) ? $request->tab : 'pick';
        $all = $this->queues($sid, $request->boolean('fresh'));
        $today = Carbon::today()->toDateString();
        $q = mb_strtolower(trim((string) $request->input('q', '')));
        $uid = (int) $request->input('user_id');
        $drv = (int) $request->input('driver_id');
        $when = (string) $request->input('when', '');

        $list = collect($all[$tab])->map(function ($r) use ($today, $tab) {
            $r['late'] = $r['due'] && $r['due'] < $today && $tab !== 'invoice';
            $r['today'] = $r['due'] === $today;
            return $r;
        });
        if ($uid) $list = $list->where('user_id', $uid);
        if ($drv && in_array($tab, ['out', 'invoice'], true)) $list = $list->where('driver_id', $drv);
        // (2026-12-07) the When filter is hidden on To invoice (no "late" there), so it must not apply there: a
        // 'today' / 'late' choice kept from another tab emptied the To invoice list while its count showed 4
        if ($tab !== 'invoice' && $when === 'today') $list = $list->where('today', true);
        if ($tab !== 'invoice' && $when === 'late') $list = $list->where('late', true);
        if ($q !== '') {
            $list = $list->filter(fn ($r) => str_contains(mb_strtolower(implode(' ', array_filter([$r['so'] ?? '', $r['pl'] ?? '', $r['dn'] ?? '', $r['customer'] ?? '', $r['code'] ?? '', $r['user'] ?? '', $r['driver'] ?? '']))), $q));
        }
        // (2026-12-07) default: newest first (by id, descending) on every tab; a clicked column sorts by it,
        // newest first among equal values
        $sort = (string) $request->input('sort', 'id');
        $dir = $request->input('dir', $sort === 'id' ? 'desc' : 'asc') === 'desc' ? -1 : 1;
        $idOf = fn ($r) => isset($r['pl_id'], $r['so_id']) && !isset($r['dn']) ? [(int) $r['pl_id'], (int) $r['so_id']] : [(int) $r['id'], 0];
        $list = $list->sort(function ($a, $b) use ($sort, $dir, $idOf) {
            $byId = $idOf($b) <=> $idOf($a);   // newest first
            if ($sort === 'id') return $dir === -1 ? $byId : -$byId;
            $k = fn ($r) => $sort === 'date' ? ($r['date'] ?? '') : ($sort === 'customer' ? mb_strtolower($r['customer']) : ($r['due'] ?? '9999-12-31') . ($r['date'] ?? ''));
            return ($dir * strcmp($k($a), $k($b))) ?: $byId;
        })->values();

        $per = min(200, max(10, (int) $request->input('per', 50)));
        $page = max(1, (int) $request->input('page', 1));
        $counts = [];
        foreach (self::TABS as $t => $_) $counts[$t] = count($all[$t]);
        $outRows = collect($all['out']);
        $dec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
        return response()->json([
            'rows' => $list->slice(($page - 1) * $per, $per)->values(), 'total' => $list->count(), 'page' => $page, 'per' => $per, 'counts' => $counts,
            'kpi' => [
                'today' => $outRows->filter(fn ($r) => $r['due'] === $today)->count(),
                'late' => $outRows->filter(fn ($r) => $r['due'] && $r['due'] < $today)->count(),
                'inv_v' => round(collect($all['invoice'])->sum('value'), $dec),
                'unpicked' => collect($all['deliver'])->where('picked', false)->count(),
            ],
        ]);
    }

    /** cancel a delivery note not invoiced yet: its quantities go back to "to deliver" and the pick list waits for a new DN */
    public function cancel($id)
    {
        $sid = $this->sid();
        $dn = DB::table('delivery_note')->where('id', (int) $id)->where('store_id', $sid)->whereNull('deleted_at')->first();
        if (!$dn) abort(404);
        if ((int) $dn->status === 0) return back()->with('error', 'Delivery note ' . $dn->invoice_no . ' is already cancelled.');
        // (2026-12-16) a direct delivery's note: cancelling it alone left its goods receipt and stock in the Direct Delivery
        // warehouse; Undo on the Direct deliveries list reverses all of it
        if (Schema::hasTable('direct_deliveries') && DB::table('direct_deliveries')->where('dn_id', $dn->id)->where('status', 1)->exists()) {
            return back()->with('error', 'Delivery note ' . $dn->invoice_no . ' is a direct delivery: use Undo on the Direct deliveries list (it also reverses the goods receipt and stock).');
        }
        if ((int) $dn->convert_to_sale === 1 || !empty($dn->invoice_id)) {
            // (2026-12-14) invoiced only while the linked invoice is live: one cancel path left invoice_id pointing
            // at the cancelled invoice (status 0), so a DN whose invoice was cancelled could not be cancelled
            $inv = (int) $dn->invoice_id > 0
                ? DB::table('goods_out')->where('id', (int) $dn->invoice_id)->first(['id', 'invoice_no', 'status', 'deleted_at'])
                : null;
            $live = $inv && $inv->deleted_at === null && (int) $inv->status !== 0;
            if ($live || ((int) $dn->invoice_id <= 0 && (int) $dn->convert_to_sale === 1)) {
                return back()->with('error', 'Delivery note ' . $dn->invoice_no . ' is invoiced'
                    . ($live ? ' on ' . $inv->invoice_no : '') . '. Cancel the invoice first (Sales return / invoice cancel).');
            }
            // the invoice is cancelled: clear the stale link, then cancel as usual
            DB::table('delivery_note')->where('id', $dn->id)->update(['invoice_id' => 0, 'convert_to_sale' => 0, 'updated_at' => now()]);
        }
        DB::transaction(function () use ($dn) {
            // the delivered quantity of each line of this DN (pick_list_detail.delivered_qty, written when the DN was made);
            // the old link took each line's whole ordered quantity off, which went below 0 after a part delivery
            $lines = DB::table('pick_list_detail')->where('goods_out_id', $dn->picklist_id)->where('so_id', $dn->so_id)->whereNull('deleted_at')->get();
            $hasDelivered = Schema::hasColumn('pick_list_detail', 'delivered_qty');
            foreach ($lines as $l) {
                if (!$l->so_detail_id) continue;
                $sub = $hasDelivered && $l->delivered_qty !== null ? (float) $l->delivered_qty : (float) $l->quantity;
                DB::table('goods_out_order_detail')->where('id', $l->so_detail_id)
                    ->update(['approved_quantity' => DB::raw('GREATEST(COALESCE(approved_quantity,0) - ' . $sub . ', 0)')]);
            }
            if ($hasDelivered) DB::table('pick_list_detail')->where('goods_out_id', $dn->picklist_id)->where('so_id', $dn->so_id)->whereNull('deleted_at')->update(['delivered_qty' => 0]);
            DB::table('delivery_note')->where('id', $dn->id)->update(['status' => 0, 'updated_at' => now()]);
        });
        try { \App\Models\AuditLog::saveaccount((string) $dn->invoice_no, (int) $dn->so_id, 'Delivery note ' . $dn->invoice_no . ' cancelled', 'DN cancelled', 'Sales Order'); } catch (\Throwable $e) {}
        Cache::forget('backorders:' . $sid);
        self::bump($sid);
        return back()->with('success', 'Delivery note ' . $dn->invoice_no . ' cancelled. Its pick list is back under "To deliver".');
    }

    /** old addresses: open the board on the matching tab (keeping the message of a save that sent the user there) */
    private function to(string $tab)
    {
        session()->reflash();
        self::bump();
        return redirect()->route('deliveries', ['tab' => $tab]);
    }
    public function legacyPick() { return $this->to('pick'); }
    public function legacyDeliver(Request $request) { if ($request->ajax() || $request->has('draw')) abort(410); return $this->to('deliver'); }
    public function legacySchedule() { return $this->to('schedule'); }
    public function legacyOut() { return $this->to('out'); }
    public function legacyInvoice() { return $this->to('invoice'); }
}
