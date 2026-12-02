<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Tax;
class Product extends Model
{
    protected $table = 'products';
    protected $fillable = ['id','code', 'name','product_type','pro_image','category_id','sub_category_id',
    'brand_id','supplier_id','tax_id','tax_percentage','tax_inclusive','price','base_unit_id','base_unit_qty',
    'base_unit_discount','base_unit_op_stock','is_multiple_unit','description','product_qty','store_id','status',
    'inventory_equired','base_unit_barcode','serial_barcode_required','batch_code_required','expiry_required',
   'source','global_code','pick_type','temperature_controlled','imco','hs_code','weight',
    'weight_unit','volume','volume_unit','length','width','height','rate_change_allowed','alternate_name',
    'revenue_gl_id','cogs_gl_id','supply_type','alternate_name_export','shelf_life_unit','shelf_life_value','return_gl_id','' ];
    use HasFactory,SoftDeletes;
    public function taxx()
{
    return $this->belongsTo(Tax::class, 'tax_id');
}
public static function create_product($request, $image)
{
    $tax = Tax::find($request->tax_id);
    $request['pro_image'] = $image;
    $request['tax_percentage'] = $tax->percentage;
    $request['is_multiple_unit'] = 1;
    $request['store_id'] = Auth::user()->store_id;
    
    // Handle brand and supplier
    $brand_id = $request->brand_id;
    $request['brand_id'] = ($brand_id == 'Select' || empty($brand_id)) ? 0 : $brand_id;
    
    $supplier_id = $request->supplier_id;
    $request['supplier_id'] = ($supplier_id == 'Select' || empty($supplier_id)) ? 0 : $supplier_id;
    
    // ✅ MAP ARRAY DATA TO FLAT FIELDS FOR PRODUCTS TABLE
    if (isset($request->unit_rows[0])) {
        $baseUnit = $request->unit_rows[0];
        $request['base_unit_id'] = $baseUnit['base_unit_id'] ?? null;
        $request['price'] = $baseUnit['price'] ?? 0;
        $request['base_unit_discount'] = $baseUnit['base_unit_discount'] ?? 0;
        $request['base_unit_barcode'] = $baseUnit['base_unit_barcode'] ?? null;
        $request['base_unit_active'] = $baseUnit['active'] ?? 1;
    }
    
    // Create main product with flat fields
    $product = self::create($request->all());
    
    // Process base unit in product_detail table
    if (isset($request->unit_rows[0])) {
        $baseUnit = $request->unit_rows[0];
        $productDetail = new ProductDetail;
        $productDetail->barcode = $baseUnit['base_unit_barcode'] ?? null;
        $productDetail->product_id = $product->id;
        $productDetail->unit = $baseUnit['base_unit_id'];
        $productDetail->qty = 1;
        $productDetail->minimum_rate = $baseUnit['base_unit_discount'] ?? 0;
        $productDetail->op_stock = 0;
        $productDetail->price = $baseUnit['price'];
        $productDetail->store_id = $product->store_id;
        $productDetail->base_unit = 'YES';
        $productDetail->active = $baseUnit['active'] ?? 1; 
        
        $productDetail->save();
    }
    
    // Process second unit if active
    if (isset($request->unit_rows[1]) && isset($request->unit_rows[1]['if_second_unit']) && $request->unit_rows[1]['if_second_unit'] == '1') {
        $secondUnit = $request->unit_rows[1];
        $productDetail = new ProductDetail;
        $productDetail->barcode = $secondUnit['second_unit_barcode'] ?? null;
        $productDetail->product_id = $product->id;
        $productDetail->unit = $secondUnit['second_unit_id'];
        $productDetail->qty = $secondUnit['second_unit_qty'] ?? 1;
        $productDetail->minimum_rate = $secondUnit['second_unit_discount'] ?? 0;
        $productDetail->op_stock = 0;
        $productDetail->price = $secondUnit['second_unit_price'];
        $productDetail->store_id = $product->store_id;
        $productDetail->base_unit = 'NO';
         $productDetail->active = $secondUnit['active'] ?? 1;
        $productDetail->save();
    }
    
    // Process third unit if active
    if (isset($request->unit_rows[2]) && isset($request->unit_rows[2]['if_third_unit']) && $request->unit_rows[2]['if_third_unit'] == '1') {
        $thirdUnit = $request->unit_rows[2];
        $productDetail = new ProductDetail;
        $productDetail->barcode = $thirdUnit['third_unit_barcode'] ?? null;
        $productDetail->product_id = $product->id;
        $productDetail->unit = $thirdUnit['third_unit_id'];
        $productDetail->qty = $thirdUnit['third_unit_qty'] ?? 1;
        $productDetail->minimum_rate = $thirdUnit['third_unit_discount'] ?? 0;
        $productDetail->op_stock = 0;
        $productDetail->price = $thirdUnit['third_unit_price'];
        $productDetail->store_id = $product->store_id;
        $productDetail->base_unit = 'NO';
         $productDetail->active = $thirdUnit['active'] ?? 1; 
        $productDetail->save();
    }
    
    // ✅ IMPORTANT: Return the product object
    return $product;
}
    public static function update_product($request,$product,$image)
    {
       $tax=Tax::find($request->tax_id);
        $request['tax_percentage']=$tax->percentage;
          $request['pro_image']=$image;
     $request['store_id']=Auth::user()->store_id;
     $brand_id = $request->brand_id;
     $request['brand_id'] = ($brand_id == 'Select' || empty($brand_id)) ? 0 : $brand_id;
     $supplier_id = $request->supplier_id;
     $request['supplier_id'] = ($supplier_id == 'Select' || empty($supplier_id)) ? 0 : $supplier_id;
        $product->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeDeactive($query)
    {
         return $query->where('status',0)->orderBy('id', 'asc');
    }
    public function scopeStockOut($query)
    {
         return $query->where('product_qty',0)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id)->where('status',1);
    }
    public function category(){
        
        return $this->hasMany(Category::class,'id','category_id');
     }
     public function in_stock(){
      return $this->hasMany('App\Models\StockTransaction','id','item_id') ->selectRaw('SUM(stock_transactions.in_qty) as in_qty')->groupBy('stock_transactions.item_id');

      // return $this->hasMany(StockTransaction::class,'id','item_id')->select->sum('in_qty)');
   }
     public function tax(){
        
        return $this->hasMany(Tax::class,'id','tax_id');
     }
     public function unit(){
        
          return $this->hasMany(Unit::class,'id','base_unit_id');
       }
       public function brand(){
        
        return $this->hasMany(Brand::class,'id','brand_id');
     }
     public function supplier(){
        
      return $this->hasMany(Supplier::class,'id','supplier_id');
   }
   
  
                public function displayexistingproduct()
{
    return $this->hasMany(ProductDetail::class, 'product_id', 'id')
                ->whereNull('product_detail.deleted_at')
                ->where('product_detail.store_id', auth()->user()->store_id);
}


