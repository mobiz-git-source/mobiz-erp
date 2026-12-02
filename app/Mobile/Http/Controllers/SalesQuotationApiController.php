<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Mobile\Models\Warehouse;
use App\Mobile\Models\Customer;
use App\Mobile\Models\Product;
use App\Mobile\Models\ProductUnit;
use App\Mobile\Models\SalesQuotation;
use App\Mobile\Models\ApiInvoiceNumber;
use App\Mobile\Models\SalesQuotationDetail;
use App\Mobile\Models\WarehouseStockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Mobile\Models\User;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\Unit;
use App\Mobile\Models\Tax;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Models\AccountsReceivableGroup;
use App\Mobile\Models\AccountHeadApi;
use App\Mobile\Models\ProductType;
use Carbon\Carbon;
use App\Mobile\Models\InvoiceOutstandingApi;
use App\Mobile\Models\StoreSettings;
use App\Mobile\Models\SalesIntegration;
use App\Mobile\Models\SalesIntegrationDetail;
use App\Mobile\Models\BankMaster;
use App\Mobile\Models\Store;
use DB;
use App\Mobile\Models\Currancy;

class SalesQuotationApiController extends Controller
{
    public function index(Request $request)
{
    try {
        // Validate required parameters
        if (!$request->has('store_id') || !$request->has('user_id')) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['store_id and user_id are required']
            ], 400);
        }

        $user = User::find($request->user_id);
        
        if (!$user) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['User not found']
            ], 404);
        }

        // Base query with relationships
        $query = SalesQuotation::with(['detail', 'customer'])
                    ->Store($request->store_id)
                    ->orderBy('id', 'desc');

        // Apply date filter if provided (like last15Days scope)
        if ($request->has('from_date') && $request->has('to_date')) {
            $query->whereBetween('in_date', [$request->from_date, $request->to_date]);
        } elseif ($request->has('last_days')) {
            $lastDays = $request->last_days;
            $date = Carbon::now()->subDays((int) ($lastDays))->format('Y-m-d');
            $query->where('in_date', '>=', $date);
        } else {
            // Default: last 15 days (similar to last15Days scope)
            $date = Carbon::now()->subDays(15)->format('Y-m-d');
            $query->where('in_date', '>=', $date);
        }

        // Apply user role based filtering
        if ($user->rol_id == 5) {
            // User specific quotations
            $results = $query->where('user_id', $request->user_id)->get();
        } elseif ($user->rol_id == 7) {
            // Admin/Manager - see all
            $results = $query->get();
        } else {
            // Van specific (default for other roles)
            if ($request->has('van_id') && $request->van_id > 0) {
                $results = $query->where('van_id', $request->van_id)->get();
            } else {
                $results = $query->get();
            }
        }

        if ($results->count() > 0) {
            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => [],
                'count' => $results->count()
            ]);
        } else {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['No sales quotations found']
            ], 404);
        }

    } catch (\Exception $e) {
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Server error: ' . $e->getMessage()]
        ], 500);
    }
}
    public function store(Request $request)
{
    try { 
        $results = null;
        
        DB::transaction(function () use ($request, &$results) {
            $results = SalesQuotation::create_sales_quotation($request);
        });
        
        if($results){ 
            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => ['Sales Quotation Created Successfully']
            ]);
        }
        else{
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['Failed to create Sales Quotation']
            ]);
        }   
        
    } catch (\Exception $e) {
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Error: ' . $e->getMessage()]
        ], 500);
    }     
}


