<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Mobile\Models\PaymentMethod;
use Illuminate\Support\Facades\Auth;
// use App\Mobile\Models\Token;
use App\Mobile\Models\GoodsoutPaymentMethod;
use App\Mobile\Models\GoodsOutApi;
use Illuminate\Support\Facades\DB;

class PaymentApiController extends Controller
{
    public function paymentMethod(Request $request)
{
   
    $request->validate([
        'name' => 'required|string|max:255',
        'type' => 'required|in:cash,card,QR',
    ]);

    $paymentMethod = PaymentMethod::create([
        'name' => $request->name,
        'type' => $request->type,
        'store_id' => $request->store_id,
        'user_id' => $request->user_id,
       
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Payment method created successfully.',
        'data' => $paymentMethod
    ], 201);
}
public function storeGoodsOutPayment(Request $request)
{
    $request->validate([
        'customer_id'      => 'required|integer',
        'goods_out_id'     => 'required|integer',
        'payments'         => 'required|array',
        'payments.*.payment_method_id' => 'required|integer',
        'payments.*.amount'            => 'required|numeric',
        'tax_amount'       => 'required|numeric',
        'receipt_amount'   => 'nullable|numeric',
        'grand_total'      => 'required|numeric',
        'round_off'        => 'nullable|numeric',
        'store_id'         => 'required|integer',
        'user_id'          => 'required|integer',
        'cash_register_master_id' =>'required|integer',
        'casg_registers_id' =>'required|integer'
    ]);

    DB::beginTransaction();

    try {
 $goodsOut = GoodsOutApi::findOrFail($request->goods_out_id);       
  foreach ($request->payments as $payment) {
            GoodsoutPaymentMethod::create([
                'goods_out_id'      => $request->goods_out_id,
                'payment_method_id' => $payment['payment_method_id'],
                'amount'            => $payment['amount'],
               'in_date'           => $goodsOut->in_date,
                'store_id'          => $request->store_id,
                'user_id'           => $request->user_id,
                'customer_id'      => $request->customer_id,
                'cash_drawer'       =>0,
                'cash_register_master_id' =>$request->cash_register_master_id,
                'cash_registers_id' =>$request->casg_registers_id,
            ]);
        }

        // Update the goods_out row with the financial amounts
        GoodsOutApi::where('id', $request->goods_out_id)->update([
            'total_tax'   => $request->tax_amount,
            'receipt'     => $request->receipt_amount,
            'grand_total' => $request->grand_total,
            'round_off'   => $request->round_off,
            'payment_status' =>'Paid',
            'cash_register_master_id' => $request->cash_register_master_id,
            'cash_registers_id' => $request->casg_registers_id,
            
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'data' =>$goodsOut,
            'message' => 'Payment(s) stored and GoodsOut updated successfully.'
        ]);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Error processing payments',
            'error'   => $e->getMessage(),
        ]);
    }
}


public function getTotalPaymentsByType(Request $request)
{
    $storeId = $request->query('store_id');

    if (!$storeId) {
        return response()->json([
            'success' => false,
            'message' => 'Missing required parameter: store_id',
        ], 422);
    }

    $totals = DB::table('goodsout_payment_method as gpm')
        ->join('payment_methods as pm', 'gpm.payment_method_id', '=', 'pm.id')
        ->where('gpm.store_id', $storeId)
        ->where('gpm.cash_registers_id', $request->cash_registers_id)
        ->where('gpm.cash_drawer', 0)
        ->whereNull('gpm.deleted_at')
        ->whereNull('pm.deleted_at')
        ->select(
            DB::raw('LOWER(pm.type) as type'),  // normalize to lowercase
            DB::raw('SUM(gpm.amount) as total_amount')
        )
        ->groupBy(DB::raw('LOWER(pm.type)'))  // group by lowercase version
        ->get();

    $types = ['qr', 'cash', 'card'];
    $formatted = [];

    foreach ($types as $type) {
        $match = $totals->firstWhere('type', $type);
        $formatted[strtoupper($type)] = $match ? (float) $match->total_amount : 0;
    }

    return response()->json([
        'success' => true,
        'data' => $formatted,
    ]);
}
public function getPaymentMethods(Request $request)
{
    $request->validate([
        'store_id' => 'required|integer',
    ]);

    try {
        $data = PaymentMethod::where('store_id', $request->store_id)
            ->orderBy('name', 'asc')
            ->orderBy('type', 'asc')
            ->get();

        return response()->json(['success' => true, 'data' => $data]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'error' => $e->getMessage()]);
    }
}
}
