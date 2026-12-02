<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\StoreSettings;
use Illuminate\Support\Facades\DB;


class InvoiceNumber extends Model
{
    protected $table = 'invoice_numbers';
    protected $fillable = ['id', 'bill_type','bill_mode','bill_no','bill_prefix','store_id','financial_year'];
    use HasFactory;

    /**
     * Atomically reserve and return the next invoice number for a given
     * bill_mode/store, formatted exactly like ReturnInvoice(). This replaces
     * the old two-step pattern of calling ReturnInvoice() (unlocked preview)
     * followed later by updateinvoiceNumber() (unlocked read-modify-write) —
     * that pattern allowed two concurrent requests to read the same bill_no,
     * both compute the same "next" number, and both save the same increment,
     * producing duplicate invoice numbers AND silently skipping a number.
     *
     * MUST be called from within a DB transaction (the row lock is only held
     * for the life of the surrounding transaction). The caller's own
     * DB::beginTransaction()/commit() around the record creation is what
     * makes this safe — do not call this outside a transaction.
     */
    public static function nextInvoiceNumber($bill_mode, $store_id)
    {
        // (2026-11-18) one numbering for the ERP and the mobile app (ApiInvoiceNumber::ReturnInvoice calls this).
        // Wrapped in its own transaction so the lock + increment is atomic even when a caller has no transaction
        // open; inside a caller's transaction this is a savepoint and the lock is held until that commit, so a
        // rolled-back save gives its number back.
        return \Illuminate\Support\Facades\DB::transaction(function () use ($bill_mode, $store_id) {
            $waited = microtime(true);
            // Row-level lock: any other concurrent transaction calling this for
            // the same bill_mode/store_id will block here until this transaction
            // commits or rolls back, instead of racing on the same bill_no.
            $invoice_no = self::where('bill_mode', $bill_mode)
                ->where('store_id', $store_id)
                ->lockForUpdate()
                ->first();
            if (($w = microtime(true) - $waited) > 0.5) {
                \Log::warning('InvoiceNumber lock wait exceeded 500ms', ['bill_mode' => $bill_mode, 'store_id' => $store_id, 'waited_seconds' => round($w, 3)]);
            }

            if (!$invoice_no) {
                throw new \Exception("No invoice_numbers row configured for bill_mode '{$bill_mode}' / store_id {$store_id}.");
            }

            $invoice_no->bill_no = $invoice_no->bill_no + 1;
            $invoice_no->save();

            return self::formatInvoiceNumber($invoice_no->bill_no, $invoice_no->bill_prefix, $store_id);
        });
    }

    private static function formatInvoiceNumber($bill_no, $bill_prefix, $store_id)
    {
        if ($bill_no < 10)      $code = '000';
        elseif ($bill_no < 100) $code = '00';
        elseif ($bill_no < 1000) $code = '0';
        else $code = '';

        $number = $bill_prefix . $code . $bill_no;

        $setting = StoreSettings::where('store_id', $store_id)->first();

        if ($setting && $setting->invoice_no_format === 'with year') {
            $number .= now()->format('Y');
        }

        return $number;
    }

    /**
     * @deprecated for actually consuming a number — only safe for read-only
     * PREVIEW display (e.g. showing "next invoice will be LN0006" on a create
     * form before the user submits). Does NOT lock or increment. Two
     * concurrent previews can legitimately show the same number; that's fine
     * as long as the actual create/store flow uses nextInvoiceNumber()
     * instead of trusting this preview value.
     */
    public static function updateinvoiceNumber($bill_mode,$store_id)
    {
        $invoice_no =  self::where('bill_mode',$bill_mode)->where('store_id',$store_id)->first();
        $invoice_no->bill_no = $invoice_no->bill_no+1;
        $invoice_no->save();
     
    }
    

public static function ReturnInvoice($bill_mode, $store_id)
{
    $invoice_no = self::where('bill_mode', $bill_mode)
        ->where('store_id', $store_id)
        ->first();

    $bill_no = $invoice_no->bill_no + 1;

    return self::formatInvoiceNumber($bill_no, $invoice_no->bill_prefix, $store_id);
}

    // public static function ReturnInvoice($bill_mode,$store_id)
    // {
    // 	$invoice_no =  self::where('bill_mode',$bill_mode)->where('store_id',$store_id)->first();
    //     $bill_no=$invoice_no->bill_no+1;
    //     $code='';
    //     if($bill_no<10)
    //     {$code='000';}
    //     elseif($bill_no<100)
    //     {$code='00';}
    //     elseif($bill_no<1000)
    //     {$code='0';}
    //     else{$code='';}
    // 	return $invoice_no->bill_prefix.$code.$bill_no;
    // }
}
