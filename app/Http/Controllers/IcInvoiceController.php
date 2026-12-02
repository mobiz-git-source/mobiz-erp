<?php

namespace App\Http\Controllers;

use App\Http\Middleware\MenuAccess;
use App\Models\InvoiceNumber;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-11-26) INTER-COMPANY INVOICES -> PURCHASES, in the BUYING company's own login.
 *
 * When a company of the group invoices the customer that stands for this company (Group › Inter-company trade ›
 * Who is who, from the date set there), the invoice waits here. An approver checks it, matches each of the seller's
 * products to this company's product and unit (remembered for next time), and approves: a purchase is created here,
 * from the supplier that stands for the seller, with the seller's invoice number as reference, PENDING - it is then
 * confirmed (received into stock, posted) in the normal purchase confirmation, like any other purchase.
 * Or rejects it, with a reason. Nothing is ever posted in the seller's company from here.
 *
 * Approve / reject: the menu ic-invoices/approve, or the company admin.
 */
class IcInvoiceController extends Controller
{
    private function sid(): int
    {
        return (int) Auth::user()->store_id;
    }

    private function ready(): bool
    {
        return Schema::hasTable('ic_invoices') && Schema::hasTable('ic_parties') && Schema::hasColumn('ic_parties', 'invoices_from');
    }

    private function canApprove(): bool
    {
        return (int) (Auth::user()->is_shop_admin ?? 0) === 1 || MenuAccess::can('ic-invoices/approve');
    }

    /**
     * The sellers that send invoices to this company: one row per seller with
     * customer_id (seller's customer = us), supplier_id (our supplier = seller), from (date), group.
     */
    private function sellers(): Collection
    {
        if (!$this->ready()) return collect();
        $me = $this->sid();
        $in = DB::table('ic_parties')->where('counterparty_store_id', $me)->whereNotNull('customer_id')->whereNotNull('invoices_from')->get();
        $mine = DB::table('ic_parties')->where('store_id', $me)->get()->keyBy(fn ($r) => $r->group_store_id . '_' . $r->counterparty_store_id);
        $names = DB::table('store')->whereIn('id', $in->pluck('store_id')->all() ?: [0])->pluck('name', 'id');
        return $in->map(function ($r) use ($mine, $names) {
            $back = $mine[$r->group_store_id . '_' . $r->store_id] ?? null;
            return (object) ['group' => (int) $r->group_store_id, 'store_id' => (int) $r->store_id, 'name' => $names[$r->store_id] ?? ('#' . $r->store_id),
                'customer_id' => (int) $r->customer_id, 'supplier_id' => (int) ($back->supplier_id ?? 0), 'from' => $r->invoices_from];
        })->values();
    }

    /** the sellers' confirmed invoices to us, with what was decided here */
    private function invoices(Collection $sellers)
    {
        $rows = collect();
        foreach ($sellers as $s) {
            $q = DB::table('goods_out as g')->where('g.store_id', $s->store_id)->where('g.customer_id', $s->customer_id)->where('g.status', 2)
                ->where('g.in_date', '>=', $s->from);
            if (Schema::hasColumn('goods_out', 'deleted_at')) $q->whereNull('g.deleted_at');
            foreach ($q->orderByDesc('g.id')->get(['g.id', 'g.invoice_no', 'g.in_date', 'g.total', 'g.total_tax', 'g.grand_total']) as $g) {
                $g->seller = $s; $rows->push($g);
            }
        }
        $dec = $rows->isEmpty() ? collect() : DB::table('ic_invoices')->where('to_store_id', $this->sid())->whereIn('goods_out_id', $rows->pluck('id')->all())->get()->keyBy('goods_out_id');
        return $rows->map(function ($g) use ($dec) { $g->ic = $dec[$g->id] ?? null; return $g; });
    }

    public function index(Request $request)
    {
        $ready = $this->ready();
        $sellers = $this->sellers();
        $all = $this->invoices($sellers);
        $tab = in_array($request->tab, ['pending', 'approved', 'rejected', 'all'], true) ? $request->tab : 'pending';
        $count = ['pending' => $all->filter(fn ($g) => !$g->ic || $g->ic->status === 'pending')->count(),
                  'approved' => $all->filter(fn ($g) => $g->ic && $g->ic->status === 'approved')->count(),
                  'rejected' => $all->filter(fn ($g) => $g->ic && $g->ic->status === 'rejected')->count(), 'all' => $all->count()];
        $rows = $tab === 'all' ? $all : $all->filter(fn ($g) => $tab === 'pending' ? (!$g->ic || $g->ic->status === 'pending') : ($g->ic && $g->ic->status === $tab))->values();
        $purchases = DB::table('purchase')->whereIn('id', $all->pluck('ic.purchase_id')->filter()->all() ?: [0])->get(['id', 'invoice_no', 'status'])->keyBy('id');
        return view('ic-invoices.index', compact('ready', 'sellers', 'rows', 'tab', 'count', 'purchases') + ['canApprove' => $this->canApprove()]);
    }

