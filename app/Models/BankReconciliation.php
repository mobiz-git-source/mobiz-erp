<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\CustomerGroup;
use App\Models\GroupChequeCollection;
use App\Models\AccountsPayment;
use App\Models\PaymentCollection;
use App\Models\BankReconciliation;
use App\Models\AccountsBankTransfer;
use App\Models\OpeningPDC;
use App\Models\Supplier;
use DB;
use App\Models\SupplierOpeningPDC;
class BankReconciliation extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'pdc_realisation';
     protected $fillable = [
        'master_id',
        'invoice_no',
        'payment_type',
        'transaction_type',
        'in_date',
        'bank',
        'cheque_date',
        'cheque_no',
        'reference_no',
        'amount',
        'party_id',
        'party_table',
        'from_id',
        'to_id',
        'from_type',
        'to_type',
        'mode_of_payment',
        'store_id',
        'user_id',
        'cleared_on',
         'status',
         'reversal_invoice_no',
         'reversal_date',
         'reversal_reason',
         'reversed_by',
         'reversed_at'

    ];
   protected $guarded = []; // to allow all
  
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function accountsPayment()
    {
        
        return $this->belongsTo(BankMaster::class, 'party_id');
    }
    public function customer()
    {
        
        return $this->belongsTo(Customer::class, 'party_id');
    }
    public function group(){
     
        return $this->belongsTo(CustomerGroup::class, 'party_id');
     }
    public function from()
{
    return $this->morphTo(__FUNCTION__, 'from_type', 'from_id');
}

public function to()
{
    return $this->morphTo(__FUNCTION__, 'to_type', 'to_id');
}


public function getFromDisplayAttribute()
{
    // Cash/Card/manual entry
    if (!$this->from_id && $this->from_type) {
        return $this->from_type;
    }

    // Supplier
    if (strtolower($this->from_type) == 'supplier') {

        $supplier = Supplier::find($this->from_id);

        return $supplier->name ?? 'N/A';
    }

    // Customer
    if (strtolower($this->from_type) == 'customer') {

        $customer = Customer::find($this->from_id);

        return $customer->name ?? 'N/A';
    }

    // Bank
    if (strtolower($this->from_type) == 'bankmaster') {

        $bank = BankMaster::find($this->from_id);

        return $bank->bank_name ?? 'N/A';
    }

    // Morph relation fallback
    try {

        if ($this->from) {
            return $this->from->bank_name
                ?? $this->from->name
                ?? 'N/A';
        }

    } catch (\Exception $e) {

    }

    return 'N/A';
}

public function getToDisplayAttribute()
{
    // Cash/Card/manual entry
    if (!$this->to_id && $this->to_type) {
        return $this->to_type;
    }

    // Supplier
    if (strtolower($this->to_type) == 'supplier') {

        $supplier = Supplier::find($this->to_id);

        return $supplier->name ?? 'N/A';
    }

    // Customer
    if (strtolower($this->to_type) == 'customer') {

        $customer = Customer::find($this->to_id);

        return $customer->name ?? 'N/A';
    }

    // Bank
    if (strtolower($this->to_type) == 'bankmaster') {

        $bank = BankMaster::find($this->to_id);

        return $bank->bank_name ?? 'N/A';
    }

    // Morph relation fallback
    try {

        if ($this->to) {
            return $this->to->bank_name
                ?? $this->to->name
                ?? 'N/A';
        }

    } catch (\Exception $e) {

    }

    return 'N/A';
}
// public function getFromDisplayAttribute()
// {
//     // 1️⃣ Non-model sources (Card / Cash)
//     if (!$this->from_id && $this->from_type) {
//         return $this->from_type;
//     }

//     // 2️⃣ Morph relation (Bank Transfer etc)
//     if ($this->relationLoaded('from') || method_exists($this, 'from')) {
//         if ($this->from) {
//             return $this->from->bank_name
//                 ?? $this->from->name;
//         }
//     }

//     // 3️⃣ Accounts payment (Bank)
//     if ($this->accountsPayment) {
//         return $this->accountsPayment->bank_name;
//     }

//     // 4️⃣ Customer
//     if ($this->customer) {
//         return $this->customer->name;
//     }

//     // 5️⃣ Group customer
//     if ($this->group) {
//         return $this->group->group_name;
//     }

//     return 'N/A';
// }

// public function getToDisplayAttribute()
// {
//     if (!$this->to_id && $this->to_type) {
//         return $this->to_type;
//     }

//     if ($this->relationLoaded('to') || method_exists($this, 'to')) {
//         if ($this->to) {
//             return $this->to->bank_name
//                 ?? $this->to->name;
//         }
//     }

