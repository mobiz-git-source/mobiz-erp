<?php

namespace App\Http\Controllers;

use App\Models\ProductType;
use App\Models\SalesQuotationDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-05) Sales orders, stage 3: quotations and proformas on one desk, one builder for both, and the way on to
 * a proforma or a sales order.
 *  - index() / rows(): quotations or proformas, Open / Ordered / Cancelled, with figures (open value, won rate).
 *  - create() / edit(): one builder; it posts the same fields to the same saves (sales-quotation/store,
 *    proforma-invoice/store, proforma-invoice/{id} PUT). A quotation had no edit: quoteUpdate() saves it.
 *  - "Make proforma" opens the proforma builder with the quotation's lines; "Make sales order" opens the order builder
 *    (sales-orders/new?quote= / ?proforma=). The order remembers where it came from (goods_out_order.source_type /
 *    source_id, SQL 24), which is how a quotation shows as Ordered.
 */
class SalesQuoteController extends Controller
{
    public const KINDS = [
        'quotation' => ['table' => 'sales_quotation', 'detail' => 'sales_quotation_detail', 'label' => 'Quotation', 'plural' => 'Quotations',
            'store' => 'sales-quotation/store', 'print' => 'sales-quotation', 'view' => 'sales-quotation.view'],
        'proforma' => ['table' => 'proforma_invoice', 'detail' => 'proforma_invoice_detail', 'label' => 'Proforma invoice', 'plural' => 'Proformas',
            'store' => 'proforma-invoice/store', 'print' => 'proforma-invoice', 'view' => 'proforma-invoice.view'],
    ];

    private function sid(): int { return (int) Auth::user()->store_id; }
    private function dec(): int { return (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2); }
    private function kind(string $k): array { return self::KINDS[$k] ?? abort(404); }

    private function doc(string $kind, $id)
    {
        $k = $this->kind($kind);
        return DB::table($k['table'])->where('id', (int) $id)->where('store_id', $this->sid())->whereNull('deleted_at')->first() ?? abort(404);
    }

    /** sales orders made from these documents: [doc id => [so id, so no]] (needs SQL 24; empty before it) */
    public static function orders(string $kind, array $ids): array
    {
        if (!$ids || !Schema::hasColumn('goods_out_order', 'source_type')) return [];
        $out = [];
        foreach (DB::table('goods_out_order')->where('source_type', $kind)->whereIn('source_id', $ids)->where('status', '!=', 0)->whereNull('deleted_at')
            ->orderBy('id')->get(['id', 'invoice_no', 'source_id']) as $o) $out[$o->source_id] ??= [$o->id, $o->invoice_no];
        return $out;
    }

    // ------------------------------------------------------------------ desk

    public function index(Request $request)
    {
        return view('sales-quotes.index', [
            'kind' => array_key_exists((string) $request->kind, self::KINDS) ? $request->kind : 'quotation',
            'users' => User::Store()->orderBy('name')->get(['id', 'name']),
            'from' => now()->subMonths(6)->toDateString(), 'to' => now()->toDateString(), 'dec' => $this->dec(),
            'linked' => Schema::hasColumn('goods_out_order', 'source_type'),
        ]);
    }

    public function rows(Request $request)
    {
        $sid = $this->sid();
        $kind = array_key_exists((string) $request->kind, self::KINDS) ? $request->kind : 'quotation';
        $k = self::KINDS[$kind];
        $st = (string) $request->input('status', 'open');
        $q = trim((string) $request->input('q', ''));
        $from = $request->input('from') ?: now()->subMonths(6)->toDateString();
        $to = $request->input('to') ?: now()->toDateString();
        $uid = (int) $request->input('user_id');
        $linked = Schema::hasColumn('goods_out_order', 'source_type');

        $base = DB::table($k['table'] . ' as d')->leftJoin('customers as c', 'c.id', '=', 'd.customer_id')
            ->where('d.store_id', $sid)->whereNull('d.deleted_at')->whereBetween('d.in_date', [$from, $to . ' 23:59:59'])
            ->when($uid > 0, fn ($x) => $x->where('d.user_id', $uid));
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $base->where(fn ($w) => $w->where('d.invoice_no', 'like', $like)->orWhere('c.name', 'like', $like)->orWhere('c.code', 'like', $like));
        }
        $ordered = function ($x, bool $yes) use ($linked, $kind) {
            if (!$linked) return $yes ? $x->whereRaw('1 = 0') : $x;
            $m = $yes ? 'whereExists' : 'whereNotExists';
            return $x->$m(fn ($e) => $e->select(DB::raw(1))->from('goods_out_order as so')->where('so.source_type', $kind)
                ->whereColumn('so.source_id', 'd.id')->where('so.status', '!=', 0)->whereNull('so.deleted_at'));
        };
        $counts = [
            'open' => (clone $ordered((clone $base)->where('d.status', '!=', 0), false))->count(),
            'ordered' => (clone $ordered((clone $base)->where('d.status', '!=', 0), true))->count(),
            'cancelled' => (clone $base)->where('d.status', 0)->count(),
        ];
        $counts['all'] = $counts['open'] + $counts['ordered'] + $counts['cancelled'];
        $list = clone $base;
        if ($st === 'open') $ordered($list->where('d.status', '!=', 0), false);
        elseif ($st === 'ordered') $ordered($list->where('d.status', '!=', 0), true);
        elseif ($st === 'cancelled') $list->where('d.status', 0);