    /** an invoice of a seller to us, checked against the pairs (never another company's invoice) */
    private function invoiceOr404(int $goodsOutId): object
    {
        $g = DB::table('goods_out')->where('id', $goodsOutId)->first();
        abort_unless($g, 404);
        $s = $this->sellers()->first(fn ($s) => $s->store_id === (int) $g->store_id && $s->customer_id === (int) $g->customer_id);
        abort_unless($s && (int) $g->status === 2 && $g->in_date >= $s->from, 403, 'This invoice is not an inter-company invoice to your company.');
        $g->seller = $s;
        $g->ic = DB::table('ic_invoices')->where('to_store_id', $this->sid())->where('goods_out_id', $g->id)->first();
        return $g;
    }

    private function lines(object $g): Collection
    {
        $q = DB::table('goods_out_detail as d')->leftJoin('products as p', 'p.id', '=', 'd.item_id')->leftJoin('units as u', 'u.id', '=', 'd.unit')
            ->where('d.goods_out_id', $g->id);
        if (Schema::hasColumn('goods_out_detail', 'deleted_at')) $q->whereNull('d.deleted_at');
        $disc = Schema::hasColumn('goods_out_detail', 'discounted_taxable');
        return $q->orderBy('d.id')->get(array_merge(['d.id', 'd.item_id', 'd.unit', 'd.quantity', 'd.rate', 'd.amount', 'd.tax_amt', 'p.name as product_name', 'p.code as product_code', 'u.name as unit_name'],
            $disc ? ['d.discounted_taxable', 'd.discounted_tax_amt', 'd.discounted_amount'] : []))
            ->map(function ($l) use ($disc) {
                // what the buyer pays for the line: after discounts (same rule as the sales reports)
                $orig = (float) $l->amount - (float) $l->tax_amt;
                $bad = !$disc || $l->discounted_amount === null || ((float) $l->discounted_amount == 0 && $orig > 0);
                $l->net = $bad ? $orig : (float) $l->discounted_taxable;
                $l->vat = $bad ? (float) $l->tax_amt : (float) $l->discounted_tax_amt;
                $l->gross = $bad ? (float) $l->amount : (float) $l->discounted_amount;
                $l->unit_rate = (float) $l->quantity > 0 ? $l->net / (float) $l->quantity : 0;
                return $l;
            });
    }

