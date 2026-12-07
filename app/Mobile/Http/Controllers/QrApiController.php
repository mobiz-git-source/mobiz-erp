<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Mobile\Models\Product;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\Unit;
use App\Mobile\Models\ProductQrScan;

class QrApiController extends Controller
{
 public function scanQr(Request $request)
    {
        // Get product_id and unit_id from query parameters
        $productId = $request->query('product_id');
        $unitId = $request->query('unit');

        if (!$productId || !$unitId) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid QR data.'
            ], 400);
        }

        // Fetch names from DB
        $productName = Product::where('id', $productId)->value('name');
        $unitName = Unit::where('id', $unitId)->value('name');

        if (!$productName || !$unitName) {
            return response()->json([
                'status' => false,
                'message' => 'Product or Unit not found.'
            ], 404);
        }

        // Return the details
        return response()->json([
            'status'       => true,
            'product_id'   => $productId,
            'product_name' => $productName,
            'unit'      => $unitId,
            'unit_name'    => $unitName,
            'quantity'     => number_format(1, 2)
        ]);
    }

public function scanQrBarcode(Request $request)
{
    try {
        $scanData = $request->scanData;

        if (!$scanData) {
            return response()->json([
                'status' => false,
                'message' => 'No scan data received.'
            ], 400);
        }

        $product = null;
        $splitedProductId = null;
        $splitedUnit = null;
        $splitedBatch = null;
        $splitedExpire = null;

        // Case 1: QR code contains key-value pairs separated by ';'
        if (strpos($scanData, ';') !== false) {
            // Parse key=value pairs into an array
            $pairs = explode(';', $scanData);
            $data = [];

            foreach ($pairs as $pair) {
                [$key, $value] = array_pad(explode('=', $pair, 2), 2, null);
                if ($key && $value) {
                    $data[trim($key)] = trim($value);
                }
            }

            $splitedProductId = $data['product_id'] ?? null;
            $splitedUnit = $data['unit'] ?? null;
            $splitedBatch = $data['batch'] ?? null;
            $splitedExpire = $data['expiry'] ?? null;

            if (!$splitedProductId || !$splitedUnit) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid QR data: Missing product_id or unit.'
                ], 400);
            }

            // Find by product_id + unit
            $product = ProductDetail::where('product_id', $splitedProductId)
                                    ->where('unit', $splitedUnit)
                                    ->first();
        } 
        // Case 2: QR code is a plain barcode
        else {
            // (2026-12-07) the company's own barcode first (the same barcode can exist in another company)
            $product = ProductDetail::where('barcode', $scanData)
                ->when($request->filled('store_id'), fn ($q) => $q->orderByRaw('store_id = ? DESC', [(int) $request->store_id]))
                ->first();
        }

        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found.'
            ], 404);
        }

        // Fetch product & unit names
        $productName = Product::where('id', $product->product_id)->value('name');
        $unitName = Unit::where('id', $product->unit)->value('name');

        // (2026-12-07) optional unit_id = the unit the screen works in (e.g. the pick list line's unit, PCS). One
        // carton barcode serves CTN and PCS lines: when the product has that unit, the reply is in it (unit,
        // unit_name, per_scan = how many of it one scanned barcode is), and the barcode's own unit is in
        // scanned_unit / scanned_unit_name. Without unit_id the reply is as before.
        $scannedUnit = $product->unit;
        $scannedUnitName = $unitName;
        $perScan = 1.0;
        if ($request->filled('unit_id') && (int) $request->unit_id !== (int) $product->unit) {
            $factorOf = function ($unitId) use ($product) {
                $pd = ProductDetail::where('product_id', $product->product_id)->where('unit', $unitId)
                    ->when($product->store_id ?? null, fn ($q, $s) => $q->where('store_id', $s))->first();
                if (!$pd) return null;
                return $pd->base_unit === 'YES' ? 1.0 : (float) ($pd->qty ?: 1);
            };
            $want = $factorOf((int) $request->unit_id);
            $have = $factorOf((int) $product->unit);
            if ($want && $have) {
                $perScan = round($have / $want, 6);
                $unitName = Unit::where('id', (int) $request->unit_id)->value('name');
                $product->unit = (int) $request->unit_id;
            }
        }

        return response()->json([
            'status'       => true,
            'product_id'   => $product->product_id,
            'product_name' => $productName,
            'unit'         => $product->unit,
            'unit_name'    => $unitName,
            'batch'        => $splitedBatch ?? $product->batch ?? null,
            'expire'       => $splitedExpire ?? $product->expiry ?? null,
            'quantity'     => number_format(1, 2),
            'scanned_unit'      => $scannedUnit,
            'scanned_unit_name' => $scannedUnitName,
            'per_scan'          => $perScan,
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

      public function storeScan(Request $request)
    {
        // Validate input
        $request->validate([
            'product_id' => 'required',
            'unit_id'    => 'required',
             'quantity' => 'required',           
              'user_id'    => 'required',
            'store_id'   => 'required',
        ]);

        // Store in DB
        $scan = ProductQrScan::create([
            'product_id' => $request->product_id,
            'unit_id'    => $request->unit_id,
            'quantity'   => $request->quantity,
            'user_id'    => $request->user_id,
            'store_id'   => $request->store_id,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Scan stored successfully.',
            'data'    => $scan
        ], 201);
    }
}

