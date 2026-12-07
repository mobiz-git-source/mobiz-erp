<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * (2026-12-07) One check for "is this opening-balance number already used in this company?", used by every way a
 * customer opening balance is entered: single entry, the Excel preview / confirm import and the Tally upload.
 *
 * Why: in 2025 store 18's Tally opening balances were imported twice (2025-03-10 and again 2025-04-12), so 114
 * invoices showed as outstanding twice: the first copy was paid through the group, the second stayed open on the
 * statement. The checks then looked only at the opening-balance register (customer_opening_balance); this one also
 * looks at the customer outstanding rows themselves (invoice_outstanding, type 'Balance', not cancelled), for ANY
 * customer of the company (Musaffah City / LULU EXPRESS both had 83238, 409.50).
 *
 * (2026-12-07, 2nd pass) a duplicate is the same number WITH THE SAME AMOUNT. The live data has many numbers used
 * more than once on purpose: part balances of one invoice (Al Mawal 82784: 167 + 18), credit notes numbered "1",
 * "round-adjustment" lines, the same reference on two customers with different amounts. Those stay allowed.
 * No database unique index for the same reason (SQL 41 PART D is not to be run).
 */
class OpeningBalanceGuard
{
    /**
     * Who already has this number in the company with this amount, as a short text ("LULU EXPRESS ..., dated
     * 2025-09-20, 409.50"), or null when it is free. $amount = DR - CR (signed, as on the outstanding row); null = any
     * amount (the on-blur hint on the single-entry form, before an amount is typed). Case and spaces don't matter.
     */
    public static function takenBy(int $storeId, string $invoiceNo, ?float $amount = null, bool $lock = false): ?string
    {
        $amt = $amount === null ? null : round($amount, 2);
        $no = strtolower(trim($invoiceNo));
        if ($no === '') {
            return null;
        }

        $reg = DB::table('customer_opening_balance as b')
            ->leftJoin('customers as c', 'c.id', '=', 'b.customer_id')
            ->where('b.store_id', $storeId)->whereNull('b.deleted_at')
            ->whereRaw('LOWER(TRIM(b.invoice_no)) = ?', [$no])
            // register amount: DR - CR; rows from the old imports have neither, only balance_amount (unsigned)
            ->when($amt !== null, fn ($q) => $q->whereRaw('(CASE WHEN COALESCE(b.dr,0) <> 0 OR COALESCE(b.cr,0) <> 0
                    THEN ROUND(COALESCE(b.dr,0) - COALESCE(b.cr,0), 2) = ? ELSE ROUND(ABS(COALESCE(b.balance_amount,0)), 2) = ? END)', [$amt, abs($amt)]))
            ->selectRaw('c.name, b.invoice_date as d, CASE WHEN COALESCE(b.dr,0) <> 0 OR COALESCE(b.cr,0) <> 0
                    THEN COALESCE(b.dr,0) - COALESCE(b.cr,0) ELSE b.balance_amount END as a');
        if ($lock) {
            $reg->lockForUpdate();
        }
        $hit = $reg->first();

        if (!$hit) {
            $out = DB::table('invoice_outstanding as io')
                ->leftJoin('customers as c', 'c.id', '=', 'io.customer_id')
                ->where('io.store_id', $storeId)->where('io.invoice_type', 'Balance')
                ->whereRaw('COALESCE(io.status, 1) <> 0')->whereNull('io.deleted_at')
                // plain = (not LOWER/TRIM) so an index on invoice_no can be used on this big table; the column's
                // collation already ignores case and trailing spaces
                ->where('io.invoice_no', trim($invoiceNo))
                ->when($amt !== null, fn ($q) => $q->whereRaw('ROUND(io.amount, 2) = ?', [$amt]))
                ->select('c.name', 'io.invoice_date as d', 'io.amount as a');
            if ($lock) {
                $out->lockForUpdate();
            }
            $hit = $out->first();
        }

        if (!$hit) {
            return null;
        }
        return trim(($hit->name ?: 'another customer') . ($hit->d ? ', dated ' . substr((string) $hit->d, 0, 10) : '')
            . ($hit->a !== null ? ', ' . number_format((float) $hit->a, 2) : ''));
    }

    /** the message shown when a number is taken */
    public static function message(string $invoiceNo, string $takenBy): string
    {
        return "Opening balance {$invoiceNo} with this amount already exists ({$takenBy}). Not added again.";
    }

    /** a unique-key refusal from the database (kept in case one is added later) */
    public static function isDuplicateKey(\Throwable $e): bool
    {
        return $e instanceof \Illuminate\Database\QueryException
            && ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry'));
    }
}