      public function productDetail(){
        

    return $this->hasMany('App\Models\ProductDetail','product_id')
     ->join('units','units.id','=','product_detail.unit')
    // 
   ->select('product_detail.qty','product_detail.barcode','product_detail.id as detailid','product_detail.product_id','product_detail.unit','units.id','units.name','product_detail.op_stock','product_detail.ProductUnitId','product_detail.base_unit','product_detail.qty as convert_qty','product_detail.price','product_detail.minimum_rate');
   
 }
 public function boms()
 {
     return $this->hasMany(Bom::class, 'product_id');
 }
//  public function priceGroups()
//  {
//      return $this->belongsToMany(PriceGroup::class, 'price_group_product')
//                  ->withPivot('rate');
//  }
public function details()
{
    return $this->hasMany(ProductDetail::class, 'product_id', 'id');
}

public function categoryy(){
        
        return $this->belongsTo(Category::class,'category_id');
 }

  public function subcatgory(){
        
        return $this->belongsTo(SubCategory::class,'sub_category_id');
 }
  public function customer(){
        
        return $this->belongsTo(Customer::class,'supplier_id');
 }
  public function units(){
        
        return $this->belongsTo(Unit::class,'base_unit_id');
 }

 public function accrualAccount()
{
    return $this->belongsTo(AccountHead::class, 'accrual_gl_id');
}

 public function LibilityAccount()
{
    return $this->belongsTo(AccountHead::class, 'liability_gl_id');
}

public function allowanceMaster()
{
    return $this->belongsTo(AllowanceMaster::class, 'deduction_code', 'id');
}

 public function unitData()
    {
        return $this->belongsTo(Unit::class, 'base_unit_id', 'id');
    }
    public function material_cost()
{
    return $this->hasOne(MaterialCost::class, 'item_id')->latestOfMany()->where('store_id', auth()->user()->store_id);
}

public function latestMaterialCost()
{
    return $this->hasOne(MaterialCost::class, 'item_id')
        ->where('store_id', auth()->user()->store_id)
        ->latestOfMany('in_date'); // or created_at if you prefer
}


public function baseUnit()
{
    return $this->belongsTo(Unit::class, 'base_unit_id');
}


   public function productDetails()
{
    return $this->hasMany(ProductDetail::class, 'product_id', 'id')
        ->where('product_detail.store_id', Auth::user()->store_id)
        ->whereNull('product_detail.deleted_at');
}
    
    public function stockTransactions()
    {
        return $this->hasMany(WarehouseStockTransaction::class, 'item_id');
    }
    
    public function stockTakeDetails()
    {
        return $this->hasMany(WarehouseStockTakeDetail::class, 'product_id');
    }
      public function taax(){
        
        return $this->hasMany(Tax::class,'id','tax_id');
     }

     public function productSetup()
{
    // (2026-11-17) product_type holds the type's NAME ("Finished"); the same name exists once per store, so the
    // match must also be on the store (it could pick another store's setup and its GLs / required flags)
    return $this->belongsTo(
        ProductSetup::class,
        'product_type',
        'name'
    )->where('product_setup.store_id', $this->store_id ?: optional(\Illuminate\Support\Facades\Auth::user())->store_id);
}

public function rateMatrices()
{
    return $this->hasMany(ProductRateMatrix::class);
}

public function getRateMatrixForUnit($unitId, $unitType = 'base')
{
    return $this->rateMatrices()
        ->where('unit_id', $unitId)
        ->where('unit_type', $unitType)
        ->where('store_id', auth()->user()->store_id ?? 0)
        ->orderBy('row_index')
        ->get();
}

public function priceGroups()
{
    return $this->belongsToMany(
        PriceGroup::class,
        'price_group_product',
        'product_id',
        'price_group_id'
    )
    ->withPivot([
        'id',
        'unit_id',
        'minimum_qty',
        'rate',
        'min_rate'
    ])
    ->withTimestamps();
}

    /**
     * (2026-11-16) "no category" is stored as NULL, never 0: products.category_id has a foreign key to category.id,
     * and 0 is not a category. The product form's "Select" option, asset types and service types send 0.
     */
    public function setCategoryIdAttribute($value)
    {
        $this->attributes['category_id'] = ($value === null || $value === '' || (int) $value === 0) ? null : (int) $value;
    }
}
