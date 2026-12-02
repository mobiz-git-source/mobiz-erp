<?php
namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Mobile\Models\Product;
use App\Mobile\Models\ProductDetail;
use Illuminate\Http\Request;
use DB;
class ProductSearchController extends Controller
{
    public function search(Request $request)
    {
        $searchText = $request->input('query');

        if (!$searchText) {
            return response()->json(['message' => 'Search text required'], 400);
        }

         // 1. Try barcode match in product_details
  $productDetail = DB::table('product_detail as pd')
    ->join('products as p', 'p.id', '=', 'pd.product_id')
    ->join('units as u', 'u.id', '=', 'pd.unit') // adjust column if different
    ->select(
        'pd.*',
        'p.id as product_id',
        'p.name as product_name',
        'p.tax_percentage as tax_percentage',
        'p.rate_change_allowed as rate_change_allowed',
        'p.code as product_code',
        'u.id as unit_id',
        'u.name as unit_name'
    )
    ->where('pd.store_id', $request->store_id)
    ->where('pd.barcode', $searchText)
    ->whereNull('pd.deleted_at')
    ->first();

if ($productDetail) {
    return response()->json([
        'type' => 'barcode',
        'data' => $productDetail
    ]);
}
        // 2. Search by code or name in products
    $products = Product::where('store_id', $request->store_id)
        ->where(function ($query) use ($searchText) {
            $query->where('code', 'LIKE', "%{$searchText}%")
                  ->orWhere('name', 'LIKE', "%{$searchText}%");
        })
        ->pluck('id');

    if ($products->isEmpty()) {
        return response()->json(['message' => 'No results found'], 404);
    }

    // 3. Get matching product details (with unit name) for each product
$productDetails = ProductDetail::with(['product', 'unitRelation'])
    ->whereIn('product_id', $products)
    ->where('store_id', $request->store_id)
    ->get()
    ->map(function ($item) {
        return [
            'product_id' => $item->product->id,
            'product_name' => $item->product->name,
            'product_code' => $item->product->code,
            'unit_id' => $item->unitRelation?->id,
            'unit_name' => $item->unitRelation?->name ?? '',
            'price' => $item->price ?? 0,
            'barcode' => $item->barcode,
            'tax_percentage'=>$item->product->tax_percentage,
            'rate_change_allowed' =>$item->product->rate_change_allowed,
        ];
    });

    if ($productDetails->isEmpty()) {
        return response()->json(['message' => 'No results found'], 404);
    }

    return response()->json([
        'type' => 'product',
        'data' => $productDetails
    ]);
    }
}