public function edit(Request $request, $id)
{
    try {
        // Validate required parameters
        if (!$request->has('store_id')) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['store_id is required']
            ], 400);
        }

        // Find the sales quotation with related data
        $quotation = SalesQuotation::with([
            'detail' => function($query) {
                $query->select(
                    'id',
                    'goods_out_id',
                    'item_id',
                    'product_description',
                    'product_type',
                    'unit',
                    'convert_qty',
                    'quantity',
                    'rate',
                    'prodiscount',
                    'taxable',
                    'tax_amt',
                    'mrp',
                    'amount',
                    'foc_approval'
                );
            },
            'detail.product' => function($query) {
                $query->select('id', 'name', 'code', 'tax_percentage');
            },
            'customer' => function($query) {
                $query->select('id', 'name', 'code', 'contact_number', 'address');
            },
            'warehouse' => function($query) {
                $query->select('id', 'name');
            }
        ])
        ->where('id', $id)
        ->where('store_id', $request->store_id)
        ->first();

        if (!$quotation) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['Sales quotation not found']
            ], 404);
        }

        // Format the response data
        $formattedQuotation = [
            'id' => $quotation->id,
            'customer_id' => $quotation->customer_id,
            'customer_name' => optional($quotation->customers)->name,
            'bill_mode' => $quotation->bill_mode,
            'in_date' => $quotation->in_date,
            'invoice_no' => $quotation->invoice_no,
            'other_charge' => $quotation->other_charge,
            'discount_type' => $quotation->discount_type,
            'discount_percentage' => $quotation->discount_percentage,
            'discount' => $quotation->discount,
            'round_off' => $quotation->round_off,
            'total' => $quotation->total,
            'total_tax' => $quotation->total_tax,
            'grand_total' => $quotation->grand_total,
            'receipt' => $quotation->receipt,
            'balance' => $quotation->balance,
            'order_type' => $quotation->order_type,
            'if_vat' => $quotation->if_vat,
            'remarks' => $quotation->remarks,
            'van_id' => $quotation->van_id,
            'user_id' => $quotation->user_id,
            'store_id' => $quotation->store_id,
            'so_reference' => $quotation->so_reference,
            'driver_id' => $quotation->driver_id,
            'schedule_date' => $quotation->schedule_date,
            'warehouse_id' => $quotation->warehouse_id,
            'warehouse_name' => optional($quotation->warehouse)->first()->name ?? null,
            'integration_type' => $quotation->integration_type,
            'bill_type' => $quotation->bill_type,
            'narration' => $quotation->narration,
            'currency_id' => $quotation->currency_id,
            'reversal_invoice_no' => $quotation->reversal_invoice_no,
            'status' => $quotation->status,
            'items' => []
        ];

        // Format items
        foreach ($quotation->detail as $detail) {
            $formattedQuotation['items'][] = [
                'id' => $detail->id,
                'item_id' => $detail->item_id,
                'product_name' => optional($detail->product)->name,
                'product_code' => optional($detail->product)->code,
                'product_description' => $detail->product_description,
                'product_type' => $detail->product_type,
                'unit' => $detail->unit,
                'convert_qty' => $detail->convert_qty,
                'quantity' => $detail->quantity,
                'rate' => $detail->rate,
                'prodiscount' => $detail->prodiscount,
                'taxable' => $detail->taxable,
                'tax_amt' => $detail->tax_amt,
                'mrp' => $detail->mrp,
                'amount' => $detail->amount,
                'foc_approval' => $detail->foc_approval
            ];
        }

        return response()->json([
            'data' => $formattedQuotation,
            'success' => true,
            'messages' => []
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Server error: ' . $e->getMessage()]
        ], 500);
    }
}


