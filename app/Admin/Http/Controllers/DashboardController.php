<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Admin\Models\Store;
class DashboardController extends Controller
{
    //
    public function dashboard()
    {
        try {
             if(Auth::user()->is_super_admin==1){
            $name= Auth::user()->name;
            $total = Store::count();
            $active = Store::Active()->count();
            $deactive = Store::Deactive()->count();
            $due = Store::Active()->where('suscription_end_date','<',Carbon::now())->count();
            $recent_store=Store::select('id','name','created_at','suscription_end_date','status')->orderBy('id','DESC')->get();
            return view('admin::admin',['now' => Carbon::now()->toDateString(),'name' => $name,'total'=>$total,'active'=>$active,'deactive'=>$deactive,'due'=>$due,'recent_store'=>$recent_store]);
        }
        else{
           Auth::guard()->logout(); 
           return redirect('/');
        }
    } catch (\Exception $e) {
        return $e->getMessage();
    }
    }
}
