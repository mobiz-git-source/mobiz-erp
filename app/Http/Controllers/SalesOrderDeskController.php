<?php

namespace App\Http\Controllers;

use App\Models\GoodsOutOrder;
use App\Models\GoodsOutOrderDetail;
use App\Models\ProductType;
use App\Models\StoreSettings;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-05) Sales orders, stage 1 of the rebuild: one order desk instead of "SO", "Edit SO" and "Close SO".
 *  - index() / rows(): every order with where it stands, from its own documents (same rule as the SO dashboard):
 *      new        - not on a pick list yet
 *      picking    - on a pick list, no live delivery note yet
 *      to_invoice - a live delivery note not turned into an invoice yet
 *      part       - invoiced in part, order still open
 *      done       - everything invoiced          closed / cancelled - by their own flags
 *    Open orders are listed whatever their date; invoiced, closed and cancelled ones for the dates chosen.
 *  - create() / edit(): one order builder. It posts the same fields to the same saves as before
 *    (sales-order.store / sales-order.update), so numbering, stock checks and integrations stay as they were.
 *  - customer(): the customer's terms, balance, overdue and last orders, for the builder.
 *  - close() / cancel(): with checks (cancel only before any pick list, delivery note or invoice).
 */
class SalesOrderDeskController extends Controller
{
    public const STAGES = [
        'new' => ['Waiting for pick list', 'amber'], 'picking' => ['On a pick list', 'blue'], 'to_invoice' => ['Delivered, to invoice', 'violet'],
        'part' => ['Part invoiced', 'blue'], 'done' => ['Invoiced', 'good'], 'closed' => ['Closed', 'mute'], 'cancelled' => ['Cancelled', 'bad'],
    ];
    private const OPEN = ['new', 'picking', 'to_invoice', 'part'];

    private function sid(): int { return (int) Auth::user()->store_id; }

