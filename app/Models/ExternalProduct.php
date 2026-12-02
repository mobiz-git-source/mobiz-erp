<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class ExternalProduct extends Model
{
    protected $table = 'externalproduct';
    protected $fillable = ['id','store_code','code','name','category','sub_category','tax_code','tax_percentage','description','unit_type_1','base_unit_1','convert_qty_1','rate_1','minimum_rate_1','barcode_1','unit_type_2','base_unit_2','convert_qty_2','rate_2','minimum_rate_2','barcode_2'];
    use HasFactory,SoftDeletes;
    public static function create_product($request)
    {
      $request['tax_code']='VAT';
       $master= self::create($request);
    //   return $master=self::find($master->id);

    }
    public static function UnSync_Data_to_Product($code)
    {
      $thisStore=Store::find(Auth::user()->store_id); 
      $external_products = ExternalProduct::where('store_code',$thisStore->code)->where('sync_data', 0)->get();
         foreach($external_products as $master){
             
               $store=Store::where('code',$master->store_code)->first();
       if($store)
       {
    //   tax
          $tax_id=0;
          $tax_percentage=0;
          $tax_percentage=Tax::where('percentage',$master->tax_percentage)->where('store_id',$store->id)->first();
          if($tax_percentage){
            $tax_id=$tax_percentage->id;
            $tax_percentage=$tax_percentage->percentage;
              
          }else{
             
            $tax_new=new Tax;
            $tax_new->name='VAT';
            $tax_new->percentage=$master->tax_percentage;
            $tax_new->store_id=$store->id;
            $tax_new->save();
            
          $tax_id=$tax_new->id;
          $tax_percentage=$master->tax_percentage;

             
          }
          
        // category
        $category=Category::where('name',$master->sub_category)->where('store_id',$store->id)->first();
        if($category)
        {$category_id=$category->id;}else{

          $category_new=new Category;
          $category_new->name=$master->sub_category;
          $category_new->store_id=$store->id;
          $category_new->save();
          $category_id=$category_new->id;
        }
        
        $subCategory_id=0;
          
        //   unit
         $unitType1=preg_replace('/[\x00-\x1F\x7F]/u', '', $master->unit_type_1);
         $unitType1=ltrim($unitType1);
         $unit=Unit::where('name',$unitType1)->where('store_id',$store->id)->first();
          if($unit)
        {$base_unit_id=$unit->id;}else{
          $unit_new=new Unit;
          $unit_type_1=preg_replace('/[\x00-\x1F\x7F]/u', '', $master->unit_type_1);
          $unit_new->name= ltrim($unit_type_1);
          $unit_new->store_id=$store->id;
          $unit_new->save();
          $base_unit_id=$unit_new->id;
        }
        $unitType2=preg_replace('/[\x00-\x1F\x7F]/u', '', $master->unit_type_2);
        $unitType2=ltrim($unitType2);
        $unit2=Unit::where('name',$unitType2)->where('store_id',$store->id)->first();
        if($unit2)
      {$second_unit_id=$unit2->id;}else{
        $unit_new2=new Unit;
        $unit_type_2=preg_replace('/[\x00-\x1F\x7F]/u', '', $master->unit_type_2);
        $unit_new2->name=ltrim($unit_type_2);
        $unit_new2->store_id=$store->id;
        $unit_new2->save();
        $second_unit_id=$unit_new2->id;
      }
          //   unit2
        //  $unit2=Unit::where('name',$master->base_unit_2)->first();
        //   if($unit2)
        // {$unit_id2=$unit2->id;}else{
        //   $unit_new2=new Unit;
        //   $unit_new2->name=$master->base_unit_2;
        //   $unit_new2->store_id=$store->id;
        //   $unit_new2->save();
        //   $unit_id2=$unit_new2->id;
        //   }
         
if($master->name){$name=$master->name;}else{$name='';}

// $product = Product::where('erp_code', $master->code)
//                  ->where('store_id', $store->id)
//                  ->first();
$product = Product::where('store_id', $store->id)
    ->where(function ($query) use ($master) {
        $query->where('erp_code', $master->code)
              ->orWhere('name', $master->name);
    })
    ->first();
                 if ($product) {
                  $product->name=$name;
                  $product->price=$master->rate_1;
                  $product->base_unit_barcode=$master->barcode_1;
                  $product->description=$master->description;
                  $product->save();
                  
} else {
         $product=new Product; 
         $product->code=$master->code;
         $product->erp_code=$master->code;
         $product->name=$name;
         $product->pro_image='default.jpg';
         $product->category_id=$category_id;
         $product->sub_category_id=$subCategory_id;
         $product->brand_id=0;
         $product->supplier_id=0;
         $product->tax_id=$tax_id;
         $product->tax_percentage=$tax_percentage;
         $product->price=$master->rate_1;
         $product->base_unit_id=$base_unit_id;
         $product->base_unit_qty=$master->convert_qty_1;
         $product->base_unit_discount=0;
         $product->base_unit_barcode=$master->barcode_1;
         $product->base_unit_op_stock=0;
         $product->is_multiple_unit=1;
         $product->description=$master->description;
         $product->store_id=$store->id;
         $product->save();
}
         
       
 if($unit){
  $productDetailExist = ProductDetail::where('product_id', $product->id)
  ->where('unit', $product->base_unit_id)
  ->first(); // Retrieve the first matching record

if (!$productDetailExist) {
  // Create a new ProductDetail if not exists
  $productDetail = new ProductDetail;
  $productDetail->barcode = $product->base_unit_barcode;
  $productDetail->product_id = $product->id;
  $productDetail->unit = $product->base_unit_id;
  $productDetail->qty = 1;
  $productDetail->minimum_rate = $master->minimum_rate_1;
  $productDetail->op_stock = 0;
  $productDetail->price = $master->rate_2;
  $productDetail->store_id = $product->store_id;
  $productDetail->base_unit = 'YES';
  $productDetail->convert_qty = $master->convert_qty_1;
  $productDetail->save();
} else {
  // Update the existing ProductDetail
  $productDetailExist->minimum_rate = $master->minimum_rate_1;
  $productDetailExist->save();
}

if($unit2){
  $productDetailExist2 = ProductDetail::where('product_id', $product->id)
  ->where('unit', $second_unit_id)
  ->first(); // Retrieve the first matching record

if (!$productDetailExist2) {
  // Create a new ProductDetail if not exists
  if ($master->convert_qty_2 > 0) {
  $productDetail = new ProductDetail;
  $productDetail->barcode = $product->base_unit_barcode;
  $productDetail->product_id = $product->id;
  $productDetail->unit = $second_unit_id;
  $productDetail->qty = $master->convert_qty_2;
  $productDetail->minimum_rate = $master->minimum_rate_2;
  $productDetail->op_stock = 0;
  $productDetail->price = $product->price;
  $productDetail->store_id = $product->store_id;
  $productDetail->base_unit = 'NO';
  $productDetail->convert_qty = $master->convert_qty_2;
  $productDetail->save();
  }
} else {
  // Update the existing ProductDetail
  $productDetailExist2->minimum_rate = $master->minimum_rate_2;
  $productDetailExist2->save();
}
}
        // $productDetail=new ProductDetail;
        // $productDetail->barcode=$product->base_unit_barcode;
        // $productDetail->product_id=$product->id;
        // $productDetail->unit=$product->base_unit_id;
        // $productDetail->qty=1;
        // $productDetail->minimum_rate=$master->minimum_rate_1;
        // $productDetail->op_stock=0;
        // $productDetail->price=$product->price;
        // $productDetail->store_id=$product->store_id;
        // $productDetail->base_unit='YES';
        // $productDetail->convert_qty=$master->convert_qty_1;
        // $productDetail->save();
 }
         $ex_data=ExternalProduct::find($master->id);
         $ex_data->sync_data=1;
         $ex_data->save();
      //  if($unit2)
      //   {
      //     $productDetail=new ProductDetail;
      //     $productDetail->barcode=$master->barcode_2;
      //     $productDetail->product_id=$product->id;
      //     $productDetail->unit=$unit_id2;
      //     $productDetail->qty=$master->convert_qty_2;
      //     $productDetail->minimum_rate=$master->minimum_rate_2;
      //     $productDetail->op_stock=0;
      //     $productDetail->price=$master->rate_2;
      //     $productDetail->store_id=$product->store_id;
      //     $productDetail->base_unit='NO';
      //     $productDetail->convert_qty=$master->convert_qty_2;
      //     $productDetail->save();
      //   }
       
       }
             
         }
      
    }
 
      public function units(){
       
    //   return $this->hasMany('App\Models\ExternalProductDetail','id','master_id');
            return $this->hasMany('App\Models\ExternalProductDetail','master_id')
            ->select('externalproduct_detail.*');
    }
    public function scopeSynchData($query)
    {
         return $query->where('sync_data',1);
    }
    public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_code',$store);
    }
}
