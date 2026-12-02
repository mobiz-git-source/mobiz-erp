<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Warehouse extends Model
{
    protected $table = 'warehouse';
    protected $fillable = ['id', 'name','type','is_default','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_warehouse($request)
    {
        if($request->type=='Normal'){
            $isDefault='Yes';
        }else{$isDefault='No';}
        $create=new self;
        $create->name=$request->name;
        $create->type=$request->type;
        $create->is_default=$isDefault;
        $create->store_id=Auth::user()->store_id;
        $create->save();

    }
    public static function update_warehouse($request,$brand)
    {
        if($request->type=='Normal'){
            $isDefault='Yes';
        }else{$isDefault='No';}
        $brand->name=$request->name;
        $brand->type=$request->type;
        $brand->is_default=$isDefault;
        $brand->save();
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
  
    
}
