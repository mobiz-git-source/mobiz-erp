<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class CheckInAndOut extends Model
{
    protected $table = 'check_in_and_out';
    protected $fillable = ['id', 'in_date','van_id','user_id','store_id','last_odometer_in','last_odo_meter_out','chek_in_time','check_in_odometer','sheduled','check_out_time','check_out_odo_meter','reference'];
    use HasFactory,SoftDeletes;
    public static function create_in($request)
    {
        
        $in_date=Carbon::now()->toDatestring();
           
    
        $check_in = CheckInAndOut::where('in_date', $in_date)
        ->where('store_id', $request->store_id)
        ->where('user_id', $request->user_id)
        ->orderBy('id', 'DESC')
        ->first();

    if ($check_in) {
    // If a record exists, update the check-out status
    if ($check_in && $check_in->reset == 'Yes') {
        // Temporarily change the value without saving to the database
        $check_in->check_in_odometer = 0;
    }
    $check_in->check_out = 0;
    $check_in->check_out_odo_meter = null;
    $check_in->check_out_time =null;
    $check_in->save();
    } else {
    $check_in=new CheckInAndOut;
    
    $check_in->in_date=$in_date;
    $check_in->store_id=$request->store_id;
    $check_in->van_id=$request->van_id;
    $check_in->user_id=$request->user_id;
    $check_in->last_odometer_in=$request->last_odometer_in;
    $check_in->last_odo_meter_out=$request->last_odo_meter_out;
    $check_in->chek_in_time=$request->chek_in_time;
    $check_in->check_in_odometer=$request->check_in_odometer;
    $check_in->reference=$request->remarks;
    $check_in->check_in=1;
    $check_in->save();
    }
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
    $check_out->reference=$request->remarks;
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
}
