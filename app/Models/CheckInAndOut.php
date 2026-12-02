<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class CheckInAndOut extends Model
{
    protected $table = 'check_in_and_out';
    protected $fillable = ['id', 'name','cat_image','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_in($request)
    {
        $in_date=Carbon::now()->toDatestring();
    $check_in=new CheckInAndOut;
    
    $check_in->in_date=$in_date;
    $check_in->store_id=$request->store_id;
    $check_in->van_id=$request->van_id;
    $check_in->user_id=$request->user_id;
    $check_in->last_odometer_in=$request->last_odometer_in;
    $check_in->last_odo_meter_out=$request->last_odo_meter_out;
    $check_in->chek_in_time=$request->chek_in_time;
    $check_in->check_in_odometer=$request->check_in_odometer;
    $check_in->check_in=1;
    $check_in->save();
    return $check_in;
    }
    
     public static function create_out($request)
    {
    $check_out=CheckInAndOut::find($request->id);
    $check_out->sheduled=$request->sheduled;
    $check_out->visited=$request->visited;
    $check_out->not_visied=$request->not_visied;
    $check_out->visit_pending=$request->visit_pending;
    $check_out->check_out_time=$request->check_out_time;
    $check_out->check_out_odo_meter=$request->check_out_odo_meter;
    $check_out->check_out=1;
    $check_out->save();
    return $check_out;
    }
    public static function update_category($request,$category)
    {
        $request['store_id']=Auth::user()->store_id;
        $category->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function user(){
        
        return $this->hasMany(User::class,'id','user_id');
     }
}
