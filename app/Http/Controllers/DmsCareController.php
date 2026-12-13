<?php

namespace App\Http\Controllers;

use App\Models\DmsDocumentDetail;
use App\Models\DmsDocuments;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-05) Company documents, the renewal part:
 *  - renew(): the renewed document is a new record (new reference, dates, files, cost) linked to the old one, which is
 *    kept as history (status Renewed, when, by whom). Works for expired, expiring or valid documents (early renewal).
 *  - care(): responsible person, own reminder days and notes of a document.
 *  - show(): a document with its files and the whole renewal history (every version, newest first).
 *  - removeFile(): removes a file of the user's own company only (the old one did not check the company).
 */
class DmsCareController extends Controller
{
    private function sid(): int { return (int) Auth::user()->store_id; }

    private function doc($id): DmsDocuments
    {
        return DmsDocuments::with('type')->where('store_id', $this->sid())->findOrFail($id);
    }

    /** save an uploaded file the same way as new documents (unique name, compressed) */
    private function saveFile($file, int $docId): string
    {
        $ctl = app(MobizErpController::class);
        $m = new \ReflectionMethod($ctl, 'dms_saveFile'); $m->setAccessible(true);
        return $m->invoke($ctl, $file, $docId);
    }

    public function renew(Request $request, $id)
    {
        $old = $this->doc($id);
        if ($old->status === 'Renewed') return back()->with('error', 'This document was already renewed.');
        $v = $request->validate([
            'reference_no' => 'required|string|max:255', 'issue_date' => 'required|date', 'expired_date' => 'nullable|date|after_or_equal:issue_date',
            'renewal_cost' => 'nullable|numeric|min:0', 'notes' => 'nullable|string|max:2000', 'owner_user_id' => 'nullable|integer', 'remind_days' => 'nullable|integer|min:1|max:365',
            'files' => 'nullable|array|max:10', 'files.*' => 'file|max:20480',
        ], ['files.*.max' => 'Each file can be up to 20 MB.', 'expired_date.after_or_equal' => 'The new expiry date must be on or after the issue date.']);
        if (!empty($v['owner_user_id'])) abort_unless(User::where('store_id', $this->sid())->whereKey($v['owner_user_id'])->exists(), 422);
        $new = DB::transaction(function () use ($old, $v, $request) {
            $new = DmsDocuments::create([
                'dms_type_id' => $old->dms_type_id, 'reference_no' => $v['reference_no'], 'issue_date' => $v['issue_date'], 'expired_date' => $v['expired_date'] ?? null,
                'status' => 'Active', 'store_id' => $old->store_id, 'user_id' => (int) Auth::id(), 'renewed_from_id' => $old->id,
                'owner_user_id' => $v['owner_user_id'] ?? $old->owner_user_id, 'remind_days' => $v['remind_days'] ?? $old->remind_days,
                'renewal_cost' => $v['renewal_cost'] ?? null, 'notes' => $v['notes'] ?? null,
            ]);
            if ($old->asset_type_id) $new->forceFill(['asset_type_id' => $old->asset_type_id])->save();   // (2026-12-13) the renewal stays on its asset type
            foreach ((array) $request->file('files', []) as $f) {
                DmsDocumentDetail::create(['dms_document_id' => $new->id, 'file_path' => $this->saveFile($f, (int) $new->id)]);
            }
            $old->update(['status' => 'Renewed', 'renewed_at' => now(), 'renewed_by' => (int) Auth::id()]);
            return $new;
        });
        return redirect()->route('documents.view', $new->id)->with('success', ($old->type->name ?? 'Document') . ' renewed' . ($new->expired_date ? ' until ' . \Carbon\Carbon::parse($new->expired_date)->format('d M Y') : '') . '. The previous one is kept in the history.');
    }

    public function care(Request $request, $id)
    {
        $d = $this->doc($id);
        $v = $request->validate(['owner_user_id' => 'nullable|integer', 'remind_days' => 'nullable|integer|min:1|max:365', 'notes' => 'nullable|string|max:2000']);
        if (!empty($v['owner_user_id'])) abort_unless(User::where('store_id', $this->sid())->whereKey($v['owner_user_id'])->exists(), 422);
        $d->update(['owner_user_id' => $v['owner_user_id'] ?? null, 'remind_days' => $v['remind_days'] ?? null, 'notes' => $v['notes'] ?? null, 'last_alert_days' => null]);
        return back()->with('success', 'Saved.');
    }

    public function show($id)
    {
        $d = DmsDocuments::with(['type', 'details', 'owner:id,name', 'renewedBy:id,name', 'assetType:id,name'])->where('store_id', $this->sid())->findOrFail($id);
        // every version of this document: walk back through renewed_from, and forward to the ones renewed from it
        $chain = collect([$d]); $cur = $d; $guard = 0;
        while ($cur->renewed_from_id && $guard++ < 50) {
            $cur = DmsDocuments::withTrashed()->with(['details', 'renewedBy:id,name'])->where('store_id', $this->sid())->find($cur->renewed_from_id);
            if (!$cur) break; $chain->push($cur);
        }
        $cur = $d; $guard = 0;
        while ($guard++ < 50 && ($next = DmsDocuments::with(['details', 'renewedBy:id,name'])->where('store_id', $this->sid())->where('renewed_from_id', $cur->id)->first())) {
            $chain->prepend($next); $cur = $next;
        }
        $users = User::where('store_id', $this->sid())->orderBy('name')->get(['id', 'name']);
        $dec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
        return view('dms.documents-view', compact('d', 'chain', 'users', 'dec'));
    }

    public function attach(Request $request, $id)
    {
        $d = $this->doc($id);
        if ($d->status === 'Renewed') return back()->with('error', 'Files go on the current version of the document.');
        $request->validate(['files' => 'required|array|max:10', 'files.*' => 'file|max:20480'], ['files.*.max' => 'Each file can be up to 20 MB.']);
        foreach ($request->file('files') as $f) DmsDocumentDetail::create(['dms_document_id' => $d->id, 'file_path' => $this->saveFile($f, (int) $d->id)]);
        return back()->with('success', count($request->file('files')) . ' file(s) added.');
    }

    public function removeFile(Request $request, $detailId)
    {
        $f = DmsDocumentDetail::whereIn('dms_document_id', DmsDocuments::where('store_id', $this->sid())->select('id'))->findOrFail($detailId);
        $path = storage_path('app/public/documents/' . $f->file_path);
        if (is_file($path)) @unlink($path);
        $f->delete();
        return back()->with('success', 'File removed.');
    }
}