    public function show($id)
    {
        $g = $this->invoiceOr404((int) $id);
        $lines = $this->lines($g);
        $me = $this->sid();
        $map = Schema::hasTable('ic_product_map') ? DB::table('ic_product_map')->where('from_store_id', $g->seller->store_id)->where('to_store_id', $me)->get()
            ->keyBy(fn ($r) => $r->from_product_id . '_' . $r->from_unit_id) : collect();
        $products = DB::table('products')->where('store_id', $me)->whereNull('deleted_at')->where('status', 1)->orderBy('name')->get(['id', 'name', 'code']);
        $units = DB::table('product_detail as pd')->join('units as u', 'u.id', '=', 'pd.unit')->where('pd.store_id', $me)->whereNull('pd.deleted_at')
            ->get(['pd.product_id', 'pd.unit', 'u.name', 'pd.base_unit', 'pd.barcode'])->groupBy('product_id');
        $byCode = $products->filter(fn ($p) => $p->code !== null && $p->code !== '')->keyBy(fn ($p) => mb_strtolower(trim($p->code)));
        $byName = $products->keyBy(fn ($p) => mb_strtolower(trim(html_entity_decode($p->name, ENT_QUOTES))));
        $bySellerBarcode = DB::table('product_detail')->where('store_id', $g->seller->store_id)->whereIn('product_id', $lines->pluck('item_id')->all() ?: [0])
            ->whereNotNull('barcode')->get(['product_id', 'unit', 'barcode']);
        $ourBarcode = $units->flatten(1)->filter(fn ($u) => $u->barcode)->keyBy(fn ($u) => trim($u->barcode));
        foreach ($lines as $l) {
            $m = $map[$l->item_id . '_' . $l->unit] ?? null;
            $l->how = $m ? 'saved' : null;
            $l->to_product = $m->to_product_id ?? null; $l->to_unit = $m->to_unit_id ?? null;
            if (!$l->to_product) {   // suggest: same barcode, same code, same name
                $bc = $bySellerBarcode->first(fn ($b) => (int) $b->product_id === (int) $l->item_id && (int) $b->unit === (int) $l->unit);
                if ($bc && isset($ourBarcode[trim($bc->barcode)])) { $o = $ourBarcode[trim($bc->barcode)]; $l->to_product = $o->product_id; $l->to_unit = $o->unit; $l->how = 'barcode'; }
                elseif ($l->product_code && isset($byCode[mb_strtolower(trim($l->product_code))])) { $l->to_product = $byCode[mb_strtolower(trim($l->product_code))]->id; $l->how = 'code'; }
                elseif (isset($byName[mb_strtolower(trim(html_entity_decode((string) $l->product_name, ENT_QUOTES)))])) { $l->to_product = $byName[mb_strtolower(trim(html_entity_decode((string) $l->product_name, ENT_QUOTES)))]->id; $l->how = 'name'; }
            }
            if ($l->to_product && !$l->to_unit) {   // same unit name, else the base unit
                $us = $units[$l->to_product] ?? collect();
                $u = $us->first(fn ($u) => mb_strtolower(trim($u->name)) === mb_strtolower(trim((string) $l->unit_name))) ?? $us->firstWhere('base_unit', 'YES') ?? $us->first();
                $l->to_unit = $u->unit ?? null;
            }
        }
        $purchase = $g->ic && $g->ic->purchase_id ? DB::table('purchase')->where('id', $g->ic->purchase_id)->first(['id', 'invoice_no', 'status']) : null;
        $supplierName = DB::table('suppliers')->where('id', $g->seller->supplier_id)->value('name');
        $dec = (int) (DB::table('currency')->where('store_id', $me)->where('is_default', 1)->value('no_of_decimals') ?? 2);
        return view('ic-invoices.show', compact('g', 'lines', 'products', 'units', 'purchase', 'supplierName', 'dec') + ['canApprove' => $this->canApprove()]);
    }

