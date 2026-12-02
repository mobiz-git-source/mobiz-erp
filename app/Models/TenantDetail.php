<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantDetail extends Model
{
    use SoftDeletes;

    protected $table = 'tenant_detail';
    protected $fillable = ['id', 'tenant_id','document','doc_type','doc_number','doc_issue_date','doc_expiry_date','store_id','user_id'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class,'tenant_id');
    }
}