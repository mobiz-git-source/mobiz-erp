<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExternalCustomer extends Model
{
    protected $table = 'externalcustomer';
    protected $fillable = ['id','store_code','code','erp_code','name','address','emirates','country','contact','email','trn','bill_type','credit_limit','credit_days','status'];
    use HasFactory,SoftDeletes;
    public static function create_customer($request)
    {
   
       return self::create($request->all());
    }
    public static function update_customer($request,$customer)
    {
        $customer->update($request->all());
    }
}
