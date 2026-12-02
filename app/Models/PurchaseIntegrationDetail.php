<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseIntegrationDetail extends Model
{
    use HasFactory;
    protected $table = 'purchase_integration_deiail';
  
    protected $fillable = [
        'purchase_integration_id', 'stock_item_name', 'unit', 'actual_qty',
        'billed_qty', 'rate', 'disc_per', 'amount', 'product_type',
    ];

    public function purchaseIntegration()
    {
        return $this->belongsTo(PurchaseIntegration::class, 'purchase_integration_id');
    }
    public static function create_detail($request,$master_id)
    {
        $product=Product::find($request->item_id);
        $unit=Unit::find($request->unit);
      
        
      $detail=new PurchaseIntegrationDetail;
      $detail->purchase_integration_id=$master_id;
      $detail->stock_item_name=$request->item_id;
      $detail->unit=$unit->name;
      $detail->actual_qty=$request->quantity;
      $detail->billed_qty=$request->quantity;
      $detail->rate=$request->rate;
      $detail->disc_per=0;
      $detail->amount=$request->taxable;
      $detail->product_type='Normal';
      $detail->save();
      
    }
}
