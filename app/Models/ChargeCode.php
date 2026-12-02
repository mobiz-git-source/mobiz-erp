<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class ChargeCode extends Model
{
    use HasFactory;
    protected $table = 'charge_code';
    protected $fillable = ['id','charge_code_type', 'name','if_vat','vat_percentage','deescription','store_id','status','refundable'];
    use HasFactory,SoftDeletes;
    
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function country(){
        
        return $this->hasMany(Country::class,'id','country_id');
     }
      public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id);
    }
      public static function create_data($request)
    {
   
      return  self::create($request->all());
    }
    public static function update_data($request,$updatedata)
    {
       return $updatedata->update($request->all());
    }
}
