<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class PayrollExpense extends Model
{
    use SoftDeletes;
  protected $table = 'payroll_expense';
    protected $fillable = [
        'invoice_no',
        'in_date',
        'customer_id',
        'account_head_id',
        'narration',
        'amount',
        'vat',
        'store_id',
        'user_id',
    ];

    public function customer()
    {
        return $this->belongsTo(Payroll::class,'customer_id');
    }

    public function accountHead()
    {
        return $this->belongsTo(ServiceType::class,'account_head_id');
    }
       public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
public function user()
{
    return $this->belongsTo(User::class, 'user_id');
}
}
