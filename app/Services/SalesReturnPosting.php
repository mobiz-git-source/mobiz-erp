<?php

namespace App\Services;

use App\Models\AccountHead;
use App\Models\AccountTransactions;
use App\Models\Customer;
use App\Models\GoodsOutReturnDetail;
use App\Models\Product;
use App\Models\Tax;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-11-18) Van sales return (goods_out_return) GL posting, shared by the mobile app (return created,
 * App\Mobile\Models\GoodsOutReturnApi) and the ERP (return approved on Pending Returns, sales_salesReturnUpdate).
 *
 * Money legs, as the app has always posted them (transaction type 'Invoice', so reports read them as before):
 *   Cr customer receivable  grand_total
 *   Dr product Return GL     line taxable, per GL (the legs add up to the return total exactly)
 *   Dr VAT payable           total_tax
 *   Dr/Cr round off          round_off (positive = Dr)
 *   Cr sales discount        discount_amount
 * Cost legs, only once the goods are back in stock (approved, status 2), as the ERP SO return posts them:
 *   Dr Inventory GL / Cr COGS GL (Product Setup), qty x unit cost as of the return date, for lines whose
 *   return type adds to stock (damaged goods stay a cost) and whose product type has inventory and COGS on.
 * DR must equal CR exactly.
 */
class SalesReturnPosting
{
    public const MONEY_TYPE = 'Invoice';

    /** Posts the return under $groupNo. $withCost null = only when approved (status 2). */
    public static function post($ret, $groupNo, $userId = null, ?bool $withCost = null): void
    {
        $storeId = $ret->store_id;
        $dec = SalesInvoicePosting::storeDecimals($storeId);
        $withCost ??= ((int) $ret->status === 2);
        $userId ??= optional(Auth::user())->id ?? $ret->user_id;
        $narration = 'Sales Return ' . $ret->invoice_no;
        $desc = $ret->remarks ?? 'Sales Return';

        $save = function ($accountId, $description, $type, $dr, $cr) use ($ret, $groupNo, $storeId, $userId, $narration) {
            $t = new AccountTransactions;
            $t->group_no = $groupNo;
            $t->date = $ret->in_date;
            $t->in_date = date('Y-m-d', strtotime($ret->in_date));
            $t->account_id = $accountId;
            $t->dr = $dr ?? 0;
            $t->cr = $cr ?? 0;
            $t->reference_no = $ret->invoice_no;
            $t->transaction_id = $ret->id;
            $t->transaction_type = $type;
            $t->description = $description;
            $t->narration = $narration;
            $t->user_id = $userId;
            $t->store_id = $storeId;
            $t->save();
        };

        $lines = GoodsOutReturnDetail::where('goods_out_id', $ret->id)->get();
        $dr = 0.0;
        $cr = 0.0;

        // ---- checks first, nothing written until every account is known
        $customer = Customer::find($ret->customer_id);
        if (!$customer) throw new \Exception('Customer not found: ' . $ret->customer_id);
        if (!$customer->receivable_gl_id) throw new \Exception('Missing Receivable GL for customer: ' . $customer->name);

        $total = round((float) $ret->total, $dec);
        $legs = self::returnLegs($lines, $total, $dec);

        $taxAmt = round((float) $ret->total_tax, $dec);
        $tax = null;
        if ($taxAmt > 0) {
            $tax = Tax::where('store_id', $storeId)->first();
            if (!$tax || !$tax->payable_gl) throw new \Exception('Missing Tax Payable GL for store: ' . $storeId);
        }
        $roundOff = round((float) $ret->round_off, $dec);
        $roundGL = null;
        if ($roundOff != 0) {
            $roundGL = AccountHead::where('store_id', $storeId)->where('is_round_off', 1)->first();
            if (!$roundGL) throw new \Exception('Round Off GL account not configured for store: ' . $storeId);
        }
        $discount = round((float) ($ret->discount_amount ?? 0), $dec);
        $discountGL = null;
        if ($discount > 0) {
            $discountGL = AccountHead::where('store_id', $storeId)->where('is_sales_discount', 1)->first();
            if (!$discountGL) throw new \Exception('Sales Discount GL account not configured for store: ' . $storeId);
        }
        $costLegs = $withCost ? self::costLegs($ret, $lines, $dec) : [];

        // ---- post
        $grand = round((float) $ret->grand_total, $dec);
        $save($customer->receivable_gl_id, $desc, self::MONEY_TYPE, 0, $grand);
        $cr += $grand;
        foreach ($legs as $gl => $amt) {
            $save($gl, $desc, self::MONEY_TYPE, $amt, 0);
            $dr += $amt;
        }
        if ($taxAmt > 0) {
            $save($tax->payable_gl, $desc, self::MONEY_TYPE, $taxAmt, 0);
            $dr += $taxAmt;
        }
        if ($roundOff > 0) {
            $save($roundGL->id, null, self::MONEY_TYPE, $roundOff, 0);
            $dr += $roundOff;
        } elseif ($roundOff < 0) {
            $save($roundGL->id, null, self::MONEY_TYPE, 0, abs($roundOff));
            $cr += abs($roundOff);
        }
        if ($discount > 0) {
            $save($discountGL->id, $desc, self::MONEY_TYPE, 0, $discount);
            $cr += $discount;
        }
        foreach ($costLegs as $c) {
            $save($c['inventory_gl'], 'Inventory restored - ' . $c['name'], 'Inventory', $c['amount'], 0);
            $save($c['cogs_gl'], 'COGS reversal - ' . $c['name'], 'COGS', 0, $c['amount']);
            $dr += $c['amount'];
            $cr += $c['amount'];
        }

        $diff = round($dr - $cr, 6);
        if ($diff != 0) {
            \Log::error('Sales return GL posting is unbalanced (dr != cr)', [
                'invoice_no' => $ret->invoice_no, 'store_id' => $storeId, 'dr' => $dr, 'cr' => $cr, 'difference' => $diff,
                'total' => $ret->total, 'total_tax' => $ret->total_tax, 'discount_amount' => $ret->discount_amount,
                'round_off' => $ret->round_off, 'grand_total' => $ret->grand_total,
            ]);
            throw new \Exception('Accounting validation failed for ' . $ret->invoice_no . ': debits (' . round($dr, $dec)
                . ') do not equal credits (' . round($cr, $dec) . '). Total - discount + VAT + round off must equal the grand total.');
        }
    }

