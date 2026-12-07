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
 * customer of the company: a Tally invoice number is unique in the company, so the same number on another customer
 * (Musaffah City / LULU EXPRESS 83238) is a mistake to stop and look at, not a second invoice.
 *
 * The database has the last word: SQL 41 adds a unique index on the register (company + number, live rows only),
 * so even two uploads at the same moment cannot both get in.
 */
class OpeningBalanceGuard
{
    /**
     * Who already has this number in the company, as a short text ("LULU EXPRESS ..., entered 2025-09-20"),
     * or null when it is free. Case and surrounding spaces don't matter.
     */
    public static function takenBy(int $storeId, string $invoiceNo, bool $lock = false): ?string
    {
        $no = strtolower(trim($invoiceNo));
        if ($no === '') {
            return null;
        }

        $reg = DB::table('customer_opening_balance as b')
            ->leftJoin('customers as c', 'c.id', '=', 'b.customer_id')
            ->where('b.store_id', $storeId)->whereNull('b.deleted_at')
            ->whereRaw('LOWER(TRIM(b.invoice_no)) = ?', [$no])
            ->select('c.name', 'b.invoice_date as d');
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
                ->select('c.name', 'io.invoice_date as d');
            if ($lock) {
                $out->lockForUpdate();
            }
            $hit = $out->first();
        }

        if (!$hit) {
            return null;
        }
        return trim(($hit->name ?: 'another customer') . ($hit->d ? ', dated ' . substr((string) $hit->d, 0, 10) : ''));
    }

    /** the message shown when a number is taken */
    public static function message(string $invoiceNo, string $takenBy): string
    {
        return "Opening balance {$invoiceNo} already exists ({$takenBy}). Not added again.";
    }

    /** a unique-index refusal from the database (SQL 41) - another upload got the same number in first */
    public static function isDuplicateKey(\Throwable $e): bool
    {
        return $e instanceof \Illuminate\Database\QueryException
            && ((string) $e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate entry'));
    }
}