//     if ($this->accountsPayment) {
//         return $this->accountsPayment->bank_name;
//     }

//     if ($this->customer) {
//         return $this->customer->name;
//     }

//     if ($this->group) {
//         return $this->group->group_name;
//     }

//     return 'N/A';
// }


 public function updateSourceChequeDate($newChequeDate)
    {
        $oldChequeDate = $this->cheque_date;
        
        // Only proceed if the date has actually changed
        if ($oldChequeDate == $newChequeDate) {
            return true;
        }
        
        DB::beginTransaction();
        
        try {
            // Based on transaction_type, update the appropriate source table
            switch ($this->transaction_type) {
                case 'accounts_payment':
                    $this->updateAccountsPaymentChequeDate($newChequeDate);
                    break;
                    
                case 'sales_payment_collection':
                    $this->updateSalesPaymentCollectionChequeDate($newChequeDate);
                    break;
                    
                case 'cheque_collection_group_customer':
                    $this->updateChequeCollectionGroupChequeDate($newChequeDate);
                    break;
                    
                case 'BankTransfer':
                    $this->updateBankTransferChequeDate($newChequeDate);
                    break;
                    
                case 'opening pdc':
                    // Opening PDC entries might not have a source table to update
                    // Or they might be linked to a specific table based on payment_type
                    $this->updateOpeningPdcChequeDate($newChequeDate);
                    break;
                     case 'supplier opening pdc':
                    // Opening PDC entries might not have a source table to update
                    // Or they might be linked to a specific table based on payment_type
                    $this->updateSupplierOpeningPDCChequeDate($newChequeDate);
                    break;
                    
                case 'Card Reconciliation':
                    $this->updateCardReconciliationChequeDate($newChequeDate);
                    break;
                    
                default:
                    // Handle unknown transaction types
                    \Log::warning('Unknown transaction type for cheque date update: ' . $this->transaction_type);
                    break;
            }
            
            DB::commit();
            return true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to update source cheque date: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Update cheque date in accounts_payment table
     */
    private function updateAccountsPaymentChequeDate($newChequeDate)
    {
        // Check if we have a reference_no that matches accounts_payment invoice_no
        if ($this->reference_no) {
            $accountsPayment = AccountsPayment::where('voucher_no', $this->reference_no)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($accountsPayment) {
                $accountsPayment->update(['cheque_date' => $newChequeDate]);
            }
        }
        
        // Also check if there's a direct relationship via from_id/to_id
        if ($this->from_type === 'bank_master' && $this->from_id) {
            // This might be a direct link to accounts_payment
            $accountsPayment = AccountsPayment::where('id', $this->master_id)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($accountsPayment) {
                $accountsPayment->update(['cheque_date' => $newChequeDate]);
            }
        }
    }
    
    /**
     * Update cheque date in sales_payment_collection table
     */
    private function updateSalesPaymentCollectionChequeDate($newChequeDate)
    {
        // Update based on reference_no which should be the invoice_no
        if ($this->reference_no) { 
            $salesPayment = PaymentCollection::where('voucher_no', $this->reference_no)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($salesPayment) {
                $salesPayment->update(['cheque_date' => $newChequeDate]);
            }
        }
        
        // Alternative: update based on master_id if it exists
        if ($this->master_id) {
            $salesPayment = PaymentCollection::where('id', $this->master_id)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($salesPayment) {
                $salesPayment->update(['cheque_date' => $newChequeDate]);
            }
        }
    }
    
    /**
     * Update cheque date in cheque_collection_group_customer table
     */
    private function updateChequeCollectionGroupChequeDate($newChequeDate)
    {
        // First, try to find the collection group entry
        if ($this->reference_no) {
            $collectionGroup = GroupChequeCollection::where('invoice_no', $this->reference_no)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($collectionGroup) {
                $collectionGroup->update(['cheque_date' => $newChequeDate]);
            }
        }
        
        // Also update individual items if this is a group
        if ($this->master_id) {
            // Update the main record
            $collectionGroup = GroupChequeCollection::where('id', $this->master_id)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($collectionGroup) {
                $collectionGroup->update(['cheque_date' => $newChequeDate]);
            }
            
            // Also update all child records (if any)
            $childRecords = BankReconciliation::where('master_id', $this->master_id)
                ->where('transaction_type', 'cheque_collection_group_customer')
                ->where('store_id', $this->store_id)
                ->get();
                
            foreach ($childRecords as $child) {
                if ($child->id != $this->id) {
                    $child->update(['cheque_date' => $newChequeDate]);
                }
            }
        }
    }
    
    /**
     * Update cheque date in bank_transfer table
     */
    private function updateBankTransferChequeDate($newChequeDate)
    {
        if ($this->reference_no) {
            $bankTransfer = AccountsBankTransfer::where('voucher_no', $this->reference_no)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($bankTransfer) {
                $bankTransfer->update(['cheque_date' => $newChequeDate]);
            }
        }
        
        if ($this->master_id) {
            $bankTransfer = AccountsBankTransfer::where('id', $this->master_id)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($bankTransfer) {
                $bankTransfer->update(['cheque_date' => $newChequeDate]);
            }
        }
    }
    
 
 /**
 * Update cheque date for opening PDC entries
 */
private function updateOpeningPdcChequeDate($newChequeDate)
{
    // Opening PDC entries are stored in the opening_pdc table
    // The master_id in pdc_realisation points to the opening_pdc record
    
    if ($this->master_id) {
        // Find the opening PDC record
        $openingPDC = OpeningPDC::where('id', $this->master_id)
            ->where('store_id', $this->store_id)
            ->first();
            
        if ($openingPDC) {
            // Update the cheque date in opening_pdc table
            $openingPDC->update(['cheque_date' => $newChequeDate]);
            
            // Log the update for debugging
            \Log::info('Updated opening PDC cheque date', [
                'pdc_id' => $this->id,
                'opening_pdc_id' => $openingPDC->id,
                'old_date' => $this->cheque_date,
                'new_date' => $newChequeDate
            ]);
        } else {
            \Log::warning('Opening PDC record not found', [
                'master_id' => $this->master_id,
                'store_id' => $this->store_id,
                'pdc_id' => $this->id
            ]);
        }
    } else {
        // If master_id is null, try by reference_no
        if ($this->reference_no) {
            $openingPDC = OpeningPDC::where('reference_no', $this->reference_no)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($openingPDC) {
                $openingPDC->update(['cheque_date' => $newChequeDate]);
                
                \Log::info('Updated opening PDC cheque date by reference_no', [
                    'pdc_id' => $this->id,
                    'reference_no' => $this->reference_no,
                    'new_date' => $newChequeDate
                ]);
            }
        }
    }
}

private function updateSupplierOpeningPdcChequeDate($newChequeDate)
{
    // Opening PDC entries are stored in the opening_pdc table
    // The master_id in pdc_realisation points to the opening_pdc record
    
    if ($this->master_id) {
        // Find the opening PDC record
        $openingPDC = SupplierOpeningPdc::where('id', $this->master_id)
            ->where('store_id', $this->store_id)
            ->first();
            
        if ($openingPDC) {
            // Update the cheque date in opening_pdc table
            $openingPDC->update(['cheque_date' => $newChequeDate]);
            
            // Log the update for debugging
            \Log::info('Updated opening PDC cheque date', [
                'pdc_id' => $this->id,
                'opening_pdc_id' => $openingPDC->id,
                'old_date' => $this->cheque_date,
                'new_date' => $newChequeDate
            ]);
        } else {
            \Log::warning('Opening PDC record not found', [
                'master_id' => $this->master_id,
                'store_id' => $this->store_id,
                'pdc_id' => $this->id
            ]);
        }
    } else {
        // If master_id is null, try by reference_no
        if ($this->reference_no) {
            $openingPDC = SupplierOpeningPdc::where('reference_no', $this->reference_no)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($openingPDC) {
                $openingPDC->update(['cheque_date' => $newChequeDate]);
                
                \Log::info('Updated opening PDC cheque date by reference_no', [
                    'pdc_id' => $this->id,
                    'reference_no' => $this->reference_no,
                    'new_date' => $newChequeDate
                ]);
            }
        }
    }
}

    private function updateCardReconciliationChequeDate($newChequeDate)
    {
        if ($this->reference_no) {
            $cardReconciliation = CardReconciliation::where('invoice_no', $this->reference_no)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($cardReconciliation) {
                $cardReconciliation->update(['cheque_date' => $newChequeDate]);
            }
        }
        
        if ($this->master_id) {
            $cardReconciliation = CardReconciliation::where('id', $this->master_id)
                ->where('store_id', $this->store_id)
                ->first();
                
            if ($cardReconciliation) {
                $cardReconciliation->update(['cheque_date' => $newChequeDate]);
            }
        }
    }
// public function supplier()
// {
//     return $this->belongsTo(Supplier::class, 'party_id');
// }
public function supplier()
{
    return $this->belongsTo(Supplier::class, 'party_id');
}

public function supplierFrom()
{
    return $this->belongsTo(Supplier::class, 'from_id');
}

public function supplierTo()
{
    return $this->belongsTo(Supplier::class, 'to_id');
}
}
