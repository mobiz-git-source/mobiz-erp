<?php

namespace App\Http\Controllers;

use App\Models\ClientLink;
use App\Models\Trademark;
use App\Models\TrademarkDocument;
use App\Models\TrademarkReminder;
use App\Services\SystemSetupService;
use App\Services\TrademarkRenewal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * (2026-12-05) Stage 4 of the trademark module: documents on a trademark, renewals (page, renewal quotation, reminders,
 * renewed), the client's status link (also the public page /client/{token}).
 */
class TrademarkCareController extends Controller
{
    private function mark($id): Trademark
    {
        return Trademark::where('store_id', Auth::user()->store_id)->findOrFail($id);
    }

    /* ------------------------------ documents ------------------------------ */

    public function docUpload(Request $request, $id)
    {
        $t = $this->mark($id);
        $request->validate([
            'files' => 'required|array|max:10',
            'files.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx',
            'doc_type' => 'required|in:' . implode(',', TrademarkDocument::TYPES),
            'title' => 'nullable|string|max:255',
            'expiry_date' => 'nullable|date',
        ], ['files.*.max' => 'Each file can be up to 20 MB.', 'files.*.mimes' => 'PDF, image, Word or Excel files only.']);
        $dir = storage_path('app/trademark-docs/' . $t->store_id);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $n = 0;
        foreach ($request->file('files') as $f) {
            if (!$f || !$f->isValid()) continue;
            $orig = $f->getClientOriginalName();
            $ext = strtolower($f->getClientOriginalExtension() ?: 'pdf');
            $name = $t->id . '-' . Str::lower(Str::random(8)) . '-' . Str::limit(Str::slug(pathinfo($orig, PATHINFO_FILENAME)) ?: 'file', 60, '') . '.' . $ext;
            $f->move($dir, $name);
            \App\Services\DmsFileCompressor::compressInPlaceLater($dir . '/' . $name);
            TrademarkDocument::create([
                'store_id' => $t->store_id, 'trademark_id' => $t->id, 'doc_type' => $request->doc_type,
                'title' => $request->title ?: null, 'file_name' => $name, 'original_name' => mb_substr($orig, 0, 255),
                'size_bytes' => (int) @filesize($dir . '/' . $name), 'expiry_date' => $request->expiry_date ?: null,
                'shared' => $request->boolean('shared'), 'uploaded_by' => Auth::id(),
            ]);
            $n++;
        }
        return back()->with('success', $n . ' document' . ($n === 1 ? '' : 's') . ' added to ' . $t->trademark . '.');
    }

    public function docOpen($id, $docId)
    {
        $t = $this->mark($id);
        $d = TrademarkDocument::where('trademark_id', $t->id)->where('store_id', $t->store_id)->findOrFail($docId);
        abort_unless(is_file($d->path()), 404, 'The file is missing on the server.');
        return response()->file($d->path(), ['Content-Disposition' => 'inline; filename="' . addslashes($d->original_name ?: $d->file_name) . '"']);
    }

    public function docUpdate(Request $request, $id, $docId)
    {
        $t = $this->mark($id);
        $d = TrademarkDocument::where('trademark_id', $t->id)->findOrFail($docId);
        $d->shared = $request->boolean('shared');
        $d->save();
        return back()->with('success', $d->shared ? 'The client can now see this document on their link.' : 'Document hidden from the client link.');
    }

    public function docDelete($id, $docId)
    {
        $t = $this->mark($id);
        $d = TrademarkDocument::where('trademark_id', $t->id)->findOrFail($docId);
        $d->delete();
        return back()->with('success', 'Document removed.');
    }

    /* ------------------------------ renewals ------------------------------ */