    /** Removes the return's ledger rows and posts it again (e.g. after it was changed and approved). */
    public static function repost($ret, $userId = null, ?bool $withCost = null): int
    {
        self::reverse($ret);
        $group = \App\Models\SystemCounter::next('account_transactions_group');
        self::post($ret, $group, $userId, $withCost);
        return $group;
    }

    public static function reverse($ret): void
    {
        // reference_no too: transaction_id alone is shared by every document type
        AccountTransactions::where('store_id', $ret->store_id)
            ->where('transaction_id', $ret->id)
            ->where('reference_no', $ret->invoice_no)
            ->delete();
    }

    /** [return GL => amount] from line taxable; the legs add up to the return total exactly. */
    private static function returnLegs($lines, float $total, int $dec): array
    {
        $legs = [];
        $missing = [];
        foreach ($lines as $l) {
            $amt = (float) $l->taxable;
            if (abs($amt) < 0.5 / (10 ** $dec)) continue;
            $p = Product::find($l->item_id);
            if (!$p || !(int) $p->return_gl_id) {
                $missing[] = $p->name ?? ('product ' . $l->item_id);
                continue;
            }
            $legs[(int) $p->return_gl_id] = ($legs[(int) $p->return_gl_id] ?? 0) + $amt;
        }
        if ($missing) {
            throw new \Exception('Missing Return GL for product: ' . implode(', ', array_unique($missing)) . '. Set it in the product setup.');
        }
        foreach ($legs as $k => $v) $legs[$k] = round($v, $dec);
        if (!$legs) {
            if (abs($total) >= 0.5 / (10 ** $dec)) throw new \Exception('Missing Return GL: the return has a total but no line with an amount.');
            return [];
        }
        $diff = round($total - array_sum($legs), $dec);
        if ($diff != 0) {
            arsort($legs);
            $k = array_key_first($legs);
            $legs[$k] = round($legs[$k] + $diff, $dec);
        }
        return $legs;
    }

    /** Cost legs for the lines that go back into stock. Throws when a cost or GL is missing. */
    public static function costLegs($ret, $lines, int $dec): array
    {
        $out = [];
        $addsToStock = DB::table('return_type')->pluck('add_to_stock', 'id');
        foreach ($lines as $l) {
            if ((float) $l->quantity <= 0) continue;
            if (strtoupper((string) ($addsToStock[$l->product_type] ?? '')) !== 'YES') continue;   // damaged: stays a cost
            $p = Product::find($l->item_id);
            if (!$p) throw new \Exception('Product not found for ID: ' . $l->item_id);
            $setup = SalesInvoicePosting::productSetup($p, $ret->store_id);
            if (!$setup || (int) $setup->inventory_required !== 1 || (int) $setup->cogs_required !== 1) continue;

            $source = null;
            $unitCost = SalesInvoicePosting::unitCost($l->item_id, $l->unit, $ret->store_id, $ret->in_date, $source);
            if ($unitCost <= 0) {
                throw new \Exception('Cost not found for product: ' . $p->name . ($source ? " ({$source})" : ''));
            }
            $inv = SalesInvoicePosting::inventoryGL($p, $ret->store_id);
            if (!$inv) throw new \Exception("Inventory GL not found for product: {$p->name} (type: {$p->product_type}). Set it in Product Setup.");
            $cogs = SalesInvoicePosting::cogsGL($p, $ret->store_id);
            if (!$cogs) throw new \Exception("COGS GL not found for product: {$p->name} (type: {$p->product_type}). Set it in Product Setup.");
            $out[] = ['name' => $p->name, 'amount' => round($l->quantity * $unitCost, $dec), 'inventory_gl' => $inv->id, 'cogs_gl' => $cogs->id];
        }
        return array_values(array_filter($out, fn ($c) => $c['amount'] > 0));
    }
}
