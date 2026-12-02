<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class PurchaseIntegration extends Model
{
    use HasFactory;
    protected $table = 'purchase_integration';
  
    
    protected $fillable = [
        'store_code', 'bill_type', 'date', 'voucher_number', 'reference_no',
        'reference_date', 'ledger_code', 'ledger_id', 'mode_or_term_of_payment',
        'other_reference', 'terms_of_delivery', 'invoice_amount', 'vat_amount',
        'discount_amount', 'round_off', 'grand_amount', 'sync_data',
    ];

    // public function purchaseDetails()
    // {
    //     return $this->hasMany(PurchaseIntegrationDetail::class, 'purchase_integration_id');
    // }

     public function purchaseDetails(){
        return $this->hasMany('App\Models\PurchaseIntegrationDetail','purchase_integration_id')
        ->join('products','products.id','=','purchase_integration_deiail.stock_item_name')
        ->select('purchase_integration_deiail.*','products.name as stock_item_name');
         
     }

    // public function scopeStore($query)
    // {
    //     $store_id=Auth::user()->store_id;
    //     $store=Store::where('id',$store_id)->first();
    //      return $query->where('store_code',$store->code);
    // }
    public static function create_master($master)
    {
        
      $store=Store::find($master->store_id);
      $supplier=Customer::find($master->supplier_id);
      $warehouse=Warehouse::find($master->warehouse_id);

      $master_create=new PurchaseIntegration;
      $master_create->store_code=$store->code;
      $master_create->bill_type=$master->bill_mode;
      $master_create->date=$master->in_date;
      $master_create->voucher_number=$master->invoice_no;
      $master_create->reference_no=$master->ref_no;
      $master_create->reference_date=$master->ref_date;
      $master_create->order_detail=null;
      $master_create->delivery_note_detail=null;
      $master_create->ledger_code=$supplier->code ?? null;
      $master_create->ledger_id=$supplier->name ?? null;
      $master_create->mode_or_term_of_payment=null;
      $master_create->other_reference=null;
      $master_create->terms_of_delivery=null;
      $master_create->invoice_amount=$master->total;
      $master_create->vat_amount=$master->total_tax;
      $master_create->discount_amount=$master->discounted_amount;
      $master_create->round_off=$master->round_off;
      $master_create->grand_amount=$master->grand_total;
      $master_create->save();
      return $master_create;
      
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
