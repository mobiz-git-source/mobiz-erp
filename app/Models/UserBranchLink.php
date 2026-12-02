<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBranchLink extends Model
{
    protected $table = 'user_branch_links';

    protected $fillable = [
        'user_id',
        'branch_id',
        'store_id',
        'is_default'
    ];


    public function branch()
{
    return $this->belongsTo(Branch::class, 'branch_id');
}
}