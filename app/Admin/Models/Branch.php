<?php

namespace App\Admin\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Branch extends Model
{
     use HasFactory,SoftDeletes;
      protected $table = 'branches';
    protected $fillable = [
        'branch_id',
        'branch_name',
        'address',
        'phone',
        'email',
        'store_id',
        'is_default',
        'prefix'
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}