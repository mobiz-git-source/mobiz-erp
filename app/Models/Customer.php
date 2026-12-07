<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Customer extends Model
{
    protected $table = 'customers';
    protected $fillable = ['id', 'name','code','trn','cust_image','address','Building','Flat_no','contact_number','whatsapp_number','email','payment_terms','credit_limit','credit_days','route_id','province_id','country_id','store_id','status','erp_customer_code','is_customer','is_supplier','receivable_gl_id','payable_gl_id','salesman_id',
    'trade_license_expiry_date',
'security_cheque_amount',
'manager_name',
'manager_contact_number',
'manager_full_contact_number',
'trade_license_copy',
'vat_certificate',
'security_cheque_form',];
    use HasFactory,SoftDeletes;
    use \App\Models\Concerns\StoreWiseGeo;   // (2026-12-07) country / province always the company's own
   public static function create_customer($request, $image)
{
    $data = $request->all();

    // Force values
    $data['is_customer'] = 'Yes';
    $data['is_supplier'] = 'No';
    $data['receivable_gl_id'] = $request->receivable_gl_id ?? 0;
    $data['store_id'] = Auth::user()->store_id;
    $data['cust_image'] = $image;
    $data['code'] = '';

    $customer = self::create($data);

    return $customer;
}
    public static function update_customer($request,$customer,$image)
    {
        $request['store_id']=Auth::user()->store_id;
          $request['cust_image']=$image;
           $request['code']='';
        $customer->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeRoute($query,$route)
    {
         return $query->where('route_id',$route);
    }
    public function route(){
        
        return $this->hasMany(Route::class,'id','route_id');
     }
     public function priceGroup(){
        
          return $this->hasMany(PriceGroup::class,'id','price_group_id');
       }
     public function province(){
        
        return $this->hasMany(Province::class,'id','province_id');
     }
          public function country(){
        
        return $this->hasMany(Country::class,'id','country_id');
     }
     
     public function customerGroups()
     {
         return $this->belongsToMany(CustomerGroup::class, 'customer_group_customer', 'customer_id', 'customer_group_id')
                     ->withTimestamps()
                    // (2026-11-17) links removed with deleted_at set are not members (group receipts already skip them)
                    ->wherePivotNull('deleted_at');
     }
     public function invoices()
{
    return $this->hasMany(InvoiceOutstanding::class, 'customer_id')
    ->where('invoice_outstanding.status',1)
    ->whereColumn('amount', '!=', 'paid');
}
public function customer()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}
public function emrirates()
{
    return $this->belongsTo(Province::class, 'province_id');
}

public function goodsOut()
{
    return $this->hasMany(GoodsOut::class, 'customer_id');
}
public function account()
{
    return $this->belongsTo(AccountHead::class, 'account_id');
}
public function payble(){
        
    return $this->hasMany(AccountHead::class,'id','payable_gl_id');
 }
 public function receivable(){
        
    return $this->hasMany(AccountHead::class,'id','receivable_gl_id');
 }

 public function salesman(){
        
        return $this->hasMany(User::class,'id','salesman_id');
     }
    //   public function contacts()
    // {
    //     return $this->hasMany(CustomerContact::class);
    // }

public function routeassign()
{
    return $this->belongsTo(RouteAssign::class, 'route_id', 'route_id')
               ;
}

// Add this relationship method
public function bankDetails()
{
    return $this->hasMany(CustomerBankDetail::class);
}
public function contacts()
{
    return $this->hasMany(CustomerContact::class, 'customer_id');
}
}
