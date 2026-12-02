<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\StoreSettings;
class Warehouse extends Model
{
    protected $table = 'warehouse';
    protected $fillable = ['id', 'name','type','is_default','store_id','status','location','parent_id','storage_type','sale_allowed','branch_id','location_code','printer_ip'];
    use HasFactory,SoftDeletes; 


public static function create_warehouse($request)
{
    if ($request->type == 'Normal') {
        $isDefault = 'Yes';
    } else {
        $isDefault = 'No';
    }

    $storeSetting = StoreSettings::where(
        'store_id',
        Auth::user()->store_id
    )->first();

    $create = new self;
    $create->name = $request->name;
    $create->type = $request->type;
    $create->storage_type = $request->storage_type;
    $create->location = $request->location;
    $create->is_default = $isDefault;
    $create->store_id = Auth::user()->store_id;
    $create->status = $request->status;

    // Insert branch only if multi-branch enabled
    if ($storeSetting && strtolower($storeSetting->multibranch) == 'yes') {
        $create->branch_id = $request->branch_id;
    }

    $create->save();
}
    public static function update_warehouse($request,$brand)
    {
        if($request->type=='Normal'){
            $isDefault='Yes';
        }else{$isDefault='No';}
        $brand->name=$request->name;
        $brand->type=$request->type;
        $brand->storage_type=$request->storage_type;
        $brand->location=$request->location;
        $brand->is_default=$isDefault;
        $brand->branch_id=$request->branch_id;
         $brand->location_code=$request->location_code;
          $brand->printer_ip=$request->printer_ip;

        $brand->save();
    }
    public function parent()
{
    return $this->belongsTo(Warehouse::class, 'parent_id');
}
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
  
    public function children()
    {
        return $this->hasMany(Warehouse::class, 'parent_id');
    }  

    public function branch()
{
    return $this->belongsTo(Branch::class, 'branch_id');
}
}
