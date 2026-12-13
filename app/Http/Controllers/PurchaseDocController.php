<?php

namespace App\Http\Controllers;

use App\Models\DmsDocumentDetail;
use App\Models\DmsDocuments;
use App\Models\DmsType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * (2026-12-13) Purchase documents (75_purchase_documents.sql)
 *  - files on any purchase (supplier invoice, policy, contract...): added on the purchase form or later on the
 *    purchase page, kept in storage/app/purchase-docs/<store>/<purchase> (not public; opened through this controller)
 *  - renewable asset types bought on the purchase (insurance, rent, licence...): renew their company document from
 *    the purchase page; the new version stays linked to the asset type, remembers the purchase (dms_documents.purchase_id)
 *    and can take the purchase's files. With no document yet, the same form adds one and links it.
 */
class PurchaseDocController extends Controller
{
    public const MAX_FILES = 10;

    private static function sid(): int { return (int) Auth::user()->store_id; }

    public static function ready(): bool { return Schema::hasTable('purchase_documents'); }

    private function purchase($id): Purchase
    {
        return Purchase::where('store_id', self::sid())->findOrFail($id);
    }

    /** save uploaded files on a purchase; returns how many were saved */
    public static function saveFiles(Purchase $p, array $files): int
    {
        if (!self::ready()) return 0;
        $n = 0;
        foreach ($files as $f) {
            if (!$f instanceof UploadedFile || !$f->isValid()) continue;
            $orig = $f->getClientOriginalName();
            $ext = strtolower($f->getClientOriginalExtension() ?: pathinfo($orig, PATHINFO_EXTENSION));
            $base = Str::limit(preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($orig, PATHINFO_FILENAME)), 80, '');
            $dir = 'purchase-docs/' . (int) $p->store_id . '/' . (int) $p->id;
            $name = Str::lower(Str::random(6)) . '-' . $base . ($ext !== '' ? '.' . $ext : '');
            $f->storeAs($dir, $name, 'local');
            DB::table('purchase_documents')->insert([
                'purchase_id' => $p->id, 'store_id' => $p->store_id, 'file_path' => $dir . '/' . $name,
                'original_name' => Str::limit($orig, 250, ''), 'size_bytes' => $f->getSize(),
                'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $n++;
        }
        return $n;
    }

    public static function fileRules(): array
    {
        return ['files' => 'nullable|array|max:' . self::MAX_FILES, 'files.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,webp,gif,doc,docx,xls,xlsx,csv,txt,eml,msg'];
    }

    public static function fileMessages(): array
    {
        return ['files.*.max' => 'Each file can be up to 20 MB.', 'files.*.mimes' => 'Attach PDF, pictures, Word, Excel or e-mail files.',
                'files.max' => 'Up to ' . self::MAX_FILES . ' files at a time.', 'files.*.uploaded' => 'A file was too large to upload (max 20 MB each).'];
    }

    public function upload(Request $request, $id)
    {
        if (!self::ready()) return back()->with('error', 'Run 75_purchase_documents.sql first.');
        $p = $this->purchase($id);
        $request->validate(['files' => 'required|array|max:' . self::MAX_FILES] + self::fileRules(), self::fileMessages());
        $n = self::saveFiles($p, (array) $request->file('files', []));
        return back()->with('success', $n . ' file' . ($n === 1 ? '' : 's') . ' attached to ' . $p->invoice_no . '.');
    }

    public function open($id, $docId)
    {
        abort_unless(self::ready(), 404);
        $p = $this->purchase($id);
        $d = DB::table('purchase_documents')->where('store_id', self::sid())->where('purchase_id', $p->id)->whereNull('deleted_at')->where('id', $docId)->first();
        abort_unless($d, 404);
        $path = storage_path('app/' . $d->file_path);
        abort_unless(is_file($path), 404, 'The file is missing on the server.');
        $inline = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'txt'], true);
        return $inline
            ? response()->file($path, ['Content-Disposition' => 'inline; filename="' . addcslashes($d->original_name, '"\\') . '"'])
            : response()->download($path, $d->original_name);
    }

    public function remove($id, $docId)
    {
        abort_unless(self::ready(), 404);
        $p = $this->purchase($id);
        $n = DB::table('purchase_documents')->where('store_id', self::sid())->where('purchase_id', $p->id)->whereNull('deleted_at')->where('id', $docId)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);   // the file stays (history); only the link goes
        return back()->with($n ? 'success' : 'error', $n ? 'File removed from the purchase.' : 'File not found.');
    }

    /**
     * Asset-type lines of a purchase with their current document and a suggested new period
     * (start = day after the current expiry, else the first accrual month; end = last accrual month end).
     */
    public static function renewables(Purchase $p): \Illuminate\Support\Collection
    {
        if (!Schema::hasColumn('dms_documents', 'asset_type_id')) return collect();
        $lines = PurchaseDetail::where('purchase_id', $p->id)->get(['id', 'item_id', 'product_description']);
        $products = Product::where('store_id', self::sid())->whereIn('id', $lines->pluck('item_id'))->where('product_type', 'Asset')->get(['id', 'name'])->keyBy('id');
        if ($products->isEmpty()) return collect();
        $docs = DmsDocuments::with(['type:id,name'])->where('store_id', self::sid())->where('status', 'Active')
            ->whereIn('asset_type_id', $products->keys())->orderBy('expired_date')->get()->groupBy('asset_type_id');
        $acc = DB::table('warehouse_purchase_accrual_amount')->where('purchase_id', $p->id)->whereNull('deleted_at')
            ->select('purchase_detail_id', 'product_id', DB::raw('MIN(accrual_date) a'), DB::raw('MAX(accrual_date) b'))->groupBy('purchase_detail_id', 'product_id')->get();
        $renewedHere = Schema::hasColumn('dms_documents', 'purchase_id')
            ? DmsDocuments::where('store_id', self::sid())->where('purchase_id', $p->id)->pluck('id', 'asset_type_id') : collect();
        $out = collect(); $seen = [];
        foreach ($lines as $l) {
            $pr = $products->get($l->item_id);
            if (!$pr || isset($seen[$pr->id])) continue;
            $seen[$pr->id] = true;
            $doc = optional($docs->get($pr->id))->first();
            $a = $acc->first(fn ($x) => (int) $x->purchase_detail_id === (int) $l->id) ?? $acc->first(fn ($x) => (int) $x->product_id === (int) $pr->id);
            // the period this purchase pays for (its accrual months); without accruals: a year from the day after the current expiry
            if ($a) {
                $from = \Carbon\Carbon::parse($a->a)->startOfMonth(); $to = \Carbon\Carbon::parse($a->b)->endOfMonth();
            } else {
                $from = $doc && $doc->expired_date ? \Carbon\Carbon::parse($doc->expired_date)->addDay() : \Carbon\Carbon::parse($p->in_date);
                $to = $from->copy()->addYear()->subDay();
            }
            // renewal due: no document, or the document ends before the period paid here (a month's tolerance: accruals end on month ends)
            $due = !$doc || !$doc->expired_date || \Carbon\Carbon::parse($doc->expired_date)->lt($to->copy()->subDays(31));
            $out->push((object) [
                'detail_id' => $l->id, 'product_id' => $pr->id, 'name' => $pr->name, 'doc' => $doc,
                'renewed_here' => $renewedHere->get($pr->id), 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'due' => $due,
            ]);
        }
        return $out;
    }

    public function renew(Request $request, $id, $detailId)
    {
        if (!Schema::hasColumn('dms_documents', 'asset_type_id')) return back()->with('error', 'Run 71_asset_type_documents.sql first.');
        $p = $this->purchase($id);
        $line = PurchaseDetail::where('purchase_id', $p->id)->findOrFail($detailId);
        $at = Product::where('store_id', self::sid())->where('product_type', 'Asset')->findOrFail($line->item_id);
        $old = DmsDocuments::with('type')->where('store_id', self::sid())->where('status', 'Active')->where('asset_type_id', $at->id)->orderBy('expired_date')->first();

        $v = $request->validate([
            'dms_type_id' => ($old ? 'nullable' : 'required') . '|integer',
            'reference_no' => 'required|string|max:255', 'issue_date' => 'required|date', 'expired_date' => 'required|date|after_or_equal:issue_date',
            'owner_user_id' => 'nullable|integer', 'remind_days' => 'nullable|integer|min:1|max:365', 'take_purchase_files' => 'nullable|boolean',
        ] + self::fileRules(), [
            'dms_type_id.required' => 'Choose the document type.', 'expired_date.required' => 'Enter the expiry date, the alerts are based on it.',
            'expired_date.after_or_equal' => 'The expiry date must be on or after the start date.',
        ] + self::fileMessages());
        if (!$old) abort_unless(DmsType::where('store_id', self::sid())->whereKey($v['dms_type_id'])->exists(), 422);
        if (!empty($v['owner_user_id'])) abort_unless(User::where('store_id', self::sid())->whereKey($v['owner_user_id'])->exists(), 422);

        $hasOwner = Schema::hasColumn('dms_documents', 'owner_user_id');
        $hasPid = Schema::hasColumn('dms_documents', 'purchase_id');
        $new = DB::transaction(function () use ($old, $v, $request, $at, $p, $hasOwner, $hasPid) {
            $new = DmsDocuments::create([
                'dms_type_id' => $old->dms_type_id ?? $v['dms_type_id'], 'reference_no' => $v['reference_no'], 'issue_date' => $v['issue_date'],
                'expired_date' => $v['expired_date'], 'status' => 'Active', 'store_id' => self::sid(), 'user_id' => (int) Auth::id(),
            ]);
            $extra = ['asset_type_id' => $at->id];
            if ($hasPid) $extra['purchase_id'] = $p->id;
            if ($hasOwner) {
                $extra['owner_user_id'] = $v['owner_user_id'] ?? ($old->owner_user_id ?? null);
                $extra['remind_days'] = $v['remind_days'] ?? ($old->remind_days ?? null);
                if ($old) { $extra['renewed_from_id'] = $old->id; $extra['renewal_cost'] = null; }
            }
            $new->forceFill($extra)->save();

            $ctl = app(MobizErpController::class);
            $save = new \ReflectionMethod($ctl, 'dms_saveFile'); $save->setAccessible(true);   // same naming + compression as Documents
            foreach ((array) $request->file('files', []) as $f) {
                DmsDocumentDetail::create(['dms_document_id' => $new->id, 'file_path' => $save->invoke($ctl, $f, (int) $new->id)]);
            }
            if (!empty($v['take_purchase_files']) && self::ready()) {   // the purchase's own files, copied to the document
                foreach (DB::table('purchase_documents')->where('store_id', self::sid())->where('purchase_id', $p->id)->whereNull('deleted_at')->get() as $pd) {
                    $path = storage_path('app/' . $pd->file_path);
                    if (!is_file($path)) continue;
                    $copy = new UploadedFile($path, $pd->original_name, null, null, true);
                    DmsDocumentDetail::create(['dms_document_id' => $new->id, 'file_path' => $save->invoke($ctl, $copy, (int) $new->id)]);
                }
            }
            if ($old) $old->update(['status' => 'Renewed', 'renewed_at' => now(), 'renewed_by' => (int) Auth::id()]);
            return $new;
        });
        \App\Models\AuditLog::saveaccount($p->invoice_no, $p->id, ($old ? 'Renewed ' : 'Added ') . ($new->type->name ?? 'document') . ' ' . $new->reference_no . ' for ' . $at->name . ' until ' . $new->expired_date, 'Purchase document', 'Purchase', now()->toDateString());
        return back()->with('success', ($old ? 'Document renewed' : 'Document added') . ' for ' . $at->name . ': ' . $new->reference_no . ', valid until ' . \Carbon\Carbon::parse($new->expired_date)->format('d M Y') . '. Expiry alerts follow the new date.');
    }
}
