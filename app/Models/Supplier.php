<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    protected $table = 'suppliers';
    
    use HasFactory, SoftDeletes;
    use \App\Models\Concerns\StoreWiseGeo;   // (2026-12-07) country / province always the company's own

    protected $fillable = [
        'id', 
        'name', 
        'code', 
        'trn', 
        'address', 
        'Building',      
        'Flat_no',    
        'contact_number', 
        'whatsapp_number', 
        'email', 
        'payment_terms', 
        'credit_limit', 
        'credit_days', 
        'province_id', 
        'country_id',    
        'route_id',      
        'location',      
        'supplier_image', 
        'store_id', 
        'status',
        'erp_supplier_code', 
        'account_id',    
        'payable_gl_id', 
        'old_customer_id' 
    ];

    public static function create_supplier($request)
    {
        $request['store_id'] = Auth::user()->store_id;
         $data['payable_gl_id'] = $request->payable_gl_id;
         dd($request->all());
        self::create($request->all());
        InvoiceNumber::updateinvoiceNumber('supplier_code_generation', Auth::user()->store_id);
    }

    public static function update_supplier($request, $supplier)
    {
        $request['store_id'] = Auth::user()->store_id;
        $supplier->update($request->all());
    }

   
    // public function route()
    // {
    //     return $this->belongsTo(Route::class, 'route_id');
    // }

    // public function province()
    // {
    //     return $this->belongsTo(Province::class, 'province_id');
    // }

    // public function country()
    // {
    //     return $this->belongsTo(Country::class, 'country_id');
    // }

    // public function account()
    // {
    //     return $this->belongsTo(AccountHead::class, 'account_id');
    // }

    // public function payableGl()
    // {
    //     return $this->belongsTo(AccountHead::class, 'payable_gl_id');
    // }

    public function getFullAddressAttribute()
    {
        $address = [];
        if ($this->Building) $address[] = $this->Building;
        if ($this->Flat_no) $address[] = $this->Flat_no;
        if ($this->address) $address[] = $this->address;
        if ($this->location) $address[] = $this->location;
        return implode(', ', $address);
    }


     public static function create_customer($request,$image)
    {
        $request['store_id']=Auth::user()->store_id;
         $request['cust_image']=$image;
           $request['payable_gl_id'] = $request->payable_gl_id ?? 0;
   
            $request['code']='';
       $customer= self::create($request->all());
        // InvoiceNumber::updateinvoiceNumber('customer_code_generation',Auth::user()->store_id);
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
     
     public function SupplierGroups()
     {
         return $this->belongsToMany(SupplierGroup::class, 'supplier_group_supplier', 'supplier_id', 'supplier_group_id')
                     ->withTimestamps();
     }
     public function invoices()
{
    return $this->hasMany(InvoiceOutstanding::class, 'customer_id')
    ->where('invoice_outstanding.status',1)
    ->whereColumn('amount', '!=', 'paid');
}
// REMOVED: customer() -- belongsTo(Supplier::class, 'customer_id'), a
// pre-split leftover from when suppliers and customers lived in one table
// with a type discriminator. Confirmed zero callers anywhere in the
// codebase (2026-08-31) -- safe to delete, not just dead-flag.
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
    return $this->hasMany(SupplierBankDetail::class,'supplier_id');
}
public function contacts()
{
    return $this->hasMany(SupplierContact::class, 'supplier_id');
}

public function supplierCustomers()
{
    return $this->hasMany(SupplierCustomer::class);
}

public function linkedCustomers()
{
    return $this->belongsToMany(Customer::class, 'supplier_customers', 'supplier_id', 'customer_id')
                ->withTimestamps()
                ->withPivot('store_id', 'user_id')
                ->whereNull('supplier_customers.deleted_at');
}
}