        $sort = ['date' => 'd.in_date', 'no' => 'd.id', 'value' => 'd.grand_total', 'customer' => 'c.name'][$request->input('sort')] ?? 'd.id';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';
        $per = min(100, max(10, (int) $request->input('per', 25)));
        $page = max(1, (int) $request->input('page', 1));
        $total = (clone $list)->count();
        $cols = ['d.id', 'd.invoice_no', 'd.in_date', 'd.grand_total', 'd.status', 'd.user_id', 'd.customer_id', 'c.name as customer', 'c.code'];
        if ($kind === 'quotation' && Schema::hasColumn('sales_quotation', 'currency_id')) $cols[] = 'd.currency_id';
        if ($kind === 'proforma' && Schema::hasColumn('proforma_invoice', 'quotation_id')) $cols[] = 'd.quotation_id';
        $rows = $list->orderBy($sort, $dir)->orderByDesc('d.id')->offset(($page - 1) * $per)->limit($per)->get($cols);

        $ids = $rows->pluck('id')->all();
        $so = self::orders($kind, $ids);
        $lines = DB::table($k['detail'])->whereIn('goods_out_id', $ids ?: [0])->whereNull('deleted_at')->groupBy('goods_out_id')->selectRaw('goods_out_id, COUNT(*) n')->pluck('n', 'goods_out_id');
        $un = DB::table('users')->whereIn('id', $rows->pluck('user_id')->filter()->unique()->all() ?: [0])->pluck('name', 'id');
        $cur = DB::table('currency')->where('store_id', $sid)->whereNull('deleted_at')->get(['id', 'code', 'is_default'])->keyBy('id');
        $qNo = $kind === 'proforma' && $rows->pluck('quotation_id')->filter()->count()
            ? DB::table('sales_quotation')->whereIn('id', $rows->pluck('quotation_id')->filter()->all())->pluck('invoice_no', 'id') : collect();
        $proformas = $kind === 'quotation' && Schema::hasColumn('proforma_invoice', 'quotation_id')
            ? DB::table('proforma_invoice')->where('store_id', $sid)->whereIn('quotation_id', $ids ?: [0])->where('status', '!=', 0)->whereNull('deleted_at')->pluck('invoice_no', 'quotation_id') : collect();

        // figures for the period (all statuses)
        $all = (clone $base);
        $agg = (clone $all)->selectRaw('COUNT(*) n, COALESCE(SUM(CASE WHEN d.status != 0 THEN d.grand_total ELSE 0 END),0) v')->first();
        $openV = (float) (clone $ordered((clone $base)->where('d.status', '!=', 0), false))->sum('d.grand_total');
        $ordV = (float) (clone $ordered((clone $base)->where('d.status', '!=', 0), true))->sum('d.grand_total');
        $dec = $this->dec();