    public function approve(Request $request, $id)
    {
        if (!$this->canApprove()) return back()->with('error', 'You cannot approve inter-company invoices: it needs the menu "Approve inter-company invoices" or the company admin.');
        $g = $this->invoiceOr404((int) $id);
        if ($g->ic && in_array($g->ic->status, ['approved', 'rejected'], true)) return back()->with('info', 'Already ' . $g->ic->status . '.');
        $me = $this->sid();
        if (!$g->seller->supplier_id) return back()->with('error', 'Your supplier for ' . $g->seller->name . ' is not set: Group › Inter-company trade › Who is who.');
        $lines = $this->lines($g)->keyBy('id');
        $pick = (array) $request->input('line', []);
        $errors = [];
        foreach ($lines as $l) {
            $p = (int) ($pick[$l->id]['product'] ?? 0); $u = (int) ($pick[$l->id]['unit'] ?? 0);
            if (!$p || !$u) { $errors[] = 'Choose your product and unit for ' . $l->product_name . '.'; continue; }
            $ok = DB::table('product_detail')->where('product_id', $p)->where('unit', $u)->where('store_id', $me)->whereNull('deleted_at')->exists()
                && DB::table('products')->where('id', $p)->where('store_id', $me)->exists();
            if (!$ok) $errors[] = 'The product / unit chosen for ' . $l->product_name . ' is not one of yours.';
            $l->to_product = $p; $l->to_unit = $u;
        }
        if ($errors) return back()->withInput()->with('error', implode(' ', array_unique($errors)));
        $date = $g->in_date > now()->toDateString() ? now()->toDateString() : substr((string) $g->in_date, 0, 10);
        try {
            $purchaseId = DB::transaction(function () use ($g, $lines, $me, $date) {
                // lock the decision row first, so two approvers cannot both create a purchase
                $row = DB::table('ic_invoices')->where('to_store_id', $me)->where('goods_out_id', $g->id)->lockForUpdate()->first();
                if ($row && $row->status !== 'pending') throw new \RuntimeException('Already ' . $row->status . ' by someone else.');
                $total = $lines->sum('net'); $tax = $lines->sum('vat'); $grand = $lines->sum('gross');
                $refNo = (string) $g->invoice_no;
                if (DB::table('purchase')->where('ref_no', $refNo)->exists()) $refNo = $refNo . '-IC' . $g->seller->store_id;
                $purchase = Purchase::create([
                    'warehouse_id' => 0, 'in_date' => $date, 'supplier_id' => $g->seller->supplier_id, 'bill_mode' => 'CASH', 'in_time' => date('H:i:s'),
                    'invoice_no' => InvoiceNumber::nextInvoiceNumber('purchase', $me), 'ref_no' => $refNo, 'ref_date' => substr((string) $g->in_date, 0, 10),
                    'other_charge' => 0, 'discount_type' => 0, 'discounted_amount' => 0, 'discount' => 0, 'round_off' => 0,
                    'total' => round($total, 4), 'total_tax' => round($tax, 4), 'grand_total' => round($grand, 4), 'receipt' => round($grand, 4), 'balance' => 0,
                    'store_id' => $me, 'user_id' => Auth::id(), 'status' => 1,
                    'narration' => 'Inter-company: invoice ' . $g->invoice_no . ' of ' . $g->seller->name,
                ]);
                foreach ($lines as $l) {
                    PurchaseDetail::create([
                        'purchase_id' => $purchase->id, 'item_id' => $l->to_product, 'unit' => $l->to_unit, 'quantity' => $l->quantity,
                        'rate' => round($l->unit_rate, 6), 'taxable' => round($l->net, 4), 'tax_amt' => round($l->vat, 4), 'amount' => round($l->gross, 4),
                        'store_id' => $me, 'user_id' => Auth::id(), 'supplier_id' => $g->seller->supplier_id, 'in_date' => $date,
                        'product_description' => null,
                    ]);
                    if (Schema::hasTable('ic_product_map')) {
                        DB::table('ic_product_map')->updateOrInsert(
                            ['from_store_id' => $g->seller->store_id, 'from_product_id' => $l->item_id, 'from_unit_id' => $l->unit, 'to_store_id' => $me],
                            ['to_product_id' => $l->to_product, 'to_unit_id' => $l->to_unit, 'updated_by' => Auth::id(), 'updated_at' => now(), 'created_at' => now()]);
                    }
                }
                $vals = ['group_store_id' => $g->seller->group, 'from_store_id' => $g->seller->store_id, 'invoice_no' => $g->invoice_no, 'invoice_date' => substr((string) $g->in_date, 0, 10),
                    'amount' => round($grand, 4), 'status' => 'approved', 'purchase_id' => $purchase->id, 'decided_by' => Auth::id(), 'decided_at' => now(), 'updated_at' => now()];
                if ($row) DB::table('ic_invoices')->where('id', $row->id)->update($vals);
                else DB::table('ic_invoices')->insert($vals + ['to_store_id' => $me, 'goods_out_id' => $g->id, 'created_at' => now()]);
                return $purchase->id;
            });
        } catch (\Throwable $e) {
            Log::error('Inter-company invoice not approved', ['goods_out' => $g->id, 'store' => $me, 'error' => $e->getMessage(), 'at' => $e->getFile() . ':' . $e->getLine()]);
            return back()->withInput()->with('error', 'Not approved: ' . $e->getMessage());
        }
        return redirect()->route('ic-invoices.show', $g->id)->with('success', 'Approved: a pending purchase was created. Confirm it in purchase confirmation to receive the goods and post it.')
            ->with('purchase_id', $purchaseId);
    }

    public function reject(Request $request, $id)
    {
        if (!$this->canApprove()) return back()->with('error', 'You cannot reject inter-company invoices: it needs the menu "Approve inter-company invoices" or the company admin.');
        $request->validate(['reason' => 'required|string|max:500']);
        $g = $this->invoiceOr404((int) $id);
        if ($g->ic && $g->ic->status === 'approved') return back()->with('error', 'Already approved: cancel its purchase instead.');
        $vals = ['group_store_id' => $g->seller->group, 'from_store_id' => $g->seller->store_id, 'invoice_no' => $g->invoice_no, 'invoice_date' => substr((string) $g->in_date, 0, 10),
            'amount' => (float) $g->grand_total, 'status' => 'rejected', 'reason' => $request->reason, 'decided_by' => Auth::id(), 'decided_at' => now(), 'updated_at' => now()];
        DB::table('ic_invoices')->updateOrInsert(['to_store_id' => $this->sid(), 'goods_out_id' => $g->id], $vals + ['created_at' => now()]);
        return redirect()->route('ic-invoices.index')->with('success', 'Invoice ' . $g->invoice_no . ' rejected. Tell ' . $g->seller->name . ' so they can correct it (credit note).');
    }

    /** a rejected one can be looked at again */
    public function reopen($id)
    {
        if (!$this->canApprove()) return back()->with('error', 'Not allowed.');
        $g = $this->invoiceOr404((int) $id);
        if ($g->ic && $g->ic->status === 'rejected') DB::table('ic_invoices')->where('id', $g->ic->id)->update(['status' => 'pending', 'updated_at' => now()]);
        return back()->with('success', 'Back in To approve.');
    }
}