    private function dec(): int
    {
        return (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
    }

    /** the order of this company (or 404) */
    private function order($id)
    {
        return DB::table('goods_out_order')->where('id', (int) $id)->where('store_id', $this->sid())->whereNull('deleted_at')->first() ?? abort(404);
    }

    /** the documents and quantities that decide what can still be done to an order */
    public static function state(object $o): array
    {
        $pl = DB::table('pick_list_detail')->where('so_id', $o->id)->whereNull('deleted_at')->exists();
        $dnLive = DB::table('delivery_note')->where('so_id', $o->id)->where('status', 1)->whereNull('deleted_at')->exists();
        $inv = (float) DB::table('goods_out_order_detail')->where('goods_out_id', $o->id)->whereNull('deleted_at')->sum('invoiced_quantity');
        $open = (int) $o->status !== 0 && (int) ($o->close_status ?? 0) === 0;
        return [
            'pick_list' => $pl, 'dn' => $dnLive, 'invoiced' => $inv > 0,
            // like the old "Edit SO" list: not cancelled or closed, nothing delivered or invoiced (a pick list is fine:
            // the save moves its lines with the order)
            'can_edit' => $open && !$dnLive && $inv <= 0,
            'can_cancel' => $open && !$pl && !$dnLive && $inv <= 0,
            'can_close' => $open,
        ];
    }

    // ------------------------------------------------------------------ list

    public function index(Request $request)
    {
        $users = User::SalesPeople()->orderBy('name')->get(['id', 'name']);
        return view('sales-orders.index', [
            'users' => $users, 'dec' => $this->dec(), 'stages' => self::STAGES,
            'from' => now()->subMonths(3)->toDateString(), 'to' => now()->toDateString(),
            'tab' => in_array($request->tab, array_merge(['open', 'all', 'late'], array_keys(self::STAGES)), true) ? $request->tab : 'open',
            // (2026-12-09) opened from the dashboard: its filters come in the address (salesman, dates, customer, age)
            'init' => self::linkFilters($request),
        ]);
    }

    /** (2026-12-09) the filters a link can carry (the dashboard's cards and rows open the desk with them) */
    private static function linkFilters(Request $request): array
    {
        $date = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        $cid = (int) $request->input('customer_id');
        $aged = preg_match('/^(\d{1,5})-(\d{1,6})$/', (string) $request->input('aged'), $m) ? $m[1] . '-' . $m[2] : null;
        return array_filter([
            'user_id' => (int) $request->input('user_id') ?: null, 'q' => trim((string) $request->input('q', '')) ?: null,
            'from' => $date($request->input('from')), 'to' => $date($request->input('to')),
            'customer_id' => $cid ?: null,
            'customer' => $cid ? DB::table('customers')->where('id', $cid)->where('store_id', (int) Auth::user()->store_id)->value('name') : null,
            'aged' => $aged,
        ], fn ($v) => $v !== null);
    }

    public function rows(Request $request)
    {
        $sid = $this->sid();
        $tab = (string) $request->input('tab', 'open');
        $uid = (int) $request->input('user_id');
        $q = trim((string) $request->input('q', ''));
        $from = $request->input('from') ?: now()->subMonths(3)->toDateString();
        $to = $request->input('to') ?: now()->toDateString();
        $late = $request->boolean('late');
        $cid = (int) $request->input('customer_id');
        $aged = preg_match('/^(\d{1,5})-(\d{1,6})$/', (string) $request->input('aged'), $am) ? [(int) $am[1], (int) $am[2]] : null;
        $per = min(100, max(10, (int) $request->input('per', 25)));
        $page = max(1, (int) $request->input('page', 1));
        $has = fn ($c) => \Illuminate\Support\Facades\Schema::hasColumn('goods_out_order', $c);
        $schedCol = $has('scheduled_date') ? 'scheduled_date' : 'schedule_date';
        $poCol = $has('customer_order_no');

        $base = function () use ($sid, $uid, $q, $poCol, $cid) {
            $b = DB::table('goods_out_order as o')->where('o.store_id', $sid)->whereNull('o.deleted_at')
                ->when($uid > 0, fn ($x) => $x->where('o.user_id', $uid))
                ->when($cid > 0, fn ($x) => $x->where('o.customer_id', $cid));
            if ($q !== '') {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
                $custIds = DB::table('customers')->where('store_id', $sid)->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like))->limit(500)->pluck('id')->all();
                $b->where(function ($w) use ($like, $custIds, $poCol) {
                    $w->where('o.invoice_no', 'like', $like);
                    if ($poCol) $w->orWhere('o.customer_order_no', 'like', $like);
                    if ($custIds) $w->orWhereIn('o.customer_id', $custIds);
                });
            }
            return $b;
        };
        $cols = ['o.id', 'o.invoice_no', 'o.in_date', 'o.grand_total', 'o.user_id', 'o.customer_id', 'o.convert_to_picklist', 'o.status',
            'o.close_status', $poCol ? 'o.customer_order_no' : DB::raw('NULL as customer_order_no'),
            $has('currency_id') ? 'o.currency_id' : DB::raw('NULL as currency_id'), 'o.' . $schedCol . ' as sched'];
        $flags = function ($b) {
            return $b->selectRaw('EXISTS(SELECT 1 FROM pick_list_detail p WHERE p.so_id = o.id AND p.deleted_at IS NULL) AS has_pl')
                ->selectRaw('EXISTS(SELECT 1 FROM delivery_note dn WHERE dn.so_id = o.id AND dn.status = 1 AND dn.convert_to_sale = 0 AND dn.deleted_at IS NULL) AS dn_open')
                ->selectRaw('EXISTS(SELECT 1 FROM delivery_note dn WHERE dn.so_id = o.id AND dn.status = 1 AND dn.convert_to_sale = 1 AND dn.deleted_at IS NULL) AS dn_done')
                ->selectRaw('(SELECT SUM(CASE WHEN d.quantity > 0 THEN GREATEST(d.quantity - COALESCE(d.invoiced_quantity,0), 0) / d.quantity * d.amount ELSE 0 END)
                    FROM goods_out_order_detail d WHERE d.goods_out_id = o.id AND d.deleted_at IS NULL) AS rem')
                ->selectRaw('(SELECT COALESCE(SUM(d.quantity),0) FROM goods_out_order_detail d WHERE d.goods_out_id = o.id AND d.deleted_at IS NULL) AS q')
                ->selectRaw('(SELECT COALESCE(SUM(LEAST(COALESCE(d.invoiced_quantity,0), d.quantity)),0) FROM goods_out_order_detail d WHERE d.goods_out_id = o.id AND d.deleted_at IS NULL) AS iq')
                ->selectRaw('(SELECT COUNT(*) FROM goods_out_order_detail d WHERE d.goods_out_id = o.id AND d.deleted_at IS NULL) AS n_lines');
        };
        // (2026-12-08) also an order of zero value that nothing was invoiced from (no prices, only free items, or no
        // lines at all): it showed under Invoiced and could not be opened to fix it (SO17323)
        $openFilter = fn ($b) => $b->where('o.status', 1)->where('o.close_status', 0)
            ->where(fn ($w) => $w
                ->whereExists(fn ($x) => $x->select(DB::raw(1))->from('goods_out_order_detail as dx')->whereColumn('dx.goods_out_id', 'o.id')
                    ->whereNull('dx.deleted_at')->where('dx.quantity', '>', 0)->where('dx.amount', '>', 0)
                    ->whereRaw('COALESCE(dx.invoiced_quantity, 0) < dx.quantity'))
                ->orWhere(fn ($z) => $z
                    ->whereNotExists(fn ($x) => $x->select(DB::raw(1))->from('goods_out_order_detail as dz')->whereColumn('dz.goods_out_id', 'o.id')
                        ->whereNull('dz.deleted_at')->where(fn ($v) => $v->where('dz.amount', '>', 0)->orWhere('dz.invoiced_quantity', '>', 0)))
                    ->whereNotExists(fn ($x) => $x->select(DB::raw(1))->from('delivery_note as dnz')->whereColumn('dnz.so_id', 'o.id')
                        ->where('dnz.status', 1)->where('dnz.convert_to_sale', 1)->whereNull('dnz.deleted_at'))));

