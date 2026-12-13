<?php

namespace App\Console\Commands;

use App\Models\DmsDocuments;
use App\Models\Store;
use App\Models\User;
use App\Services\SystemSetupService;
use App\Services\TrademarkRenewal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-05) Company document expiry alerts, for companies with System setup "document_expiry_alerts" = yes.
 * Each current document with an expiry date is alerted at its reminder (its own "remind days before", else 30), then
 * 7 days before, on the day, and once after it expired; each step once. The responsible person is told (app + email);
 * when nobody is responsible, the admins and operations managers.
 *   php artisan documents:expiry-alerts [--dry-run]
 */
class DocumentExpiryAlerts extends Command
{
    protected $signature = 'documents:expiry-alerts {--dry-run}';
    protected $description = 'Alert the responsible people before company documents expire';

    public function handle(): int
    {
        if (!Schema::hasColumn('dms_documents', 'last_alert_days')) { $this->error('Run 19_documents_renewal.sql first.'); return 1; }
        $dry = (bool) $this->option('dry-run'); $n = 0;
        $docs = DmsDocuments::with(['type', 'owner', 'assetType:id,name'])->where('status', 'Active')->whereNotNull('expired_date')
            ->where('expired_date', '<=', now()->addDays(365)->toDateString())->get()->groupBy('store_id');
        foreach ($docs as $sid => $list) {
            if (strtolower((string) SystemSetupService::getOptional($sid, 'document_expiry_alerts', 'no')) !== 'yes') continue;
            $store = Store::find($sid); $company = $store->invoice_company_name ?: ($store->name ?? '');
            $mailer = null; $ms = null; try { [$mailer, $ms] = TrademarkRenewal::mailer((int) $sid); } catch (\Throwable $e) {}
            $managers = null;
            foreach ($list as $d) {
                $days = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($d->expired_date)->startOfDay(), false);
                $first = (int) ($d->remind_days ?: 30);
                $steps = collect([$first, 7, 0])->unique()->sortDesc()->values();
                $reached = $days < 0 ? -1 : $steps->filter(fn ($s) => $days <= $s)->min();
                if ($reached === null) continue;
                if ($d->last_alert_days !== null && (int) $d->last_alert_days <= $reached) continue;
                $what = ($d->type->name ?? 'Document') . ' ' . $d->reference_no . ($d->asset_type_id && $d->assetType ? ' (' . $d->assetType->name . ')' : '');   // (2026-12-13) names the asset type it belongs to
                $msg = $days < 0 ? "$what expired " . abs($days) . ' day' . (abs($days) === 1 ? '' : 's') . ' ago.' : ($days === 0 ? "$what expires today." : "$what expires in $days day" . ($days === 1 ? '' : 's') . ' (' . \Carbon\Carbon::parse($d->expired_date)->format('d M Y') . ').');
                $to = $d->owner ? collect([$d->owner]) : ($managers ??= User::where('store_id', $sid)->whereHas('role', fn ($q) => $q->where('is_admin', 1)->orWhere('is_operations_manager', 1))->get());
                if ($dry) { $this->line("store $sid · $msg → " . $to->pluck('name')->implode(', ')); $n++; continue; }
                foreach ($to as $u) {
                    try { \App\Services\NotificationService::sendUserNotification($u->id, $days < 0 ? 'Document expired' : 'Document expiring', $msg . ' Renew it on the Documents page.', ['url' => url('documents/' . $d->id . '/view')], $d->id, 'DmsDocument'); } catch (\Throwable $e) {}
                    if ($mailer && filter_var($u->email, FILTER_VALIDATE_EMAIL)) {
                        try {
                            Mail::mailer($mailer)->html('<p>Dear ' . e($u->name) . ',</p><p>' . e($msg) . '</p><p><a href="' . e(url('documents/' . $d->id . '/view')) . '">Open the document</a> to renew it (new reference, dates and file; the current one is kept in the history).</p><p>' . e($company) . '</p>',
                                function ($m) use ($u, $what, $days, $ms, $company) { $m->to($u->email)->subject(($days < 0 ? 'Expired: ' : 'Expiring: ') . $what)->from($ms->from_address, $ms->from_name ?: $company); });
                        } catch (\Throwable $e) { Log::warning('Document expiry email not sent', ['doc' => $d->id, 'error' => $e->getMessage()]); }
                    }
                }
                $d->forceFill(['last_alert_days' => $reached, 'last_alert_at' => now()])->save();
                $n++;
            }
        }
        $this->info(($dry ? 'Would send ' : 'Sent ') . $n . ' alert(s).');
        return 0;
    }
}
