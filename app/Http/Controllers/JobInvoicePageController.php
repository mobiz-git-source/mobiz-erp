<?php

namespace App\Http\Controllers;

use App\Models\BankMaster;
use App\Models\Currancy;
use App\Models\CurrencyExRate;
use App\Models\IntegrationType;
use App\Models\Job;
use App\Models\StoreSettings;
use Illuminate\Support\Facades\Auth;

/**
 * (2026-12-05) Invoice a job (JobInvoicePageController), on one page: the stages still to invoice (amount left per stage, editable for a part
 * invoice), invoice date, type, VAT, bank, currency, discount and round-off, with live totals. It posts the same
 * fields as before to jobInv_storeInvoice (jobs.store.invoice), which saves the draft invoice for approval.
 * Replaces the two steps before it (jobs/edit "select activities", then jobs/invoice_confirmation).
 */
class JobInvoicePageController extends Controller
{
    public function create($id)
    {
        $sid = (int) Auth::user()->store_id;
        abort_unless((bool) (Auth::user()->role->is_accounts ?? false) || (bool) (Auth::user()->role->is_admin ?? false), 403, 'Invoices are made by accounts.');
        $job = Job::with(['customer:id,name', 'trademark:id,trademark', 'quotation:id,quotation_no',
                'activities' => fn ($q) => $q->orderBy('id'), 'activities.product.taxx', 'activities.quotationActivity', 'activities.master'])
            ->where('store_id', $sid)->findOrFail($id);
        $settings = StoreSettings::where('store_id', $sid)->first();
        $types = IntegrationType::where('store_id', $sid)->get();
        $banks = BankMaster::where('type', 'BANK')->where('store_id', $sid)->get();
        $currencies = Currancy::where('store_id', $sid)->whereNull('deleted_at')->get();
        $base = $currencies->firstWhere('is_default', 1) ?? $currencies->first();
        $rates = [];
        foreach ($currencies as $c) {
            $r = CurrencyExRate::where('currency_id', $c->id)->where('store_id', $sid)->latest('effective_date')->first();
            $rates[$c->id] = $r ? (float) $r->selling_rate : 1;
        }
        $lines = $job->activities->map(function ($a) {
            $value = (float) $a->invoice_amount;                 // the stage's amount before VAT
            $done = (float) $a->paid_amount;                     // already invoiced
            $left = max(0, round($value - $done, 2));
            $tax = !is_null($a->tax) ? (float) $a->tax : (float) ($a->quotationActivity->tax ?? 0);
            $rate = $value > 0 && $tax > 0 ? $tax / $value * 100 : 0;   // VAT as a rate, so a part invoice gets its share
            if (!$rate && $a->vat_type === 'vat') $rate = (float) ($a->product->taxx->percentage ?? 0);
            return ['id' => $a->id, 'product_id' => $a->name, 'name' => $a->title, 'value' => $value, 'done' => $done, 'left' => $left,
                'rate' => round($rate, 4), 'currency_id' => $a->currency_id, 'description' => optional($a->master)->prerequisites];
        })->values();
        $dec = (int) ($base->no_of_decimals ?? 2);
        return view('jobs.invoice', compact('job', 'lines', 'settings', 'types', 'banks', 'currencies', 'base', 'rates', 'dec'));
    }

    public function legacy($id)
    {
        return redirect()->route('jobs.edit', $id);
    }

    /** buy for a job (government fees, agents ...): the stages without a purchase yet; posts to job_storePurchase */
    public function purchase($id)
    {
        $sid = (int) Auth::user()->store_id;
        $job = Job::with(['customer:id,name', 'trademark:id,trademark', 'activities' => fn ($q) => $q->whereNull('purchase_id')->orderBy('id'), 'activities.product.taxx'])
            ->where('store_id', $sid)->findOrFail($id);
        $suppliers = \App\Models\Customer::where('store_id', $sid)->where('is_supplier', 'Yes')->orderBy('name')->get(['id', 'name']);
        $currencies = Currancy::where('store_id', $sid)->whereNull('deleted_at')->orderByDesc('is_default')->orderBy('code')->get();
        $base = $currencies->firstWhere('is_default', 1) ?? $currencies->first();
        $rates = [];
        foreach ($currencies as $c) {
            $r = CurrencyExRate::where('currency_id', $c->id)->where('store_id', $sid)->latest('effective_date')->first();
            $rates[$c->id] = $r ? (float) $r->selling_rate : 1;
        }
        $storeVat = (float) (\App\Models\Store::where('id', $sid)->value('vat_percentage') ?? 0);
        $lines = $job->activities->map(function ($a) use ($storeVat) {
            $cost = (float) ($a->actual_cost ?: $a->cost);
            $hasTax = (int) ($a->product->tax_id ?? 0) !== 0;
            return ['id' => $a->id, 'product_id' => $a->name, 'name' => $a->title, 'cost' => $cost, 'value' => (float) $a->invoice_amount,
                'vat' => $hasTax ? (float) ($a->product->taxx->percentage ?? $storeVat) : 0, 'currency_id' => $a->currency_id, 'pick' => $cost > 0];
        })->values();
        $dec = (int) ($base->no_of_decimals ?? 2);
        return view('jobs.purchase', compact('job', 'lines', 'suppliers', 'currencies', 'base', 'rates', 'dec'));
    }
}
