<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Mobile\Models\APISystemCounter;
class ProductStockTranserApi extends Model
{  
     protected $table = 'product_stock_transfer';
     protected $fillable = ['id', 'in_date','in_time','invoice_no','product_id','quantity','user_id','store_id','no_of_labourse','shift_id','narration'];
    use HasFactory,SoftDeletes;
  

    /**
     * Approve a stock transfer from the mobile app and post the stock movement.
     *
     * FIX 2026-10-15 (ST6349 incident):
     *  - row lock + Draft check: an already approved transfer can no longer be
     *    approved again (which posted the stock twice);
     *  - refuses transfers without valid, different From / To locations
     *    (masters created by storeScan() start with 0 / 0, which used to be
     *    "approved" with no stock movement at all);
     *  - converts to the base unit (converted_*_qty), the same way the ERP
     *    confirm() does — the stock balance trigger works on base units;
     *  - fills transferred_quantity, batch_data and confirm_user / date / time,
     *    so the ERP view shows what was transferred;
     *  - no longer advances the invoice counter here (that belongs to the
     *    place where the number is issued, not to approval).
     *
     * Must be called inside DB::transaction() (the controller does this).
     */
    public static function create_stock_transfer_complete($request)
    {
        $transfer = self::where('id', $request->id)->lockForUpdate()->first();

        if (!$transfer) {
            throw new \Exception('Transfer not found.');
        }

        if ($transfer->status !== 'Draft') {
            throw new \Exception("Transfer {$transfer->invoice_no} is already {$transfer->status}.");
        }

        $warehouseOut = Warehouse::find($transfer->select_from_location);
        $warehouseIn  = Warehouse::find($transfer->select_to_location);

        if (!$warehouseOut || !$warehouseIn) {
            throw new \Exception('Please select both From and To location before completing the transfer.');
        }

        if ((int) $transfer->select_from_location === (int) $transfer->select_to_location) {
            throw new \Exception('From and To location cannot be the same.');
        }

        // detail() joins products/units: 'unit' holds the unit NAME there and
        // 'unit_id' the unit id. Never ->save() these joined models; update by id.
        $details = $transfer->detail()->get();

        if ($details->isEmpty()) {
            throw new \Exception("Transfer {$transfer->invoice_no} has no products.");
        }

        $group_no = APISystemCounter::next('warehouse_stock_transaction_group');
        $postedLines = 0;

        foreach ($details as $detail) {
            $qty = floatval($detail->quantity);

            if ($qty <= 0) {
                ProductStockTranserDetailApi::where('id', $detail->id)->update([
                    'transferred_quantity' => 0,
                    'batch_data'           => null,
                ]);
                continue;
            }

            $unitId = $detail->unit_id;

            $unitDetail = ProductDetail::where('product_id', $detail->product_id)
                ->where('unit', $unitId)
                ->first();

            $convertedQty = ($unitDetail && $unitDetail->qty > 0)
                ? $qty * $unitDetail->qty
                : $qty;

            $batchCode = !empty($detail->batch_code) ? $detail->batch_code : null;
            $expiry    = (!empty($detail->expiry) && $detail->expiry !== '1900-01-01')
                ? date('Y-m-d', strtotime($detail->expiry))
                : null;

            $common = [
                'in_date'          => $transfer->in_date,
                'in_time'          => now()->toTimeString(),
                'group_no'         => $group_no,
                'item_id'          => $detail->product_id,
                'unit'             => $unitId,
                'invoice_number'   => $transfer->invoice_no,
                'transaction_id'   => $transfer->id,
                'transaction_type' => 'stock_transfer',
                'description'      => 'Stock Transfer No:' . $transfer->invoice_no,
                'batch_code'       => $batchCode,
                'expiry'           => $expiry,
                'user_id'          => $transfer->user_id,
                'store_id'         => $transfer->store_id,
            ];

            // OUT first, so the stock trigger checks the source before anything is added.
            WarehouseStockTransaction::create($common + [
                'in_qty'            => 0,
                'out_qty'           => $qty,
                'converted_in_qty'  => 0,
                'converted_out_qty' => $convertedQty,
                'warehouse_id'      => $transfer->select_from_location,
            ]);

            WarehouseStockTransaction::create($common + [
                'in_qty'            => $qty,
                'out_qty'           => 0,
                'converted_in_qty'  => $convertedQty,
                'converted_out_qty' => 0,
                'warehouse_id'      => $transfer->select_to_location,
            ]);

            // Same shape the ERP confirm() writes, so the ERP view/print show it.
            ProductStockTranserDetailApi::where('id', $detail->id)->update([
                'transferred_quantity' => $qty,
                'batch_data'           => json_encode([
                    ($batchCode ?? '') => [
                        'qty'        => $qty,
                        'expiry'     => $expiry,
                        'batch_code' => $batchCode,
                    ],
                ]),
            ]);

            $postedLines++;
        }

        if ($postedLines === 0) {
            throw new \Exception("Transfer {$transfer->invoice_no} has no quantity to transfer.");
        }

        $transfer->status       = 'Approved';
        $transfer->confirm_user = $request->user_id ?? null;
        $transfer->confirm_date = now()->toDateString();
        $transfer->confirm_time = now()->toTimeString();
        $transfer->save();

        return self::find($transfer->id);
    }

    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'DESC');
    }
    public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  public function approveduser(){
     
     return $this->hasMany(User::class,'id','approved_user');
  }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
   public function detail(){
        return $this->hasMany('App\Mobile\Models\ProductStockTranserDetailApi','master_id')
          ->join('products','products.id','=','product_stock_transfer_detail.product_id')
            ->join('units','units.id','=','product_stock_transfer_detail.unit')
          ->select('product_stock_transfer_detail.*','units.name as unit','units.id as unit_id','products.name as producName');
         
     } 


      
   
    public function scopeUser($query,$value)
    {
      return $query->where('user_id',$value);

    }

    public function scopeWithUser($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('user_id', $value);
        }
         });

    }
   
    
  
      public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 


public function confirmuser()
{
    return $this->belongsTo(User::class, 'confirm_user'); // ✅ only one confirm user
}
  public function fromLocation()
    {
        return $this->belongsTo(Warehouse::class, 'select_from_location');
    }
    public function toLocation()
    {
        return $this->belongsTo(Warehouse::class, 'select_to_location');
    }
   public function productionOrder(){
     
    return $this->hasMany(ProductionOrder::class,'id','production_order_no');
 }

}
