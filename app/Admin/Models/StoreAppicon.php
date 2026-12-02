<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreAppicon extends Model
{
    
    protected $table = 'store_app_icons';
    use HasFactory, SoftDeletes;
    protected $fillable = ['store_id', 'app_icons_id'];
    public function icon(){
        
        return $this->hasMany(AppIcon::class,'id','app_icons_id');
     }
}
