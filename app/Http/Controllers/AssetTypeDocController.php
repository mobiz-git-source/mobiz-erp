<?php

namespace App\Http\Controllers;

use App\Models\AssetType;
use App\Models\DmsDocumentDetail;
use App\Models\DmsDocuments;
use App\Models\DmsType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-13) Asset types <-> company documents (DMS).
 * A renewable asset type (insurance, rent, licence, tenancy...) is bought every year through a purchase; its paper lives
 * in Company documents, which sends the expiry alerts. Here the two are linked: dms_documents.asset_type_id.
 *  - link():   link an existing company document, or add a new one (type, reference, dates, responsible person, files)
 *  - unlink(): removes the link only; the document stays in Company documents
 * Renewing the document (Documents > Renew) keeps the link on the new version, so the asset type always shows the
 * current one. Alerts: documents:expiry-alerts, which names the asset type in the message.
 */
class AssetTypeDocController extends Controller
{
    private function sid(): int { return (int) Auth::user()->store_id; }

    private function ready(): bool { return Schema::hasColumn('dms_documents', 'asset_type_id'); }

    public function link(Request $request, $id)
    {
        if (!$this->ready()) return back()->with('error', 'Run 71_asset_type_documents.sql first.');
        $at = AssetType::where('store_id', $this->sid())->findOrFail($id);

        if ($request->input('mode') === 'existing') {
            $v = $request->validate(['dms_document_id' => 'required|integer'], ['dms_document_id.required' => 'Choose a document.']);
            $d = DmsDocuments::where('store_id', $this->sid())->where('status', 'Active')->findOrFail($v['dms_document_id']);
            $d->forceFill(['asset_type_id' => $at->id])->save();
            return back()->with('success', ($d->type->name ?? 'Document') . ' ' . $d->reference_no . ' linked to ' . $at->name . '.');
        }

        $v = $request->validate([
            'dms_type_id' => 'required|integer', 'reference_no' => 'required|string|max:255',
            'issue_date' => 'required|date', 'expired_date' => 'required|date|after_or_equal:issue_date',
            'owner_user_id' => 'nullable|integer', 'remind_days' => 'nullable|integer|min:1|max:365',
            'files' => 'nullable|array|max:10', 'files.*' => 'file|max:20480',
        ], [
            'dms_type_id.required' => 'Choose the document type.', 'expired_date.required' => 'Enter the expiry date, the alerts are based on it.',
            'expired_date.after_or_equal' => 'The expiry date must be on or after the issue date.', 'files.*.max' => 'Each file can be up to 20 MB.',
        ]);
        abort_unless(DmsType::where('store_id', $this->sid())->whereKey($v['dms_type_id'])->exists(), 422);
        if (!empty($v['owner_user_id'])) abort_unless(User::where('store_id', $this->sid())->whereKey($v['owner_user_id'])->exists(), 422);

        $d = DB::transaction(function () use ($v, $request, $at) {
            $d = DmsDocuments::create([
                'dms_type_id' => $v['dms_type_id'], 'reference_no' => $v['reference_no'], 'issue_date' => $v['issue_date'],
                'expired_date' => $v['expired_date'], 'status' => 'Active', 'store_id' => $this->sid(), 'user_id' => (int) Auth::id(),
            ]);
            $extra = ['asset_type_id' => $at->id];
            if (Schema::hasColumn('dms_documents', 'owner_user_id')) {
                $extra['owner_user_id'] = $v['owner_user_id'] ?? null;
                $extra['remind_days'] = $v['remind_days'] ?? null;
            }
            $d->forceFill($extra)->save();
            $ctl = app(MobizErpController::class);
            $save = new \ReflectionMethod($ctl, 'dms_saveFile'); $save->setAccessible(true);   // same naming + compression as Documents
            foreach ((array) $request->file('files', []) as $f) {
                DmsDocumentDetail::create(['dms_document_id' => $d->id, 'file_path' => $save->invoke($ctl, $f, (int) $d->id)]);
            }
            return $d;
        });
        return back()->with('success', 'Document ' . $d->reference_no . ' added to ' . $at->name . ', expiring ' . \Carbon\Carbon::parse($d->expired_date)->format('d M Y') . '.');
    }

    public function unlink($id, $docId)
    {
        if (!$this->ready()) return back();
        $d = DmsDocuments::where('store_id', $this->sid())->where('asset_type_id', $id)->findOrFail($docId);
        $d->forceFill(['asset_type_id' => null])->save();
        return back()->with('success', 'Unlinked. The document stays in Company documents.');
    }
}
