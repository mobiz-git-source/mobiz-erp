<?php
// app/Models/BankInvoice.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BankInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'bank_id',
        'invoice_no',
        'invoice_date',
        'ref_no',
        'ref_date',
        'supplier_id',
        'total',
        'discount',
        'discount_type',
        'sub_total',
        'total_tax',
        'round_off',
        'grand_total',
        'narration',
        'status',
        'user_id',
    ];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function details()
    {
        return $this->hasMany(BankInvoiceDetail::class, 'bank_invoice_id');
    }

    public function bank()
    {
        return $this->belongsTo(BankMaster::class, 'bank_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Customer::class, 'supplier_id');
    }

    public function store()
    {
        return $this->belongsTo(StoreSettings::class, 'store_id');
    }


}