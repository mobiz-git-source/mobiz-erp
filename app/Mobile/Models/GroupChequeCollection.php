<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
class GroupChequeCollection extends Model
{
    use HasFactory;
    protected $table = 'cheque_collection_group_customer';
   
    protected $fillable = ['invoice_no','in_date','in_time','customer_group_id', 'collection_type','amount','cheque_date','bank','cheque_no','description','van_id','user_id','store_id','day_close','status','payment_type'];
   
  public function scopeStore($query,$store)
    
    {
         
         return $query->where('store_id',$store);
    }
    public static function create_cheque($request)
    {
        $invoice_no =  ApiInvoiceNumber::ReturnInvoice('group_receipt',$request->store_id);
        $request['invoice_no']=$invoice_no;
        $request['in_date']=Carbon::now()->toDatestring();
        $request['in_time']=date('H:i:s');
        $master= self::create($request->all());
       ApiInvoiceNumber::updateinvoiceNumber('group_receipt',$request->store_id);
      

       $bankReconciliation=new BankReconciliation;
       $bankReconciliation->master_id=$master->id;
       $bankReconciliation->payment_type='Receipt';
       $bankReconciliation->transaction_type='cheque_collection_group_customer';
       $bankReconciliation->in_date= $master->in_date;
       $bankReconciliation->bank=$master->bank;
       $bankReconciliation->cheque_date = 
    $master->cheque_date 
        ? Carbon::parse($master->cheque_date)->format('Y-m-d') 
        : null;
       $bankReconciliation->cheque_no=$master->cheque_no;
       $bankReconciliation->reference_no=$master->invoice_no; 
       $bankReconciliation->amount=$master->amount;
       $bankReconciliation->party_id=$master->custocustomer_group_idmer_id;
       $bankReconciliation->party_table='cheque_collection_group_customer';
       $bankReconciliation->store_id=$master->store_id;
       $bankReconciliation->user_id=$master->user_id;
       $bankReconciliation->mode_of_payment =$master->payment_type;
       $bankReconciliation->save();

       //update Account Transaction  
        return self::find($master->id);
    }
    public function store(){
        
        return $this->hasMany(Store::class,'id','store_id');
     }
   
     public function user(){
        
        return $this->hasMany(User::class,'id','user_id');
     }
     public function van(){
        
        return $this->hasMany(Van::class,'id','van_id');
     }
     public function customergroup()
     {
         return $this->hasMany(CustomerGroup::class, 'id', 'customer_group_id');
     }
     
     public function customer()
     {
         return $this->hasMany(Customer::class, 'id', 'customer_group_id');
     }
     
     // Dynamic relation based on payment_type
     public function getRelatedCustomersAttribute()
     {
         if ($this->payment_type === 'Individual') {
             return $this->customer; // use Customer model
         } else {
             return $this->customergroup; // use CustomerGroup model
         }
     }
   
}
