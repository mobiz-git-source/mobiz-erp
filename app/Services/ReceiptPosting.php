<?php

namespace App\Services;

use App\Models\AccountHead;
use App\Models\AccountTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-11-18) Customer receipt (payment_collection_master) GL posting, shared by the mobile app
 * (App\Mobile\Models\PaymentCollectionApi::create_collection) and the ERP (Repost receipts, app tab).
 * Before, each had its own copy; a missing account skipped that leg silently (an unbalanced receipt), and the
 * ERP repost passed the store and user into the wrong columns.
 *
 *   Dr  by collection type:  Cash     -> the salesman's cash GL (users.gl_id of the receipt's user)
 *                            Cheque   -> PDC receivable (account_heads.is_pdc_receivable); cleared to the bank later
 *                            Card     -> card clearing (is_card_clearing)
 *                            Transfer -> the bank's GL (bank_master.gl of the receipt's bank_id)
 *       total_amount
 *   Cr  customer receivable  total_amount - round_off
 *   Cr/Dr round off          round_off (positive = Cr)
 * Every account is checked before anything is written; DR must equal CR exactly.
 */
class ReceiptPosting
{
    /**
     * $o: type (transaction type, default 'PaymentCollection'), narration (default 'PaymentCollection'.voucher),
     *     credit_gl (default the customer's receivable GL), debit_gl (overrides the account picked by type),
     *     user_id (who posted; default the logged-in user, else the receipt's user).
     */
    public static function post($m, $groupNo, array $o = []): void
    {
        $storeId = (int) $m->store_id;
        $dec = SalesInvoicePosting::storeDecimals($storeId);
        $type = $o['type'] ?? 'PaymentCollection';
        $narration = $o['narration'] ?? ('PaymentCollection' . $m->voucher_no);
        $userId = $o['user_id'] ?? (optional(Auth::user())->id ?? $m->user_id);
        $kind = strtolower(trim((string) $m->collection_type));
        $total = round((float) $m->total_amount, $dec);
        $roundOff = round((float) ($m->round_off ?? 0), $dec);

        // ---- accounts first
        $debitGl = $o['debit_gl'] ?? self::debitAccount($m, $kind, $storeId);
        $creditGl = $o['credit_gl'] ?? null;
        if (!$creditGl) {
            $c = DB::table('customers')->where('id', $m->customer_id)->first(['name', 'receivable_gl_id']);
            if (!$c) throw new \Exception('Customer not found: ' . $m->customer_id);
            if (!$c->receivable_gl_id) throw new \Exception('Missing Receivable GL for customer: ' . html_entity_decode((string) $c->name, ENT_QUOTES));
            $creditGl = (int) $c->receivable_gl_id;
        }
        $roundGl = null;
        if ($roundOff != 0) {
            $roundGl = AccountHead::where('store_id', $storeId)->where('is_round_off', 1)->first();
            if (!$roundGl) throw new \Exception('Missing Gl Link: Round Off (no account head with is_round_off = 1 for store ' . $storeId . ').');
        }

        $save = function ($accountId, $dr, $cr, $desc) use ($m, $groupNo, $storeId, $userId, $type, $narration) {
            $t = new AccountTransactions;
            $t->group_no = $groupNo;
            $t->date = $m->in_date;
            $t->in_date = date('Y-m-d', strtotime($m->in_date));
            $t->account_id = $accountId;
            $t->dr = $dr ?? 0;
            $t->cr = $cr ?? 0;
            $t->reference_no = $m->voucher_no;
            $t->transaction_id = $m->id;
            $t->transaction_type = $type;
            $t->description = $desc;
            $t->narration = $narration;
            $t->user_id = $userId;
            $t->store_id = $storeId;
            $t->save();
        };

        // ---- post
        $dr = 0.0;
        $cr = 0.0;
        if ($roundOff > 0) {
            $save($roundGl->id, 0, $roundOff, null);
            $cr += $roundOff;
        } elseif ($roundOff < 0) {
            $save($roundGl->id, abs($roundOff), 0, null);
            $dr += abs($roundOff);
        }
        $save($debitGl, $total, 0, null);
        $dr += $total;
        $credit = round($total - $roundOff, $dec);
        $save($creditGl, 0, $credit, null);
        $cr += $credit;

        if (round($dr - $cr, 6) != 0) {
            \Log::error('Receipt GL posting is unbalanced (dr != cr)', ['voucher_no' => $m->voucher_no, 'store_id' => $storeId, 'dr' => $dr, 'cr' => $cr]);
            throw new \Exception('Accounting validation failed for ' . $m->voucher_no . ': debits (' . $dr . ') do not equal credits (' . $cr . ').');
        }
    }

    /** The account the money goes into, by collection type. Throws with what to set up when it is missing. */
    public static function debitAccount($m, string $kind, int $storeId): int
    {
        if ($kind === 'cash') {
            $gl = (int) DB::table('users')->where('id', $m->user_id)->value('gl_id');
            if (!$gl) throw new \Exception('Missing cash GL for the salesman (user ' . $m->user_id . '): set the GL account on the user.');
            return $gl;
        }
        if ($kind === 'cheque') {
            $h = AccountHead::where('store_id', $storeId)->where('is_pdc_receivable', 1)->first();
            if (!$h) throw new \Exception('GL Link Not Found: PDC Receivable (tick "PDC receivable" on the account in the chart of accounts).');
            return (int) $h->id;
        }
        if ($kind === 'card') {
            $h = AccountHead::where('store_id', $storeId)->where('is_card_clearing', 1)->first();
            if (!$h) throw new \Exception('GL Link Not Found: Card clearing (tick "card clearing" on the account in the chart of accounts).');
            return (int) $h->id;
        }
        if ($kind === 'transfer' || $kind === 'bank transfer') {
            $gl = $m->bank_id ? (int) DB::table('bank_master')->where('id', $m->bank_id)->value('gl') : 0;
            if (!$gl) throw new \Exception('Missing bank GL for the transfer: choose the bank, and set its GL account in Bank Master.');
            return $gl;
        }
        throw new \Exception('Receipt ' . $m->voucher_no . ': collection type "' . $m->collection_type . '" has no account to post to (Cash, Cheque, Card or Transfer).');
    }
}