        // open orders: any date (same rule and indexes as the SO dashboard). Without a search they are kept a minute
        // (paging, tabs and sorting do not read them again); any save, close or cancel of an order starts afresh.
        // (2026-12-10) with the is_open index (SQL 61): the open orders come from their open lines and the zero-value
        // ones from one anti-join, then the flags / sums for just those orders in grouped queries. The single query
        // checked the lines of all 15,547 header-open orders and ran 7 subqueries per open order (EXPLAIN, SQL 60).
        $build = \App\Support\OpenOrders::ready()
            ? fn () => $this->openRows($sid, $base, $cols)
            : fn () => $flags($openFilter($base())->select($cols))->get();
        if ($q === '' && !$request->boolean('fresh')) {
            $open = Cache::remember('sodesk:' . $sid . ':' . self::version($sid) . ':' . $uid . ':' . $cid, 60, $build);
        } else {
            $open = $build();
        }
        $today = Carbon::today()->toDateString();
        foreach ($open as $o) {
            $o->stage = $o->dn_open ? 'to_invoice' : (($o->has_pl || (int) $o->convert_to_picklist === 1) && !$o->dn_done ? 'picking' : ($o->dn_done ? 'part' : 'new'));
            $o->remaining = $o->rem !== null ? (float) $o->rem : (float) $o->grand_total;
            $o->late = $o->sched && substr((string) $o->sched, 0, 10) < $today;
        }
        // (2026-12-09) the dashboard's age bands: open orders this many days old (from the order date). Only the open
        // list is narrowed; the invoiced / closed / cancelled tabs still leave every open order out.
        $openAll = $open;
        if ($aged) {
            $t0 = strtotime($today);
            $open = $open->filter(function ($o) use ($aged, $t0) {
                $age = $o->in_date ? max(0, intdiv($t0 - strtotime(substr((string) $o->in_date, 0, 10)), 86400)) : 0;
                return $age >= $aged[0] && $age <= $aged[1];
            })->values();
        }
        $counts = array_fill_keys(array_keys(self::STAGES), 0);
        foreach ($open as $o) $counts[$o->stage]++;
        $openIds = $openAll->pluck('id')->flip();