public function update(Request $request, $id)
{
    try {
        DB::beginTransaction();

        // Validate required fields
        $validator = validator($request->all(), [
            'store_id' => 'required|integer',
            'customer_id' => 'required|integer',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.rate' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => $validator->errors()->all()
            ], 422);
        }

        // Find the existing quotation
        $quotation = SalesQuotation::where('id', $id)
            ->where('store_id', $request->store_id)
            ->first();

        if (!$quotation) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['Sales quotation not found']
            ], 404);
        }

        // Check if quotation can be edited (based on status)
        if ($quotation->status != 1) { // Assuming 1 is active/editable status
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['This quotation cannot be edited as it is no longer in draft status']
            ], 400);
        }

        // Calculate totals
        $total = 0;
        $totalTax = 0;
        $items = [];

        foreach ($request->items as $item) {
            $qty = $item['quantity'] ?? 0;
            $rate = $item['rate'] ?? 0;
            $taxable = ($qty * $rate);
            
            // Get product for tax calculation
            $product = Product::find($item['item_id']);
            $taxPercentage = $product->tax_percentage ?? 0;
            
            // Calculate tax if VAT is enabled
            $taxAmount = 0;
            if ($request->if_vat == 1 && $taxPercentage > 0) {
                $taxAmount = $taxable * $taxPercentage / 100;
                $taxAmount = round($taxAmount, 2);
            }
            
            $amount = $taxable + $taxAmount;
            
            // For free items
            if (($item['product_type'] ?? 1) == 2) {
                $rate = 0;
                $taxable = 0;
                $taxAmount = 0;
                $amount = 0;
            }
            
            $total += $taxable;
            $totalTax += $taxAmount;
            
            $items[] = [
                'goods_out_id' => $id,
                'item_id' => $item['item_id'],
                'product_description' => $item['product_description'] ?? null,
                'product_type' => $item['product_type'] ?? 1,
                'unit' => $item['unit'] ?? 0,
                'convert_qty' => $item['convert_qty'] ?? 0,
                'quantity' => $qty,
                'rate' => $rate,
                'prodiscount' => $item['prodiscount'] ?? 0,
                'taxable' => $taxable,
                'tax_amt' => $taxAmount,
                'mrp' => $item['mrp'] ?? 0,
                'amount' => $amount,
                'van_id' => $request->van_id ?? 0,
                'user_id' => $request->user_id ?? auth()->id(),
                'customer_id' => $request->customer_id,
                'in_date' => Carbon::now()->toDateString(),
                'foc_approval' => $item['foc_approval'] ?? 0,
                'goods_out_order_detail_id' => 0,
                'store_id' => $request->store_id,
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }
        
        // Calculate discount
        $discount = $request->discount ?? 0;
        $discountType = $request->discount_type ?? 'fixed';
        
        if ($discountType == 'percentage' && $request->discount_percentage > 0) {
            $discount = ($total * $request->discount_percentage) / 100;
        }
        
        $discountedAmount = $total - $discount;
        $grandTotal = $discountedAmount + $totalTax + ($request->other_charge ?? 0) - ($request->round_off ?? 0);
        
        // Update master quotation
        $quotation->update([
            'customer_id' => $request->customer_id,
            'bill_mode' => $request->bill_mode ?? 'credit',
            'other_charge' => $request->other_charge ?? 0,
            'discount_type' => $discountType,
            'discount_percentage' => $request->discount_percentage ?? 0,
            'discounted_amount' => $discountedAmount,
            'discount' => $discount,
            'round_off' => $request->round_off ?? 0,
            'total' => $total,
            'total_tax' => $totalTax,
            'grand_total' => $grandTotal,
            'receipt' => $request->receipt ?? 0,
            'balance' => $grandTotal - ($request->receipt ?? 0),
            'order_type' => $request->order_type ?? 1,
            'if_vat' => $request->if_vat ?? 0,
            'remarks' => $request->remarks,
            'van_id' => $request->van_id ?? 0,
            'user_id' => $request->user_id ?? auth()->id(),
            'so_reference' => $request->so_reference,
            'driver_id' => $request->driver_id ?? 0,
            'schedule_date' => $request->schedule_date,
            'warehouse_id' => $request->warehouse_id,
            'integration_type' => $request->integration_type ?? 0,
            'bill_type' => $request->bill_type ?? 'quotation',
            'narration' => $request->narration,
            'currency_id' => $request->currency_id ?? 1,
            'reversal_invoice_no' => $request->reversal_invoice_no,
            'updated_at' => now()
        ]);
        
        // Delete existing details
        SalesQuotationDetail::where('goods_out_id', $id)->delete();
        
        // Insert new details
        SalesQuotationDetail::insert($items);
        
        DB::commit();
        
        // Return updated quotation with details
        $updatedQuotation = SalesQuotation::with(['detail', 'customer'])
            ->where('id', $id)
            ->first();
            
        return response()->json([
            'data' => $updatedQuotation,
            'success' => true,
            'messages' => ['Sales quotation updated successfully']
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Error: ' . $e->getMessage()]
        ], 500);
    }
}

public function getQuotationItems(Request $request, $quotationId)
{
    try {
        // Validate required parameters
        if (!$request->has('store_id')) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['store_id is required']
            ], 400);
        }

        // Find the quotation first to verify it exists
        $quotation = SalesQuotation::where('id', $quotationId)
            ->where('store_id', $request->store_id)
            ->first();

        if (!$quotation) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['Sales quotation not found']
            ], 404);
        }

        // Get quotation items with related data
        $items = SalesQuotationDetail::with([
            'product' => function($query) {
                $query->select('id', 'name', 'code', 'tax_percentage');
            },
            'productType' => function($query) {
                $query->select('id', 'name');
            },
            'unitDetail' => function($query) {
                $query->select('id', 'name');
            }
        ])
        ->where('goods_out_id', $quotationId)
        ->where('store_id', $request->store_id)
        ->orderBy('id', 'asc')
        ->get();

        // Format the response
        $formattedItems = $items->map(function($item) {
            return [
                'id' => $item->id,
                'goods_out_id' => $item->goods_out_id,
                'item_id' => $item->item_id,
                'product_name' => optional($item->product)->name,
                'product_code' => optional($item->product)->code,
                'product_description' => $item->product_description,
                'product_type_id' => $item->product_type,
                'product_type_name' => optional($item->productType)->name,
                'unit_id' => $item->unit,
                'unit_name' => optional($item->unitDetail)->name,
                'convert_qty' => $item->convert_qty,
                'quantity' => $item->quantity,
                'rate' => $item->rate,
                'amount' => $item->amount,
                'taxable' => $item->taxable,
                'tax_amt' => $item->tax_amt,
                'mrp' => $item->mrp,
                'prodiscount' => $item->prodiscount,
                'foc_approval' => $item->foc_approval,
                'status' => $item->status,
                'in_date' => $item->in_date
            ];
        });

        // Get quotation summary
        $summary = [
            'quotation_id' => $quotation->id,
            'invoice_no' => $quotation->invoice_no,
            'customer_id' => $quotation->customer_id,
            'in_date' => $quotation->in_date,
            'total_items' => $items->count(),
            'sub_total' => $quotation->total,
            'total_tax' => $quotation->total_tax,
            'discount' => $quotation->discount,
            'grand_total' => $quotation->grand_total
        ];

        return response()->json([
            'data' => [
                'summary' => $summary,
                'items' => $formattedItems
            ],
            'success' => true,
            'messages' => [],
            'count' => $items->count()
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Server error: ' . $e->getMessage()]
        ], 500);
    }
}

