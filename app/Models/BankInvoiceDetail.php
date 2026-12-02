<?php
// app/Models/BankInvoiceDetail.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BankInvoiceDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'bank_invoice_id',
        'product_id',
        'unit_id',
        'quantity',
        'rate',
        'taxable',
        'tax',
        'total',
        'description',
        'user_id',
        'store_id',
        'supply_date'
    ];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function bankInvoice()
    {
        return $this->belongsTo(BankInvoice::class, 'bank_invoice_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function jobActivity()
    {
        return $this->belongsTo(JobActivity::class, 'job_activity_id');
    }
}