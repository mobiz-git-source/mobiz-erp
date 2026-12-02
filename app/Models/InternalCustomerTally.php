<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class InternalCustomerTally extends Model
{
    protected $table = 'internalcustomer_tally';
    protected $fillable = ['id','store_code','code','erp_code','name','address','emirates','country','contact','email','trn','bill_type','credit_limit','credit_days','status'];
    use HasFactory,SoftDeletes;
    public static function createData($request,$flag,$oldCustomer)
    {
   
         $store = Store::find($request->store_id);
        $province = Province::find($request->province_id);

        // If store or province doesn't exist, throw an exception
        if (!$store) {
            return response()->json(['error' => 'Store not found'], 404);
        }
        if (!$province) {
            $province_name='';
        }
        else{
            $province_name=$province->name;
        }

        // Create a new InternalCustomerTally instance
        $new = new InternalCustomerTally;
        $new->store_code = $store->code;
        $new->code = $request->code;
        $new->erp_code = $request->erp_customer_code;
        $new->name = $request->name;
        $new->address = $request->address;
        $new->emirates = $province_name;
        $new->country = 'UAE';
        $new->contact = $request->contact_number;
        $new->email = $request->email;
        $new->trn = $request->trn;
        $new->bill_type = $request->payment_terms;
        $new->credit_limit = $request->credit_limit;
        $new->credit_days = $request->credit_days;
        $new->flag = $flag;
        $new->oldCustomerName = $oldCustomer;
        $new->status = 1; // Assuming status is always set to 1 when creating

        // Save the record
        $new->save();
    }
    public function scopeSynchData($query)
    {
         return $query->where('sync_data',1);
    }
     public function scopeStore($query,$store)
    {
         return $query->where('store_code',$store);
    }
        public function scopeDate($query,$date)
    {
         return $query->where('date',$date);
    }
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
   
}
