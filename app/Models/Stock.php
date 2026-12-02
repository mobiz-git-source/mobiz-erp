<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Exception;
class Stock extends Model
{
    protected $table = 'stocks';

    /**
     * Static method to add stock to an existing record or create a new one.
     *
     * @param int $productId
     * @param int $vanId
     * @param int $unitId
     * @param int $quantityToAdd
     * @param int $store_id
     * @return Stock
     */
    public static function addStock($store_id,$productId, $vanId, $unitId, $quantityToAdd)
    {
        // Find the existing stock record
        $stock = self::where('store_id', $store_id)
                     ->where('product_id', $productId)
                     ->where('van_id', $vanId)
                     ->where('unit_id', $unitId)
                     ->first();

        if ($stock) {
            // Update the existing stock quantity
            $stock->in_stock += $quantityToAdd;
            $stock->available_stock += $quantityToAdd;
            $stock->save();
        } else {
            // Create a new stock record if it doesn't exist
            $stock = new self();
            $stock->store_id = $store_id;
            $stock->product_id = $productId;
            $stock->van_id = $vanId;
            $stock->unit_id = $unitId;
            $stock->in_stock = $quantityToAdd;
            $stock->available_stock = $quantityToAdd;
            $stock->save();
        }

        return $stock;
    }
    public static function subtractStock($store_id,$productId, $vanId, $unitId, $quantityToSubtract)
    {
        // Find the existing stock record
        $stock = self::where('store_id', $store_id)
                     ->where('product_id', $productId)
                     ->where('van_id', $vanId)
                     ->where('unit_id', $unitId)
                     ->first();

        if ($stock) {
            // Check if there's enough stock to subtract
            if ($stock->available_stock >= $quantityToSubtract) {
                // Subtract the stock quantity
                $stock->out_stock -= $quantityToSubtract;
                $stock->available_stock -= $quantityToSubtract;
                $stock->save();
            } else {
                // Handle case where there isn't enough stock
                // throw new Exception("Not enough stock to subtract the requested quantity.");
            }
        } else {
        
            // Create a new stock record if it doesn't exist
            $stock = new self();
            $stock->store_id = $store_id;
            $stock->product_id = $productId;
            $stock->van_id = $vanId;
            $stock->unit_id = $unitId;
            $stock->in_stock = 0;
            $stock->available_stock = 0;
            $stock->save();
        
        }

        return $stock;
    }
}
