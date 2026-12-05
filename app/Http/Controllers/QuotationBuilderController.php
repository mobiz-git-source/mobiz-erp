<?php

namespace App\Http\Controllers;

use App\Models\ClassMaster;
use App\Models\Country;
use App\Models\Currancy;
use App\Models\Customer;
use App\Models\JobActivityMaster;
use App\Models\JobMaster;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-05) Quotation builder: one modern page for a new quotation and for editing one. It posts the same fields
 * as before to quotation_store / quotation_update (and the approver decides through quotation_decide), so the saving,
 * numbering, audit log and notifications stay where they are. The job types with their stages, fees and VAT come with
 * the page; a client's contacts and trademarks are fetched when the client is chosen.
 */
class QuotationBuilderController extends Controller
{
    private function sid(): int { return (int) Auth::user()->store_id; }

    /** everything the builder needs besides the quotation */
    private function base(bool $onlyActive): array
    {
        $sid = $this->sid();
        $customers = Customer::where('store_id', $sid)->where('is_customer', 'Yes')->orderBy('name')->get(['id', 'name']);
        $types = JobMaster::where('store_id', $sid)->when($onlyActive, fn ($q) => $q->where('active', 1))->orderBy('name')->get(['id', 'name', 'active']);
        $acts = JobActivityMaster::with(['product:id,name,tax_id', 'product.taxx:id,percentage', 'group:id,name'])
            ->whereIn('job_id', $types->pluck('id')->all() ?: [0])->orderByRaw('COALESCE(sequence, 9999)')->orderBy('id')
            ->get(['id', 'job_id', 'name', 'group_id', 'cost', 'expected_days', 'sequence', 'include_in_quotation']);
        $catalog = $types->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name, 'active' => (bool) $t->active,
            'acts' => $acts->where('job_id', $t->id)->values()->map(fn ($a) => [
                'activity_id' => $a->id, 'name' => $a->product->name ?? (string) $a->name, 'group_id' => $a->group_id, 'group' => $a->group->name ?? null,
                'cost' => (float) $a->cost, 'vat' => (float) ($a->product->taxx->percentage ?? 0), 'days' => (int) $a->expected_days,
                'include' => $a->include_in_quotation === null || (int) $a->include_in_quotation === 1 || $a->include_in_quotation === 'Yes',
            ])->all(),
        ])->values();
        $countries = Country::where('store_id', $sid)->orderBy('name')->get(['id', 'name']);
        if (!$countries->count()) $countries = Country::orderBy('name')->get(['id', 'name']);
        $classes = ClassMaster::where('store_id', $sid)->get(['id', 'name', 'description'])
            ->sortBy(fn ($c) => JobSetupController::classNo($c->name) ? sprintf('%05d', JobSetupController::classNo($c->name)) : 'z' . $c->name)->values();
        $currencies = Currancy::Store()->whereNull('deleted_at')->orderByDesc('is_default')->get(['id', 'code', 'is_default', 'no_of_decimals']);
        $approvers = User::where('store_id', $sid)->whereHas('role', fn ($q) => $q->where('is_operations_manager', 1)->orWhere('is_operations_executive', 1)->orWhere('is_marketing_manager', 1))
            ->orderBy('name')->get(['id', 'name']);
        return compact('customers', 'catalog', 'countries', 'classes', 'currencies', 'approvers');
    }

    public function create()
    {
        $d = $this->base(true);
        $d['quotation'] = null;
        $d['lines'] = [];
        $d['prefillCustomer'] = (int) request('customer_id') ?: null;
        return view('quotations.builder', $d);
    }

    public function edit($id)
    {
        $q = Quotation::with(['details' => fn ($x) => $x->orderBy('id'), 'details.activities' => fn ($x) => $x->orderBy('id'),
                'details.activities.activity.product.taxx', 'details.activities.activity.group', 'customer:id,name', 'approver:id,name', 'user:id,name', 'contactPerson'])
            ->where('store_id', $this->sid())->findOrFail($id);
        $d = $this->base(false);
        $jobsByDetail = DB::table('jobs')->where('quotation_id', $q->id)->whereNull('deleted_at')->pluck('id', 'quotation_detail_id');
        $hasJob = DB::table('jobs')->where('quotation_id', $q->id)->whereNull('deleted_at')->exists();
        $d['lines'] = $q->details->map(fn ($det) => [
            'detail_id' => $det->id, 'job_id' => $det->job_id, 'trademark_id' => $det->trademark_id, 'country_id' => $det->country_id,
            'class_id' => $det->class_id, 'class_description' => $det->class_description, 'currency_id' => $det->currency_id,
            'has_job' => isset($jobsByDetail[$det->id]) || ($hasJob && $q->details->count() === 1),
            'acts' => $det->activities->map(fn ($a) => [
                'id' => $a->id, 'activity_id' => $a->activity_id, 'group_id' => $a->group_id ?: ($a->activity->group_id ?? null),
                'name' => $a->activity->product->name ?? ($a->activity ? (string) $a->activity->name : 'Stage'),
                'group' => $a->activity->group->name ?? null, 'vat' => (float) ($a->activity->product->taxx->percentage ?? 0),
                'cost' => (float) $a->cost, 'amount' => (float) $a->amount, 'vat_type' => $a->vat_type ?: 'no_vat', 'currency_id' => $a->currency_id,
                'status' => $a->status ?: 'Pending',
                'include' => !$a->activity || $a->activity->include_in_quotation === null || (int) $a->activity->include_in_quotation === 1 || $a->activity->include_in_quotation === 'Yes',
            ])->values()->all(),
        ])->values()->all();
        $d['quotation'] = $q;
        $d['prefillCustomer'] = null;
        $u = Auth::user();
        $d['canDecide'] = $q->status === 'Awaiting Approval - internal' && (((int) ($u->role->is_admin ?? 0) === 1) || (int) $q->approver_id === (int) $u->id);
        $d['hasJob'] = $hasJob;
        // (2026-12-05) emailed proposals with their opens, and the client's online answers
        try {
            $d['sends'] = \App\Models\QuotationSend::with('user:id,name')->where('quotation_id', $q->id)->orderByDesc('id')->limit(10)->get();
            $d['answers'] = \App\Models\QuotationResponse::where('quotation_id', $q->id)->orderByDesc('id')->limit(5)->get();
        } catch (\Throwable $e) { $d['sends'] = collect(); $d['answers'] = collect(); }   // tables not created yet
        $emails = collect([optional($q->contactPerson)->email ?? null, DB::table('customers')->where('id', $q->customer_id)->value('email')])->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->unique()->values();
        $d['mailTo'] = $emails->implode(', ');
        $st = \App\Models\Store::find($this->sid()); $d['company'] = $st->invoice_company_name ?: ($st->name ?? '');
        $d['mailReady'] = \App\Models\StoreMailSetting::where('store_id', $this->sid())->exists();
        return view('quotations.builder', $d);
    }

    /** a client's contacts, trademarks (with class and country) and last quotations */
    public function customer($id)
    {
        $sid = $this->sid();
        abort_unless(Customer::where('store_id', $sid)->whereKey($id)->exists(), 404);
        return response()->json([
            'contacts' => DB::table('customer_contacts')->where('store_id', $sid)->where('customer_id', $id)->orderBy('name')->get(['id', 'name']),
            'trademarks' => DB::table('trademarks')->where('store_id', $sid)->where('customer_id', $id)->whereNull('deleted_at')->orderBy('trademark')
                ->get(['id', 'trademark', 'class_id', 'country_id', 'status']),
            'quotations' => DB::table('quotations')->where('store_id', $sid)->where('customer_id', $id)->whereNull('deleted_at')->orderByDesc('id')->limit(15)
                ->get(['id', 'quotation_no', 'created_at', 'total_cost']),
        ]);
    }
}