public function deleteQuotationItemByProduct(Request $request, $quotationId, $productId)
{
    try {
        // Validate required parameters
        if (!$request->has('store_id')) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['store_id is required']
            ], 400);
        }

        DB::beginTransaction();

        // Find the quotation item by goods_out_id and item_id (product ID)
        $item = SalesQuotationDetail::where('goods_out_id', $quotationId)
            ->where('item_id', $productId)
            ->where('store_id', $request->store_id)
            ->first();

        if (!$item) {
            return response()->json([
                'data' => [
                    'searched' => [
                        'quotation_id' => (int)$quotationId,
                        'product_id' => (int)$productId,
                        'store_id' => (int)$request->store_id
                    ]
                ],
                'success' => false,
                'messages' => ['Quotation item not found for this product']
            ], 404);
        }

        // Find the parent quotation
        $quotation = SalesQuotation::where('id', $quotationId)
            ->where('store_id', $request->store_id)
            ->first();

        if (!$quotation) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['Parent quotation not found']
            ], 404);
        }

        // Check if quotation can be edited (based on status)
        if ($quotation->status != 1) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['Cannot delete items from this quotation as it is no longer in draft status']
            ], 400);
        }

        // Store item details for response
        $deletedItemDetails = [
            'detail_id' => $item->id,
            'product_id' => $item->item_id,
            'quantity' => $item->quantity,
            'rate' => $item->rate,
            'amount' => $item->amount
        ];

        // Delete the item
        $item->delete();

        // Recalculate quotation totals
        $remainingItems = SalesQuotationDetail::where('goods_out_id', $quotationId)
            ->where('store_id', $request->store_id)
            ->get();

        $total = 0;
        $totalTax = 0;

        foreach ($remainingItems as $remainingItem) {
            $total += $remainingItem->taxable;
            $totalTax += $remainingItem->tax_amt;
        }

        // Recalculate discount
        $discount = $quotation->discount;
        $discountType = $quotation->discount_type;
        
        if ($discountType == 'percentage' && $quotation->discount_percentage > 0) {
            $discount = ($total * $quotation->discount_percentage) / 100;
        }

        $discountedAmount = $total - $discount;
        $grandTotal = $discountedAmount + $totalTax + $quotation->other_charge - $quotation->round_off;

        // Update quotation with new totals
        $quotation->update([
            'total' => $total,
            'total_tax' => $totalTax,
            'discount' => $discount,
            'discounted_amount' => $discountedAmount,
            'grand_total' => $grandTotal,
            'balance' => $grandTotal - $quotation->receipt,
            'updated_at' => now()
        ]);

        DB::commit();

        return response()->json([
            'data' => [
                'deleted_item' => $deletedItemDetails,
                'quotation' => [
                    'id' => $quotation->id,
                    'invoice_no' => $quotation->invoice_no,
                    'total' => $quotation->total,
                    'total_tax' => $quotation->total_tax,
                    'discount' => $quotation->discount,
                    'grand_total' => $quotation->grand_total,
                    'remaining_items_count' => $remainingItems->count()
                ]
            ],
            'success' => true,
            'messages' => ['Quotation item deleted successfully']
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Error: ' . $e->getMessage()]
        ], 500);
    }
}


 public function get_quotation_invoice(Request $request)
    {
        
        try {
            if($results = SalesQuotation::with('store','detail','customer','van','user')->find($request->id))
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    
}
