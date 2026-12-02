<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class CreditNote extends Model
{
    use SoftDeletes;
  protected $table = 'customer_credit_note';
    protected $fillable = [
        'invoice_no',
        'in_date',
        'customer_id',
        'account_head_id',
        'narration',
        'amount',
        'vat',
        // BUG FIX (2026-09-04, confirmed SCN0001/customer_credit_note id=33
        // via the sibling table): total_amount was missing from this list,
        // so any mass-assignment attempt to set it (e.g.
        // ->update(['total_amount' => ...])) was silently dropped.
        // create_credit_note() reads $request->total_amount directly, and
        // CreditNoteController::update() computes it as amount+vat -- both
        // now work correctly now that it's actually assignable.
        'total_amount',
        'store_id',
        'user_id',
        'confirm_status',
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
