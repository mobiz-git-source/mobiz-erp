<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoreAppicon extends Model
{
    
    protected $table = 'store_app_icons';
    use HasFactory, SoftDeletes;
    protected $fillable = ['store_id', 'app_icons_id'];
    public function icon($parameter = null)
    {
        $query = $this->hasMany(AppIcon::class, 'id', 'app_icons_id');
        if ($parameter) {
            $query->where('parameters', $parameter);
        }
        return $query;
    }
     public function scopeStore($query,$store_id)
     {
          return $query->where('store_id',$store_id);
     }
}