        // the rest, for the dates chosen: invoiced, closed, cancelled (one grouped count; rows only for those tabs)
        $rest = $base()->whereBetween('o.in_date', [$from, $to . ' 23:59:59']);
        $agg = (clone $rest)->selectRaw("SUM(o.status = 0) c, SUM(o.status != 0 AND o.close_status = 1) cl, COUNT(*) n,
                COALESCE(SUM(CASE WHEN o.status != 0 THEN o.grand_total ELSE 0 END),0) v")->first();
        $counts['cancelled'] = (int) ($agg->c ?? 0);
        $counts['closed'] = (int) ($agg->cl ?? 0);
        $openInRange = $openAll->filter(fn ($o) => substr((string) $o->in_date, 0, 10) >= $from && substr((string) $o->in_date, 0, 10) <= $to)->count();
        $counts['done'] = max(0, (int) ($agg->n ?? 0) - $counts['cancelled'] - $counts['closed'] - $openInRange);

        if (in_array($tab, self::OPEN, true) || $tab === 'open') {
            $list = $tab === 'open' ? $open : $open->where('stage', $tab);
            if ($late) $list = $list->where('late', true);
        } else {
            $b = $flags($rest->select($cols));
            if ($tab === 'cancelled') $b->where('o.status', 0);
            elseif ($tab === 'closed') $b->where('o.status', '!=', 0)->where('o.close_status', 1);
            elseif ($tab === 'done') $b->where('o.status', '!=', 0)->where('o.close_status', 0)->whereNotIn('o.id', $openIds->keys()->all() ?: [0]);
            $list = $b->orderByDesc('o.id')->limit(5000)->get();
            foreach ($list as $o) {
                if (isset($openIds[$o->id])) { $m = $openAll->firstWhere('id', $o->id); $o->stage = $m->stage; $o->remaining = $m->remaining; $o->late = $m->late; continue; }
                $o->stage = (int) $o->status === 0 ? 'cancelled' : ((int) $o->close_status === 1 ? 'closed' : 'done');
                $o->remaining = 0.0; $o->late = false;
            }
        }

        $sort = (string) $request->input('sort', 'date');
        $dir = $request->input('dir') === 'asc' ? 1 : -1;
        $key = ['date' => fn ($o) => sprintf('%s-%010d', substr((string) $o->in_date, 0, 10), $o->id), 'no' => fn ($o) => $o->id,
            'value' => fn ($o) => (float) $o->grand_total, 'remaining' => fn ($o) => (float) $o->remaining,
            'delivery' => fn ($o) => (string) ($o->sched ?: '9999')][$sort] ?? fn ($o) => $o->id;
        $list = $list->sort(fn ($a, $b) => $dir * ($key($a) <=> $key($b)))->values();

        $total = $list->count();
        $pageRows = $list->slice(($page - 1) * $per, $per)->values();
        $cn = DB::table('customers')->whereIn('id', $pageRows->pluck('customer_id')->filter()->unique()->all() ?: [0])->get(['id', 'name', 'code'])->keyBy('id');
        $un = DB::table('users')->whereIn('id', $pageRows->pluck('user_id')->filter()->unique()->all() ?: [0])->pluck('name', 'id');
        $cur = DB::table('currency')->where('store_id', $sid)->whereNull('deleted_at')->get(['id', 'code', 'is_default'])->keyBy('id');
        $dec = $this->dec();

        $rows = $pageRows->map(function ($o) use ($cn, $un, $cur) {
            $c = $cn[$o->customer_id] ?? null; $cr = $o->currency_id ? ($cur[$o->currency_id] ?? null) : null;
            $edit = in_array($o->stage, ['new', 'picking'], true) && (float) $o->iq <= 0;
            return [
                'id' => $o->id, 'no' => $o->invoice_no, 'date' => $o->in_date ? Carbon::parse($o->in_date)->format('d-M-Y') : '',
                'po' => $o->customer_order_no, 'customer' => $c->name ?? '—', 'code' => $c->code ?? null, 'user' => $un[$o->user_id] ?? null,
                'delivery' => $o->sched ? Carbon::parse($o->sched)->format('d-M') : null, 'late' => (bool) $o->late,
                'value' => (float) $o->grand_total, 'remaining' => (float) $o->remaining, 'cur' => $cr && !(int) $cr->is_default ? $cr->code : null,
                'lines' => (int) $o->n_lines, 'fill' => (float) $o->q > 0 ? (int) round((float) $o->iq / (float) $o->q * 100) : 0,
                'stage' => $o->stage, 'can_edit' => $edit, 'can_cancel' => $o->stage === 'new' && !$o->has_pl && (float) $o->iq <= 0,
                'can_close' => in_array($o->stage, self::OPEN, true),
            ];
        });

        $openV = $open->sum('remaining');
        return response()->json([
            'rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'counts' => $counts + ['open' => $open->count(), 'late' => $open->where('late', true)->count()],
            'kpi' => [
                'open_n' => $open->count(), 'open_v' => round($openV, $dec),
                'new_n' => $counts['new'], 'new_v' => round($open->where('stage', 'new')->sum('remaining'), $dec),
                'inv_n' => $counts['to_invoice'], 'inv_v' => round($open->where('stage', 'to_invoice')->sum('remaining'), $dec),
                'late_n' => $open->where('late', true)->count(),
                'period_n' => (int) (($agg->n ?? 0) - ($agg->c ?? 0)), 'period_v' => round((float) ($agg->v ?? 0), $dec),
            ],
        ]);
    }

