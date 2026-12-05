<?php

namespace App\Services;

use App\Models\Currancy;
use App\Models\JobActivityMaster;
use App\Models\JobMaster;
use App\Models\Quotation;
use App\Models\QuotationActivity;
use App\Models\QuotationAuditLog;
use App\Models\QuotationDetail;
use App\Models\InvoiceNumber;
use App\Models\Store;
use App\Models\StoreMailSetting;
use App\Models\Trademark;
use App\Models\TrademarkReminder;
use App\Models\TrademarkStatusLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * (2026-12-05) Trademark renewals: the renewal quotation in one click, reminder emails to the client (by hand or the
 * daily trademarks:renewal-reminders), marking a mark renewed.
 */
class TrademarkRenewal
{
    /** the job type used for renewals: an active job master whose name has "renew" (a trademark one first) */
    public static function renewalJobType(int $storeId): ?JobMaster
    {
        return JobMaster::where('store_id', $storeId)->where('active', 1)->where('name', 'like', '%renew%')
            ->orderByRaw("CASE WHEN UPPER(name) LIKE '%TRADEMARK%' THEN 0 ELSE 1 END")->orderBy('id')->first();
    }

    /**
     * A draft quotation for the mark's client: one line (renewal job type, the mark's class and country) with the job
     * type's activities. Each activity's price is the last price quoted for it in this company (else its cost); VAT
     * from the activity's product. The user checks it and sends it for approval as usual.
     */
    public static function createQuote(Trademark $t, int $userId): Quotation
    {
        $job = self::renewalJobType((int) $t->store_id);
        if (!$job) throw new \RuntimeException('Add a job type with "Renewal" in its name (Job master) to create renewal quotations.');
        $currencyId = Currancy::where('store_id', $t->store_id)->where('is_default', 1)->whereNull('deleted_at')->value('id');
        $acts = JobActivityMaster::with('product.taxx')->where('job_id', $job->id)->orderBy('sequence')->get();
        if ($acts->isEmpty()) throw new \RuntimeException('The job type "' . $job->name . '" has no activities yet.');

        return DB::transaction(function () use ($t, $userId, $job, $currencyId, $acts) {
            $q = Quotation::create([
                'store_id' => $t->store_id, 'user_id' => $userId, 'customer_id' => $t->customer_id,
                'valid_until' => now()->addDays(30)->toDateString(), 'total_cost' => 0, 'status' => 'Draft',
                'quotation_no' => InvoiceNumber::nextInvoiceNumber('quotation', $t->store_id),
                'customer_status' => 'Not Sent', 'fast_track' => 'No',
                'remarks' => 'Renewal of ' . $t->trademark . ($t->renewal_date ? ' (due ' . $t->renewal_date->format('d M Y') . ')' : ''),
            ]);
            $d = QuotationDetail::create([
                'store_id' => $t->store_id, 'user_id' => $userId, 'quotation_id' => $q->id, 'job_id' => $job->id,
                'country_id' => $t->country_id, 'class_id' => $t->class_id, 'status' => 'Pending', 'trademark_id' => $t->id, 'currency_id' => $currencyId,
            ]);
            $total = 0.0;
            foreach ($acts as $a) {
                $last = DB::table('quotation_activities')->where('store_id', $t->store_id)->where('activity_id', $a->id)->whereNull('deleted_at')
                    ->where('amount', '>', 0)->orderByDesc('id')->value('amount');
                $amount = round((float) ($last ?? $a->cost ?? 0), 2);
                $pct = (float) ($a->product->taxx->percentage ?? 0);
                $tax = round($amount * $pct / 100, 2);
                QuotationActivity::create([
                    'store_id' => $t->store_id, 'user_id' => $userId, 'quotation_detail_id' => $d->id, 'activity_id' => $a->id,
                    'group_id' => $a->group_id, 'currency_id' => $currencyId, 'cost' => $a->cost ?? 0, 'amount' => $amount,
                    'status' => 'Pending', 'tax' => $tax, 'total_amount' => $amount + $tax, 'vat_type' => $pct > 0 ? 'vat' : 'no_vat',
                ]);
                $total += (float) ($a->cost ?? 0);
            }
            $q->update(['total_cost' => $total]);
            QuotationAuditLog::create(['quotation_id' => $q->id, 'user_id' => $userId, 'store_id' => $t->store_id,
                'field_name' => 'Created', 'old_value' => null, 'new_value' => 'Renewal quotation for ' . $t->trademark]);
            return $q;
        });
    }

    /** the store's SMTP account as a mailer (same as the document email); throws when email is not set up */
    public static function mailer(int $storeId): array
    {
        $ms = StoreMailSetting::where('store_id', $storeId)->first();
        if (!$ms) throw new \RuntimeException('Email is not set up for this company (user menu > Store email settings).');
        $name = 'store_smtp_' . $storeId;
        config(['mail.mailers.' . $name => ['transport' => 'smtp', 'host' => $ms->host, 'port' => (int) $ms->port,
            'encryption' => $ms->encryption ?: null, 'username' => $ms->username ?: null, 'password' => $ms->plainPassword(), 'timeout' => 20]]);
        if (method_exists(app('mail.manager'), 'purge')) app('mail.manager')->purge($name);
        return [$name, $ms];
    }

    /** emails the client about the renewal; logs it; returns the address used */
    public static function emailClient(Trademark $t, ?int $userId, string $channel = 'email', ?int $daysBefore = null): string
    {
        $t->loadMissing(['customer', 'classMaster', 'country']);
        $to = trim((string) ($t->customer->email ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('The client ' . ($t->customer->name ?? '') . ' has no valid email address.');
        [$mailer, $ms] = self::mailer((int) $t->store_id);
        $store = Store::find($t->store_id);
        $company = $store->invoice_company_name ?: ($store->name ?? '');
        $data = ['t' => $t, 'company' => $company, 'store' => $store, 'days' => $t->renewal_days];
        Mail::mailer($mailer)->send('emails.trademark-renewal', $data, function ($m) use ($to, $t, $company, $ms) {
            $m->to($to)->subject('Renewal due: ' . $t->trademark . ($t->renewal_date ? ' (' . $t->renewal_date->format('d M Y') . ')' : ''));
            $m->from($ms->from_address, $ms->from_name ?: $company);
        });
        TrademarkReminder::create(['store_id' => $t->store_id, 'trademark_id' => $t->id, 'channel' => $channel, 'days_before' => $daysBefore,
            'sent_to' => $to, 'user_id' => $userId, 'created_at' => now()]);
        return $to;
    }

    /** renewed: next renewal date (given, else the current one + the term), status Registered, timeline entry */
    public static function markRenewed(Trademark $t, ?string $nextDate, ?string $note): void
    {
        $from = $t->status;
        $base = $t->renewal_date ?: now();
        $t->renewal_date = $nextDate ?: $base->copy()->addYears(Trademark::TERM_YEARS)->toDateString();
        $t->status = 'Registered';
        DB::transaction(function () use ($t, $from, $note) {
            $t->save();
            TrademarkStatusLog::record($t, $from, 'Registered', 'Renewed until ' . \Carbon\Carbon::parse($t->renewal_date)->format('d M Y') . ($note ? ' · ' . $note : ''));
        });
    }
}