    public function renewals(Request $request)
    {
        $sid = (int) Auth::user()->store_id;
        $today = now()->startOfDay();
        $marks = Trademark::with(['customer:id,name,email,contact_number,whatsapp_number', 'classMaster:id,name', 'country:id,name'])
            ->where('store_id', $sid)->whereNotNull('renewal_date')->where('renewal_date', '<=', now()->addDays(365)->toDateString())
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '<>', 'Expired'))
            ->orderBy('renewal_date')->get();
        $missing = Trademark::with(['customer:id,name', 'classMaster:id,name', 'country:id,name'])
            ->where('store_id', $sid)->whereNull('renewal_date')->whereIn('status', ['Registered', 'Published', 'Under Examination', 'Filed'])
            ->orderBy('trademark')->get();
        $last = TrademarkReminder::whereIn('trademark_id', $marks->pluck('id')->all() ?: [0])
            ->orderByDesc('id')->get()->unique('trademark_id')->keyBy('trademark_id');
        $quotes = DB::table('quotation_details as d')->join('quotations as q', 'q.id', '=', 'd.quotation_id')
            ->whereIn('d.trademark_id', $marks->pluck('id')->all() ?: [0])->whereNull('d.deleted_at')->whereNull('q.deleted_at')
            ->where('q.created_at', '>=', now()->subMonths(13))->where('q.remarks', 'like', 'Renewal of %')
            ->orderByDesc('q.id')->get(['d.trademark_id', 'q.id', 'q.quotation_no', 'q.status'])->unique('trademark_id')->keyBy('trademark_id');
        $jobType = TrademarkRenewal::renewalJobType($sid);
        $mailReady = \App\Models\StoreMailSetting::where('store_id', $sid)->exists();
        $auto = strtolower((string) SystemSetupService::getOptional($sid, 'trademark_renewal_reminders', 'no')) === 'yes';
        return view('trademarks.renewals', compact('marks', 'missing', 'last', 'quotes', 'jobType', 'mailReady', 'auto', 'today'));
    }

    public function quote($id)
    {
        $t = $this->mark($id);
        try {
            $q = TrademarkRenewal::createQuote($t, (int) Auth::id());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('quotations.edit', $q->id)->with('success', 'Renewal quotation ' . $q->quotation_no . ' created as a draft: check the prices and send it for approval.');
    }

    public function remind(Request $request, $id)
    {
        $t = $this->mark($id);
        $ch = $request->input('channel') === 'whatsapp' ? 'whatsapp' : 'email';
        if ($ch === 'whatsapp') {
            TrademarkReminder::create(['store_id' => $t->store_id, 'trademark_id' => $t->id, 'channel' => 'whatsapp', 'days_before' => $t->renewal_days,
                'sent_to' => $request->input('to'), 'user_id' => Auth::id(), 'created_at' => now()]);
            return response()->json(['ok' => true]);
        }
        try {
            $to = TrademarkRenewal::emailClient($t, (int) Auth::id(), 'email', $t->renewal_days);
        } catch (\Throwable $e) {
            return back()->with('error', 'Reminder not sent: ' . $e->getMessage());
        }
        return back()->with('success', 'Renewal reminder for ' . $t->trademark . ' emailed to ' . $to . '.');
    }

    public function renewed(Request $request, $id)
    {
        $t = $this->mark($id);
        $v = $request->validate(['next_date' => 'nullable|date|after:today', 'note' => 'nullable|string|max:300']);
        TrademarkRenewal::markRenewed($t, $v['next_date'] ?? null, $v['note'] ?? null);
        return back()->with('success', $t->trademark . ' renewed until ' . \Carbon\Carbon::parse($t->renewal_date)->format('d M Y') . '.');
    }

    /** renewal date = application date + term for the chosen marks that have none */
    public function fillDates(Request $request)
    {
        $ids = array_map('intval', (array) $request->input('ids', []));
        $marks = Trademark::where('store_id', Auth::user()->store_id)->whereIn('id', $ids ?: [0])->whereNull('renewal_date')->whereNotNull('application_date')->get();
        foreach ($marks as $t) {
            $t->renewal_date = $t->application_date->copy()->addYears(Trademark::TERM_YEARS)->toDateString();
            $t->save();
        }
        $skipped = count($ids) - $marks->count();
        return back()->with('success', $marks->count() . ' renewal date' . ($marks->count() === 1 ? '' : 's') . ' filled in (application date + ' . Trademark::TERM_YEARS . ' years).'
            . ($skipped > 0 ? ' ' . $skipped . ' skipped: no application date.' : ''));
    }

    /* ------------------------------ client link ------------------------------ */

    public function linkInfo($customerId)
    {
        $c = \App\Models\Customer::where('store_id', Auth::user()->store_id)->findOrFail($customerId);
        $l = ClientLink::forCustomer((int) $c->store_id, (int) $c->id, (int) Auth::id());
        $phone = preg_replace('/[^0-9]/', '', (string) ($c->whatsapp_number ?: $c->contact_number));
        return response()->json(['url' => $l->url(), 'active' => (bool) $l->active, 'views' => (int) $l->views,
            'last' => $l->last_viewed_at ? $l->last_viewed_at->diffForHumans() : null, 'phone' => $phone, 'email' => $c->email, 'name' => $c->name]);
    }

    public function linkToggle(Request $request, $customerId)
    {
        $c = \App\Models\Customer::where('store_id', Auth::user()->store_id)->findOrFail($customerId);
        $l = ClientLink::forCustomer((int) $c->store_id, (int) $c->id, (int) Auth::id());
        if ($request->input('do') === 'new') { $l->token = Str::random(40); $l->active = true; }
        else { $l->active = $request->boolean('active'); }
        $l->save();
        return response()->json(['url' => $l->url(), 'active' => (bool) $l->active]);
    }

    /** the public page: no login, the token is the key */
    public function clientPage($token)
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', (string) $token), 404);
        $l = ClientLink::where('token', $token)->first();
        abort_unless($l && $l->active, 404);
        $l->views = (int) $l->views + 1;
        $l->last_viewed_at = now();
        $l->save();
        $store = \App\Models\Store::find($l->store_id);
        $customer = \App\Models\Customer::find($l->customer_id);
        $marks = Trademark::with(['classMaster:id,name', 'country:id,name', 'documents' => fn ($q) => $q->where('shared', 1)])
            ->where('store_id', $l->store_id)->where('customer_id', $l->customer_id)->orderBy('trademark')->get();
        $jobs = DB::table('jobs as j')
            ->leftJoin('job_details as jd0', fn ($x) => $x->on('jd0.job_id', '=', 'j.id')->whereRaw('jd0.id = (SELECT MIN(x0.id) FROM job_details x0 WHERE x0.job_id = j.id)'))->leftJoin('quotation_details as qd0', 'qd0.id', '=', 'j.quotation_detail_id')->leftJoin('job_master as jm', 'jm.id', '=', DB::raw('COALESCE(j.job_master_id, jd0.job_master_id, qd0.job_id)'))
            ->leftJoin('job_activities as a', fn ($x) => $x->on('a.job_id', '=', 'j.id')->whereNull('a.deleted_at'))
            ->leftJoin('job_activity_tasks as t', fn ($x) => $x->on('t.job_activity_id', '=', 'a.id')->whereNull('t.deleted_at'))
            ->where('j.store_id', $l->store_id)->where('j.customer_id', $l->customer_id)->whereNull('j.deleted_at')
            ->groupBy('j.id', 'j.job_number', 'j.trademark_id', 'jm.name', 'j.created_at')
            ->select('j.id', 'j.job_number', 'j.trademark_id', 'jm.name as job_type', 'j.created_at')
            ->selectRaw("COUNT(t.id) tasks, SUM(t.status = 'Completed') done")->orderByDesc('j.id')->get();
        $stage = DB::table('job_activities as a')->leftJoin('job_activity_tasks as t', fn ($x) => $x->on('t.job_activity_id', '=', 'a.id')->whereNull('t.deleted_at'))
            ->whereIn('a.job_id', $jobs->pluck('id')->all() ?: [0])->whereNull('a.deleted_at')
            ->leftJoin('products as p', 'p.id', '=', 'a.name')
            ->groupBy('a.job_id', 'a.id', 'a.name', 'p.name')->select('a.job_id', 'a.id', DB::raw('COALESCE(p.name, a.name) AS name'))
            ->selectRaw("COUNT(t.id) n, SUM(t.status = 'Completed') d")->orderBy('a.id')->get()->groupBy('job_id')
            ->map(fn ($acts) => optional($acts->first(fn ($a) => (int) $a->n === 0 || (int) $a->d < (int) $a->n))->name);
        // (2026-12-05) proposals to answer (approved, not yet answered) and the last answered ones
        $proposals = \App\Models\Quotation::with(['details.trademark:id,trademark', 'details.job:id,name'])
            ->where('store_id', $l->store_id)->where('customer_id', $l->customer_id)->where('status', 'Approved - internal')
            ->whereNull('deleted_at')->orderByDesc('id')->limit(12)->get()
            ->map(function ($q) {
                $q->grand = (float) DB::table('quotation_activities as a')->join('quotation_details as d', 'd.id', '=', 'a.quotation_detail_id')
                    ->where('d.quotation_id', $q->id)->whereNull('a.deleted_at')->whereNull('d.deleted_at')->sum('a.total_amount');
                $q->answer = \App\Models\QuotationResponse::where('quotation_id', $q->id)->orderByDesc('id')->first();
                return $q;
            });
        $currency = (string) (\App\Models\Currancy::where('store_id', $l->store_id)->where('is_default', 1)->whereNull('deleted_at')->value('code') ?? '');
        return view('client.status', compact('store', 'customer', 'marks', 'jobs', 'stage', 'token', 'proposals', 'currency'));
    }

    public function clientDoc($token, $docId)
    {
        $l = ClientLink::where('token', $token)->where('active', 1)->firstOrFail();
        $d = TrademarkDocument::where('store_id', $l->store_id)->where('shared', 1)->findOrFail($docId);
        abort_unless((int) optional($d->trademark)->customer_id === (int) $l->customer_id && is_file($d->path()), 404);
        return response()->file($d->path(), ['Content-Disposition' => 'inline; filename="' . addslashes($d->original_name ?: $d->file_name) . '"']);
    }
}