    /** (2026-12-10) the open orders with the same fields as $flags gives them, read without per-order subqueries */
    private function openRows(int $sid, \Closure $base, array $cols)
    {
        $valued = \App\Support\OpenOrders::ids($sid, true);
        // zero-value orders nothing was invoiced from (SO17323): no line with a value or an invoiced quantity, no invoiced DN
        $zero = $base()->where('o.status', 1)->where('o.close_status', 0)
            ->whereNotExists(fn ($x) => $x->select(DB::raw(1))->from('goods_out_order_detail as dz')->whereColumn('dz.goods_out_id', 'o.id')
                ->whereNull('dz.deleted_at')->where(fn ($v) => $v->where('dz.amount', '>', 0)->orWhere('dz.invoiced_quantity', '>', 0)))
            ->whereNotExists(fn ($x) => $x->select(DB::raw(1))->from('delivery_note as dnz')->whereColumn('dnz.so_id', 'o.id')
                ->where('dnz.status', 1)->where('dnz.convert_to_sale', 1)->whereNull('dnz.deleted_at'))
            ->pluck('o.id')->all();
        $ids = array_values(array_unique(array_merge($valued, array_map('intval', $zero))));
        if (!$ids) return collect();

        $rows = collect();
        foreach (array_chunk($ids, 2000) as $chunk) {
            $rows = $rows->merge($base()->where('o.status', 1)->where('o.close_status', 0)->whereIn('o.id', $chunk)->select($cols)->get());
        }
        $ids = $rows->pluck('id')->all();
        $sum = collect(); $pl = []; $dnOpen = []; $dnDone = [];
        foreach (array_chunk($ids, 2000) as $chunk) {
            $sum = $sum->union(DB::table('goods_out_order_detail as d')->whereIn('d.goods_out_id', $chunk)->whereNull('d.deleted_at')
                ->groupBy('d.goods_out_id')
                ->selectRaw('d.goods_out_id id,
                    SUM(CASE WHEN d.quantity > 0 THEN GREATEST(d.quantity - COALESCE(d.invoiced_quantity,0), 0) / d.quantity * d.amount ELSE 0 END) rem,
                    COALESCE(SUM(d.quantity),0) q, COALESCE(SUM(LEAST(COALESCE(d.invoiced_quantity,0), d.quantity)),0) iq, COUNT(*) n')
                ->get()->keyBy('id'));
            foreach (DB::table('pick_list_detail')->whereIn('so_id', $chunk)->whereNull('deleted_at')->distinct()->pluck('so_id') as $x) $pl[(int) $x] = true;
            foreach (DB::table('delivery_note')->whereIn('so_id', $chunk)->where('status', 1)->whereNull('deleted_at')
                ->groupBy('so_id', 'convert_to_sale')->get(['so_id', 'convert_to_sale']) as $x) {
                if ((int) $x->convert_to_sale === 1) $dnDone[(int) $x->so_id] = true; elseif ((int) $x->convert_to_sale === 0) $dnOpen[(int) $x->so_id] = true;
            }
        }
        foreach ($rows as $o) {
            $a = $sum[$o->id] ?? null;
            $o->has_pl = isset($pl[$o->id]) ? 1 : 0;
            $o->dn_open = isset($dnOpen[$o->id]) ? 1 : 0;
            $o->dn_done = isset($dnDone[$o->id]) ? 1 : 0;
            $o->rem = $a ? $a->rem : null;
            $o->q = $a ? $a->q : 0;
            $o->iq = $a ? $a->iq : 0;
            $o->n_lines = $a ? (int) $a->n : 0;
        }
        return $rows->sortByDesc('id')->values();
    }

    // ------------------------------------------------------------------ builder

    /** products a sales order can carry, with their units, list prices, stock and VAT (one list for the page) */
    public function catalog(): array
    {
        $sid = $this->sid();
        $rows = DB::table('products as p')
            ->join('product_detail as pd', function ($j) { $j->on('pd.product_id', '=', 'p.id')->whereNull('pd.deleted_at'); })
            ->join('units as u', 'u.id', '=', 'pd.unit')
            ->leftJoin('taxes as t', 't.id', '=', 'p.tax_id')
            ->where('p.store_id', $sid)->whereNull('p.deleted_at')->whereIn('p.product_type', ['Finished', 'Service'])
            ->orderBy('p.name')->orderBy('pd.id')
            ->get(['p.id', 'p.name', 'p.code', 'p.product_type', 't.percentage as vat', 'u.id as uid', 'u.name as uname', 'pd.price', 'pd.op_stock']);
        $out = [];
        foreach ($rows as $r) {
            if (!isset($out[$r->id])) $out[$r->id] = ['id' => $r->id, 'n' => $r->name, 'c' => $r->code, 's' => $r->product_type === 'Service' ? 1 : 0, 'v' => (float) $r->vat, 'u' => []];
            $out[$r->id]['u'][] = [$r->uid, $r->uname, (float) $r->price, (float) $r->op_stock];
        }
        return array_values($out);
    }

    private function builder(array $extra)
    {
        $sid = $this->sid();
        $ss = StoreSettings::where('store_id', $sid)->first();
        $users = User::Store()->orderBy('name')->get(['id', 'name']);
        $ctl = app(MobizErpController::class);
        $vat = (new \ReflectionMethod($ctl, 'sales_salesOrderVatOptions'));
        $vat->setAccessible(true);
        return view('sales-orders.builder', $extra + [
            'customers' => DB::table('customers')->where('store_id', $sid)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'code']),
            'users' => $users, 'productType' => ProductType::all(), 'storeSettings' => $ss, 'vatOptions' => $vat->invoke($ctl),
            'catalog' => $this->catalog(), 'dec' => $this->dec(),
        ]);
    }

    public function create(Request $request)
    {
        $copy = null; $lines = []; $source = null;
        if ($request->filled('copy')) {
            $copy = $this->order($request->copy);
            $lines = $this->linesOf((int) $copy->id, false);
        } else {
            // (2026-12-05) from a quotation or a proforma: its customer and lines; the order remembers where it came from
            foreach (['quote' => 'quotation', 'proforma' => 'proforma'] as $param => $kind) {
                if (!$request->filled($param)) continue;
                $k = SalesQuoteController::KINDS[$kind];
                $doc = DB::table($k['table'])->where('id', (int) $request->$param)->where('store_id', $this->sid())->whereNull('deleted_at')->first() ?? abort(404);
                if ((int) $doc->status === 0) return redirect()->route('sales-quotes', ['kind' => $kind])->with('error', $doc->invoice_no . ' is cancelled.');
                if ($o = SalesQuoteController::orders($kind, [$doc->id])) {
                    return redirect()->route('sales-orders.show', reset($o)[0])->with('info', $doc->invoice_no . ' is already sales order ' . reset($o)[1] . '.');
                }
                $lines = SalesQuoteController::linesOf($kind, (int) $doc->id);
                $source = (object) ['type' => $kind, 'id' => $doc->id, 'no' => $doc->invoice_no, 'label' => $k['label'],
                    'customer_id' => $doc->customer_id, 'currency_id' => $doc->currency_id ?? null];
                break;
            }
        }
        return $this->builder(['o' => null, 'copy' => $copy, 'source' => $source, 'lines' => $lines, 'state' => null,
            'prefillCustomer' => $copy->customer_id ?? ($source->customer_id ?? ((int) $request->customer_id ?: null))]);
    }

    public function edit($id)
    {
        $o = $this->order($id);
        $state = self::state($o);
        if (!$state['can_edit']) {
            return redirect()->route('sales-orders.show', $o->id)->with('error', 'Order ' . $o->invoice_no . ' cannot be changed any more: '
                . ((int) $o->status === 0 ? 'it is cancelled.' : ((int) ($o->close_status ?? 0) === 1 ? 'it is closed.' : 'it has a delivery note or an invoice.')));
        }
        return $this->builder(['o' => $o, 'copy' => null, 'source' => null, 'lines' => $this->linesOf((int) $o->id, true), 'state' => $state, 'prefillCustomer' => $o->customer_id]);
    }

    /** an order's lines for the builder (keep = with their delivered / invoiced quantities, for an edit) */
    private function linesOf(int $id, bool $keep): array
    {
        return DB::table('goods_out_order_detail')->where('goods_out_id', $id)->whereNull('deleted_at')->orderBy('id')
            ->get(['item_id', 'unit', 'quantity', 'approved_quantity', 'invoiced_quantity', 'mrp', 'product_type', 'description'])
            ->map(fn ($l) => ['item' => (int) $l->item_id, 'unit' => (int) $l->unit, 'qty' => (float) $l->quantity, 'rate' => (float) $l->mrp,
                'type' => (int) $l->product_type, 'desc' => $l->description,
                'approved' => $keep ? (float) $l->approved_quantity : 0, 'invoiced' => $keep ? (float) $l->invoiced_quantity : 0])->all();
    }

    public function lines($id)
    {
        $o = $this->order($id);
        return response()->json(['no' => $o->invoice_no, 'lines' => $this->linesOf((int) $o->id, false)]);
    }

    /** the customer's terms, balance and last orders */
    public function customer($id)
    {
        $sid = $this->sid();
        $c = DB::table('customers')->where('store_id', $sid)->where('id', (int) $id)->first() ?? abort(404);
        $bal = 0.0; $over = 0.0;
        try {
            $days = (int) ($c->credit_days ?? 0);
            $r = DB::table('invoice_outstanding as io')->where('io.store_id', $sid)->where('io.customer_id', $c->id)->where('io.status', 1)->whereNull('io.deleted_at')
                ->whereRaw('COALESCE(io.amount,0) <> COALESCE(io.paid,0)')
                ->selectRaw('COALESCE(SUM(COALESCE(io.amount,0) - COALESCE(io.paid,0)),0) b,
                    COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), COALESCE(io.invoice_date, DATE(io.created_at))) > ? AND COALESCE(io.amount,0) > COALESCE(io.paid,0)
                        THEN COALESCE(io.amount,0) - COALESCE(io.paid,0) ELSE 0 END),0) o', [$days])->first();
            $bal = (float) $r->b; $over = (float) $r->o;
        } catch (\Throwable $e) { /* balance is a hint only */ }
        $openSo = (float) DB::table('goods_out_order as o')->where('o.store_id', $sid)->where('o.customer_id', $c->id)->where('o.status', 1)->where('o.close_status', 0)->whereNull('o.deleted_at')
            ->join('goods_out_order_detail as d', 'd.goods_out_id', '=', 'o.id')->whereNull('d.deleted_at')->where('d.quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(GREATEST(d.quantity - COALESCE(d.invoiced_quantity,0), 0) / d.quantity * d.amount),0) v')->value('v');
        $last = DB::table('goods_out_order')->where('store_id', $sid)->where('customer_id', $c->id)->where('status', '!=', 0)->whereNull('deleted_at')
            ->orderByDesc('id')->limit(5)->get(['id', 'invoice_no', 'in_date', 'grand_total'])
            ->map(fn ($o) => ['id' => $o->id, 'no' => $o->invoice_no, 'date' => $o->in_date ? Carbon::parse($o->in_date)->format('d-M-Y') : '', 'v' => (float) $o->grand_total]);
        $addr = trim(implode(', ', array_filter([$c->address ?? null, $c->Building ?? null, $c->Flat_no ?? null])));
        return response()->json([
            'name' => $c->name, 'code' => $c->code ?? null, 'trn' => $c->trn ?? null, 'phone' => $c->contact_number ?? null, 'address' => $addr,
            'credit_days' => (int) ($c->credit_days ?? 0), 'credit_limit' => (float) ($c->credit_limit ?? 0),
            'balance' => round($bal, 2), 'overdue' => round($over, 2), 'open_orders' => round($openSo, 2), 'last' => $last,
            'user_id' => (int) ($c->user_id ?? 0) ?: null,
        ]);
    }

    // ------------------------------------------------------------------ order page actions

    public function close($id)
    {
        $o = $this->order($id);
        if (!self::state($o)['can_close']) return back()->with('error', 'Order ' . $o->invoice_no . ' is already closed or cancelled.');
        DB::transaction(function () use ($o) {
            DB::table('goods_out_order')->where('id', $o->id)->update(['close_status' => 1, 'updated_at' => now()]);
            GoodsOutOrderDetail::where('goods_out_id', $o->id)->update(['close_status' => 1]);
        });
        Cache::forget('backorders:' . $this->sid()); self::bump();
        $this->log($o, 'Closed', 'The rest of the order will not be delivered.');
        return back()->with('success', 'Sales order ' . $o->invoice_no . ' closed. What was not invoiced will not be delivered.');
    }

    public function cancel($id)
    {
        $o = $this->order($id);
        $s = self::state($o);
        if (!$s['can_cancel']) {
            return back()->with('error', 'Order ' . $o->invoice_no . ' cannot be cancelled: '
                . ((int) $o->status === 0 ? 'it is already cancelled.' : ($s['invoiced'] || $s['dn'] ? 'it has a delivery note or an invoice. Close it instead.' : 'it is on a pick list. Remove it from the pick list first, or close the order.')));
        }
        DB::table('goods_out_order')->where('id', $o->id)->update(['status' => 0, 'updated_at' => now()]);
        Cache::forget('backorders:' . $this->sid()); self::bump();
        $this->log($o, 'Cancelled', null);
        return redirect()->route('sales-orders.show', $o->id)->with('success', 'Sales order ' . $o->invoice_no . ' cancelled.');
    }

    /** the order desk's cache generation of a company: bump() makes every cached list of it stale */
    public static function version(int $sid): int { return (int) Cache::get('sodesk:v:' . $sid, 0); }
    public static function bump(?int $sid = null): void
    {
        $sid = $sid ?: (int) Auth::user()->store_id;
        Cache::forever('sodesk:v:' . $sid, self::version($sid) + 1);
    }

    /** a line in the order's history (audit_log, program "Sales Order", like the other screens' audit trails) */
    public static function log(object $o, string $event, ?string $note): void
    {
        try { \App\Models\AuditLog::saveaccount((string) $o->invoice_no, (int) $o->id, $note, $event, 'Sales Order'); } catch (\Throwable $e) { /* history is extra */ }
    }

    /** old addresses */
    public function legacyEdit($id) { return redirect()->route('sales-orders.edit', $id); }
    public function legacyView($id) { return redirect()->route('sales-orders.show', $id); }
    public function legacyIndex() { return redirect()->route('sales-orders', request()->query(), 301); }
    public function legacyList() { return redirect()->route('sales-orders', ['tab' => 'open'], 301); }
    public function legacyClose() { return redirect()->route('sales-orders', ['tab' => 'part'], 301); }
    public function legacyNew() { return redirect()->route('sales-order.create', request()->query(), 301); }
}