        return response()->json([
            'rows' => $rows->map(function ($r) use ($so, $lines, $un, $cur, $kind, $qNo, $proformas) {
                $cr = isset($r->currency_id) && $r->currency_id ? ($cur[$r->currency_id] ?? null) : null;
                $state = (int) $r->status === 0 ? 'cancelled' : (isset($so[$r->id]) ? 'ordered' : 'open');
                return [
                    'id' => $r->id, 'no' => $r->invoice_no, 'date' => $r->in_date ? Carbon::parse($r->in_date)->format('d-M-Y') : '',
                    'customer' => $r->customer ?? '—', 'code' => $r->code, 'user' => $un[$r->user_id] ?? null, 'value' => (float) $r->grand_total,
                    'cur' => $cr && !(int) $cr->is_default ? $cr->code : null, 'lines' => (int) ($lines[$r->id] ?? 0), 'state' => $state,
                    'so_id' => $so[$r->id][0] ?? null, 'so' => $so[$r->id][1] ?? null,
                    'from_quote' => $kind === 'proforma' && !empty($r->quotation_id) ? ($qNo[$r->quotation_id] ?? null) : null,
                    'proforma' => $kind === 'quotation' ? ($proformas[$r->id] ?? null) : null,
                ];
            }),
            'total' => $total, 'page' => $page, 'per' => $per, 'counts' => $counts,
            'kpi' => [
                'n' => (int) ($agg->n ?? 0), 'v' => round((float) ($agg->v ?? 0), $dec), 'open_n' => $counts['open'], 'open_v' => round($openV, $dec),
                'ord_n' => $counts['ordered'], 'ord_v' => round($ordV, $dec),
                'won' => ($counts['open'] + $counts['ordered']) > 0 ? (int) round($counts['ordered'] / ($counts['open'] + $counts['ordered']) * 100) : 0,
            ],
        ]);
    }

    // ------------------------------------------------------------------ builder

    /** a document's lines for the builders: [item, unit, qty, rate, type, desc] */
    public static function linesOf(string $kind, int $id): array
    {
        $k = self::KINDS[$kind];
        $hasDesc = Schema::hasColumn($k['detail'], 'product_description');
        return DB::table($k['detail'])->where('goods_out_id', $id)->whereNull('deleted_at')->orderBy('id')
            ->get(array_merge(['item_id', 'unit', 'quantity', 'mrp', 'product_type'], $hasDesc ? ['product_description'] : []))
            ->map(fn ($l) => ['item' => (int) $l->item_id, 'unit' => (int) $l->unit, 'qty' => (float) $l->quantity, 'rate' => (float) $l->mrp,
                'type' => (int) $l->product_type ?: 1, 'desc' => $hasDesc ? $l->product_description : null])->all();
    }

    /** (2026-12-09) a sales order's lines in the builder's shape: product, unit, quantity, rate, type and description */
    public static function orderLines(int $id): array
    {
        return DB::table('goods_out_order_detail')->where('goods_out_id', $id)->whereNull('deleted_at')->orderBy('id')
            ->get(['item_id', 'unit', 'quantity', 'mrp', 'product_type', 'description'])
            ->map(fn ($l) => ['item' => (int) $l->item_id, 'unit' => (int) $l->unit, 'qty' => (float) $l->quantity, 'rate' => (float) $l->mrp,
                'type' => (int) $l->product_type ?: 1, 'desc' => $l->description])->all();
    }

    private function builder(string $kind, array $extra)
    {
        $sid = $this->sid();
        $ctl = app(MobizErpController::class);
        $vat = new \ReflectionMethod($ctl, 'sales_salesOrderVatOptions'); $vat->setAccessible(true);
        return view('sales-quotes.builder', $extra + [
            'kind' => $kind, 'k' => self::KINDS[$kind],
            'customers' => DB::table('customers')->where('store_id', $sid)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'code']),
            'productType' => ProductType::all(), 'vatOptions' => $vat->invoke($ctl),
            'catalog' => app(SalesOrderDeskController::class)->catalog(), 'dec' => $this->dec(),
            'warehouses' => DB::table('warehouse')->where('store_id', $sid)->where('location', 'Store')->whereNull('deleted_at')->get(['id', 'name']),
            'currencies' => \App\Models\Currancy::Store()->whereNull('deleted_at')->orderByDesc('is_default')->get(['id', 'code', 'is_default']),
        ]);
    }

    public function create(Request $request, string $kind)
    {
        $this->kind($kind);
        $src = null; $srcKind = null; $lines = [];
        foreach (['copy' => $kind, 'quote' => 'quotation'] as $param => $sk) {
            if ($request->filled($param)) { $srcKind = $sk; $src = $this->doc($sk, $request->$param); $lines = self::linesOf($sk, (int) $src->id); break; }
        }
        // (2026-12-09) a proforma (or quotation) from a sales order: its customer and lines (the builder opened empty)
        $fromOrder = null;
        if (!$src && $request->filled('order')) {
            $src = DB::table('goods_out_order')->where('id', (int) $request->order)->where('store_id', $this->sid())->whereNull('deleted_at')->first() ?? abort(404);
            $srcKind = 'order'; $fromOrder = $src;
            $lines = self::orderLines((int) $src->id);
        }
        return $this->builder($kind, ['d' => null, 'src' => $src, 'srcKind' => $srcKind, 'fromQuote' => $request->filled('quote') ? $src : null, 'fromOrder' => $fromOrder, 'lines' => $lines,
            'prefillCustomer' => $src->customer_id ?? ((int) $request->customer_id ?: null)]);
    }

    public function edit(string $kind, $id)
    {
        $d = $this->doc($kind, $id);
        if ((int) $d->status === 0) return redirect()->route('sales-quotes', ['kind' => $kind])->with('error', $d->invoice_no . ' is cancelled.');
        if (self::orders($kind, [$d->id])) return redirect()->route('sales-quotes', ['kind' => $kind])->with('error', $d->invoice_no . ' is already a sales order; change the order instead.');
        return $this->builder($kind, ['d' => $d, 'src' => null, 'srcKind' => null, 'fromQuote' => null, 'lines' => self::linesOf($kind, (int) $d->id), 'prefillCustomer' => $d->customer_id]);
    }

    /** a quotation had no edit: the same fields as a new one, the lines replaced (a quotation posts nothing) */
    public function quoteUpdate(Request $request, $id)
    {
        $d = $this->doc('quotation', $id);
        if ((int) $d->status === 0 || self::orders('quotation', [$d->id])) return back()->with('error', $d->invoice_no . ' cannot be changed (cancelled or already ordered).');
        $request->validate([
            'customer_id' => 'required|integer', 'in_date' => 'required|date', 'stocks' => 'required|array|min:1',
            'stocks.*.product_id' => 'required|exists:products,id', 'stocks.*.unit_id' => 'required|exists:units,id',
            'stocks.*.quantity' => 'required|numeric|min:0', 'stocks.*.rate' => 'required|numeric|min:0', 'stocks.*.total' => 'required|numeric|min:0',
        ]);
        abort_unless(DB::table('customers')->where('store_id', $this->sid())->where('id', (int) $request->customer_id)->exists(), 422);
        $num = fn ($v) => (float) str_replace(',', '', (string) $v);
        DB::transaction(function () use ($request, $d, $num) {
            $total = $num($request->total); $disc = $num($request->discount);
            $upd = ['customer_id' => (int) $request->customer_id, 'in_date' => $request->in_date, 'discount' => $disc, 'total' => $total,
                'total_tax' => $num($request->total_tax), 'round_off' => $num($request->round_off), 'grand_total' => $num($request->grand_total),
                'if_vat' => (int) $request->vat_toggle === 1 ? 1 : 0, 'narration' => $request->narration, 'updated_at' => now()];
            foreach (['discount_type' => (int) $request->discount_type, 'discounted_amount' => (int) $request->discount_type === 1 ? $total * $disc / 100 : $disc,
                'currency_id' => $request->currency_id ?: null] as $c => $v) if (Schema::hasColumn('sales_quotation', $c)) $upd[$c] = $v;
            DB::table('sales_quotation')->where('id', $d->id)->update($upd);
            SalesQuotationDetail::where('goods_out_id', $d->id)->delete();
            foreach ($request->stocks as $s) {
                $l = new SalesQuotationDetail;
                $l->goods_out_id = $d->id; $l->item_id = $s['product_id']; $l->unit = $s['unit_id']; $l->quantity = $s['quantity'];
                $l->mrp = $s['rate']; $l->taxable = $s['quantity'] * $s['rate']; $l->tax_amt = (int) $request->vat_toggle === 1 ? ($s['tax'] ?? 0) : 0;
                $l->amount = $s['total']; $l->product_description = $s['product_description'] ?? null; $l->product_type = $s['product_type'] ?? 1;
                $l->store_id = $d->store_id; $l->user_id = Auth::id(); $l->customer_id = (int) $request->customer_id; $l->in_date = $request->in_date;
                $l->save();
            }
        });
        return redirect()->route('sales-quotes', ['kind' => 'quotation'])->with('success', 'Quotation ' . $d->invoice_no . ' saved.');
    }

    public function cancel(string $kind, $id)
    {
        $d = $this->doc($kind, $id);
        if ((int) $d->status === 0) return back()->with('error', $d->invoice_no . ' is already cancelled.');
        if ($o = self::orders($kind, [$d->id])) return back()->with('error', $d->invoice_no . ' is on sales order ' . reset($o)[1] . '. Cancel the order first.');
        DB::table(self::KINDS[$kind]['table'])->where('id', $d->id)->update(['status' => 0, 'updated_at' => now()]);
        return back()->with('success', self::KINDS[$kind]['label'] . ' ' . $d->invoice_no . ' cancelled.');
    }

    /** old addresses */
    public function legacyList(Request $request) { session()->reflash(); return redirect()->route('sales-quotes', ['kind' => str_contains($request->path(), 'proforma') ? 'proforma' : 'quotation']); }
    public function legacyCreate(Request $request) { return redirect()->route('sales-quotes.create', ['kind' => str_contains($request->path(), 'proforma') ? 'proforma' : 'quotation']); }
    public function legacyEditProforma($id) { return redirect()->route('sales-quotes.edit', ['kind' => 'proforma', 'id' => $id]); }
}
