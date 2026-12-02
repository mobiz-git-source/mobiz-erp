<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class DebitNote extends Model
{
    use SoftDeletes;
  protected $table = 'customer_debit_note';
    protected $fillable = [
        'invoice_no',
        'in_date',
        'customer_id',
        'account_head_id',
        'narration',
        'amount',
        'vat',
        // BUG FIX (2026-09-04, confirmed via sibling supplier_credit_note
        // table, SCN0001): total_amount was missing from this list, so any
        // mass-assignment attempt to set it was silently dropped --
        // create_debit_note() reads $request->total_amount directly, and
        // DebitNoteController::confirm() computes it as amount+vat.
        'total_amount',
        'store_id',
        'user_id',
        'status',
        'type',
        'other_reference',
        'vat_type',
        'branch_id'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class,'customer_id');
    }

       public function supplier()
{
    return $this->belongsTo(Supplier::class, 'customer_id');
}
    public function accountHead()
    {
        return $this->belongsTo(AccountHead::class);
    }
       public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
public function user()
{
    return $this->belongsTo(User::class, 'user_id', 'id');
}
}
