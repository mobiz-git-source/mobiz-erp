<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProformaInvoiceDetail extends Model
{
    protected $table = 'proforma_invoice_detail';
    protected $fillable = ['id', 'goods_out_id','item_id','quantity','unit','convert_qty','rate','prodiscount','taxable','tax_amt','mrp','amount','store_id','status','product_type'];
    use HasFactory,SoftDeletes;
    
    public static function create_goods_out_detail($request)
    {
        $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_goods_out_detail($request,$goods_out)
    {
        $request['store_id']=Auth::user()->store_id;
        $goods_out->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('proforma_invoice_detail.store_id',Auth::user()->store_id);
    }
   public function scopeExhange($query)
    {
         return $query->where('product_type',3);
    }
    public function scopeFOC($query)
    {
         return $query->where('product_type',2);
    }
    public function scopeIntwodate($query,$from_date,$to_date)
    {
         return $query->where(function($query)use ($from_date,$to_date) {
                            if ($from_date && $to_date) {
                                $query->whereBetween('proforma_invoice_detail.in_date', [$from_date, $to_date]);
                            }
                             });
    } 
    public function scopeIntwodateCreated($query, $from_date, $to_date)
    {
        return $query->where(function($query) use ($from_date, $to_date) {
            if ($from_date && $to_date) {
                // Append time to include full day for same dates
                $fromDateTime = $from_date . ' 00:00:00';
                $toDateTime = $to_date . ' 23:59:59';
    
                $query->whereBetween('proforma_invoice_detail.created_at', [$fromDateTime, $toDateTime]);
            }
        });
    }
    public function scopeProducts($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('proforma_invoice_detail.item_id', $value);
                            }
                             });
    }
    public function scopeTypes($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('proforma_invoice_detail.product_type', $value);
                            }
                             });
    }
 public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
      public function user(){
       
       return $this->hasMany('App\Models\User','id','user_id');
    }
    public function master(){
       
       return $this->hasMany('App\Models\ProformaInvoice','id','goods_out_id');
    }
     public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }
     public function product(){
        
     return $this->hasMany(Product::class,'id','item_id');
  }
  public function type(){
        
   return $this->hasMany(ProductType::class,'id','product_type');
}

    /*
     * (2026-12-15) The prints showed item_id (the product's number) instead of its name.
     * load 'product' with the lines to avoid a query per line. item_id is text: a line whose item_id is
     * not a product number shows it as it is.
     */
    public function getItemNameAttribute(): string
    {
        $p = $this->relationLoaded('product') ? $this->product->first() : (ctype_digit((string) $this->item_id) ? Product::find((int) $this->item_id) : null);
        return $p ? (string) $p->name : (string) $this->item_id;
    }

    /** the barcode of this product in this unit (empty when none) */
    public function getUnitBarcodeAttribute(): string
    {
        if (!ctype_digit((string) $this->item_id)) return '';
        // ProformaInvoice::detail() joins units: there 'unit' is the unit's NAME and 'unit_id' its id
        $unitId = $this->getAttribute('unit_id') ?? $this->getAttribute('unit');
        return (string) (ProductDetail::where('product_id', (int) $this->item_id)->where('unit', (int) $unitId)->whereNull('deleted_at')->value('barcode') ?? '');
    }
}
