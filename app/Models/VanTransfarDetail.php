<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class VanTransfarDetail extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'van_transfar_detail';
    public function product()
{
    return $this->belongsTo(Product::class, 'item_id', 'id');
}


}
