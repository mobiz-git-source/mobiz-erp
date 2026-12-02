<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class VisitCustomer extends Model
{
    protected $table = 'visits_customer';
    protected $fillable = ['id','in_date','in_time', 'vistit_type','reason_id','description','store_id','van_id','user_id','customer_id'];
    use HasFactory,SoftDeletes;
    public static function create_visit($request)
    {
         $request['in_date']=Carbon::now()->toDatestring();
        $request['in_time']=date('H:i:s');
       return self::create($request->all());
    }
    public static function update_category($request)
    {
        $category->update($request->all());
    }
    public function scopeVisit($query)
    {
         return $query->where('vistit_type','visit')->orderBy('id', 'asc');
    }
     public function scopeNonVisit($query)
    {
         return $query->where('vistit_type','non-visit')->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
     public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
     public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
    }
    public function scopeIndate($query,$date)
    {
         return $query->where('in_date',$date);
    }
      public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
      public function customer(){
       
       return $this->hasMany('App\Mobile\Models\Customer','id','customer_id');
    }
     public function reason(){
       
       return $this->hasMany('App\Mobile\Models\VisitReason','id','reason_id');
    }

    
}
