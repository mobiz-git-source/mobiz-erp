<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class InterBranchStockTransfer extends Model
{
    use SoftDeletes;
    
    protected $table = 'inter_branch_stock_transfer';
    
    protected $fillable = [
        'transfer_date', 'transfer_time', 'invoice_no', 'from_branch_id', 'to_branch_id',
        'from_location_id', 'to_location_id', 'status', 'narration', 'user_id',
        'confirm_user_id', 'confirm_date', 'confirm_time', 'store_id', 'user_branch_id'
    ];
    
    protected $dates = ['transfer_date', 'confirm_date'];
    
    public function detail()
    {
        return $this->hasMany(InterBranchStockTransferDetail::class, 'master_id');
    }
    
    public function fromBranch()
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }
    
    public function toBranch()
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }
    
    public function fromLocation()
    {
        return $this->belongsTo(Warehouse::class, 'from_location_id');
    }
    
    public function toLocation()
    {
        return $this->belongsTo(Warehouse::class, 'to_location_id');
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    public function confirmUser()
    {
        return $this->belongsTo(User::class, 'confirm_user_id');
    }
    
    public function scopeFromBranch($query)
    {
        return $query->where('from_branch_id', Auth::user()->branch_id);
    }
    
    public function scopeToBranch($query, $branchId)
    {
        return $query->where('to_branch_id', $branchId);
    }
    
    public function scopeDraft($query)
    {
        return $query->where('status', 'Draft');
    }
    
    public function scopeApproved($query)
    {
        return $query->where('status', 'Approved');
    }
    
    public function scopeRejected($query)
    {
        return $query->where('status', 'Rejected');
    }
      public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}