<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobActivity extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'job_activities';

    protected $fillable = [
        'store_id',
        'user_id',
        'job_id',
        'quotation_activity_id',
        'activity_id',
        'name',
        'description',
        'department_id',
        'assigned_to',
        'status',
        'expected_time',
        'actual_time',
        'cost',
        'actual_cost',
        'invoice_amount',
        'start_date',
        'end_date',
        'requires_approval',
        'approved_by',
        'approved_at',
        'remarks',
        'invoice_id ',
        'purchase_id',
        'currency_id',
        'job_detail_id',
        'quotation_detail_id',
        'paid_amount',
        'tax',
        'total_amount',
        'vat_type'
       

    ];
    protected $casts = [
    'invoice_id' => 'array',
];

    /* ================= RELATIONSHIPS ================= */
    public function job()
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function documents()
    {
        return $this->hasMany(JobActivityDocument::class, 'job_activity_id');
    }

    public function logs()
    {
        return $this->hasMany(JobActivityLog::class, 'job_activity_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /* ================= SCOPES ================= */
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
     public function product()
    {
        return $this->belongsTo(Product::class, 'name');
    }

    public function activity()
{
    return $this->belongsTo(QuotationActivity::class, 'activity_id');
}


  public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }
    
    public function invoice()
    {
        return $this->belongsTo(GoodsOut::class, 'invoice_id');
    }


    /* ================= ACCESSORS ================= */
    public function getIsEditableAttribute()
    {
        return is_null($this->purchase_id) && is_null($this->invoice_id);
    }
 
 public function tasks()
    {
        return $this->hasMany(JobActivityTask::class, 'job_activity_id');
    }

public function master()
{
    return $this->belongsTo(JobActivityMaster::class, 'activity_id');
}
 public function jobDetail() // ✅ Add this relationship
    {
        return $this->belongsTo(JobDetail::class, 'job_detail_id');
    }


    // In your JobActivity model, ensure you have these relationships
public function quotationActivity()
{
    return $this->belongsTo(QuotationActivity::class, 'quotation_activity_id');
}

public function currency()
{
    return $this->belongsTo(Currancy::class, 'currency_id');
}

public function getTaxPercentageAttribute()
{
    // First try to get tax from quotation activity
    if ($this->quotationActivity && $this->quotationActivity->tax) {
        return (float)$this->quotationActivity->tax;
    }
    
    // Fallback to product tax
    if ($this->product && $this->product->tax_percentage) {
        return (float)$this->product->tax_percentage;
    }
    
    return 0;
}
/**
 * Get invoice numbers as comma-separated string
 */
public function getInvoiceNumbersAttribute()
{
    $invoiceIds = [];
    
    if (is_array($this->invoice_id)) {
        $invoiceIds = $this->invoice_id;
    } elseif (is_string($this->invoice_id)) {
        $invoiceIds = json_decode($this->invoice_id, true) ?: [];
    } elseif (is_numeric($this->invoice_id)) {
        $invoiceIds = [$this->invoice_id];
    }
    
    if (empty($invoiceIds)) {
        return 'No Invoice';
    }
    
    // Get invoice numbers
    $invoices = GoodsOut::whereIn('id', $invoiceIds)->get();
    $invoiceNumbers = $invoices->pluck('invoice_no')->toArray();
    
    return implode(', ', $invoiceNumbers);
}
public function getFinalTaxAttribute()
{
    // If tax exists in job_activities, use it
    if (!is_null($this->tax)) {
        return $this->tax;
    }

    // Otherwise fallback to quotation activity tax
    return $this->quotationActivity->tax ?? 0;
}


    /** (2026-12-05) the activity's name: "name" holds the service product's id, so show the product's name */
    public function getTitleAttribute(): string
    {
        $n = (string) $this->name;
        if (ctype_digit($n)) {
            $p = $this->relationLoaded('product') ? $this->getRelation('product') : $this->product()->first();
            if ($p && $p->name) return $p->name;
        }
        return $n;
    }
}
