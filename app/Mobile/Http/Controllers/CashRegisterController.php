<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mobile\Models\CashRegister;
use App\Mobile\Models\CashRegisterMaster;
use Illuminate\Http\Request;
use App\Mobile\Models\GoodsOutApi;
use App\Mobile\Models\Store;
use App\Mobile\Models\PaymentMethod;
use App\Mobile\Models\GoodsoutPaymentMethod;
use App\Mobile\Models\CurrencyDenomination;
use App\Mobile\Models\CloseRegisterDenominations;
class CashRegisterController extends Controller
{
        // ✅ Get Cash Register by store_id
    public function getCashRegister(Request $request)
    {
        try {
            $request->validate(['store_id' => 'required|integer']);
            $categories = CashRegisterMaster::where('store_id', $request->store_id)
                                  ->where('status', 1)
                                  ->get();
            return response()->json(['success' => true, 'data' => $categories]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error fetching categories', 'error' => $e->getMessage()]);
        }
    }
    // 1. Open Shift
    public function openShift(Request $request)
    {
        $validated = $request->validate([
            'store_id' => 'required|exists:store,id',
            'user_id' => 'required|exists:users,id',
            'register_id' => 'required|integer',
            'opening_amount' => 'required|numeric',
        ]);

        $register = CashRegister::create([
            'store_id' => $validated['store_id'],
            'user_id' => $validated['user_id'],
            'register_id' => $validated['register_id'] ?? null,
            'opening_amount' => $validated['opening_amount'],
            'opened_at' => now(),
            'status' => 'open',
        ]);

        return response()->json(['success' => true, 'data' => $register]);
    }

    // 2. Get current open shift for user
    public function currentOpenShift($userId)
    {
        $register = CashRegister::where('user_id', $userId)
            ->where('status', 'open')
            ->first();

        if (!$register) {
            return response()->json(['success' => false, 'message' => 'No open shift found.'], 404);
        }
        $cashRegisterMaster=CashRegisterMaster::find($register->register_id);
        return response()->json(['success' => true, 'data' => $register,'cashRegisterMaster'=>$cashRegisterMaster]);
    }

    // 3. Get shift by ID
    public function show($id)
    {
        $register = CashRegister::find($id);

        if (!$register) {
            return response()->json(['success' => false, 'message' => 'Shift not found.'], 404);
        }

        return response()->json(['success' => true, 'data' => $register]);
    }

    // 4. Close Shift
    public function closeShift(Request $request, $id)
    {
        $validated = $request->validate([
            'closing_amount' => 'required|numeric',
            'system_sales_cash' => 'required|numeric',
            'system_sales_card' => 'required|numeric',
            'system_sales_qr' => 'required|numeric',
            // 'total_expenses' => 'required|numeric',
            'total_refunds' => 'required|numeric',
            'difference' => 'required|numeric',
            'notes' => 'nullable|string',
            'denominations' => 'nullable|array',
            'denominations.*.value' => 'nullable|numeric',
            'denominations.*.no' => 'nullable|integer',
        ]);

        $register = CashRegister::findOrFail($id);

        $register->update([
            'closing_amount' => $validated['closing_amount'],
            'system_sales_cash' => $validated['system_sales_cash'],
            'system_sales_card' => $validated['system_sales_card'],
            'system_sales_qr' => $validated['system_sales_qr'],
            // 'total_expenses' => $validated['total_expenses'],
            'total_refunds' => $validated['total_refunds'],
            'difference' => $validated['difference'],
            'notes' => $validated['notes'] ?? null,
            'closed_at' => now(),
            'status' => 'closed',
        ]);

 // ✅ Insert denominations only if present and not empty
    if (!empty($request->denominations) && is_array($request->denominations)) {
        foreach ($request->denominations as $denomination) {
            if (!isset($denomination['value'], $denomination['no'])) {
                continue; // Skip invalid rows
            }

            $denominationValue = (float) $denomination['value'];
            $no = (int) $denomination['no'];

            CloseRegisterDenominations::create([
                'denomination_value' => $denominationValue,
                'denomination_no' => $no,
                'total' => $denominationValue * $no,
                'in_date' => $register->closed_at,
                'store_id' => $register->store_id,
                'user_id' => $register->user_id,
                'cash_register_master_id' => $register->register_id,
                'cash_registers_id' => $register->id,
            ]);
        }
    }
        return response()->json(['success' => true, 'data' => $register]);
    }


        // ---------------- PAYMENT METHOD ----------------
    public function getPaymentMethods(Request $request)
    {
        $store_id = $request->store_id;
        $methods = PaymentMethod::select('id','user_id', 'store_id', 'name', 'type')
            ->when($store_id, fn($q) => $q->where('store_id', $store_id))
            ->get();

        return response()->json($methods);
    }


     public function endShiftReport($registerId)
{
    $register = CashRegister::with('store', 'user')->find($registerId);

    if (!$register) {
        return response()->json(['success' => false, 'message' => 'Shift not found.'], 404);
    }

    // // Time range
    // $from = $register->opened_at;
    // $to = $register->closed_at ?? now();

    // Get sales data (GoodsOut)
    $goodsOut = GoodsOutApi::where('cash_registers_id', $register->id)
        // ->whereBetween('in_date', [$from, $to])
        ->where('store_id', $register->store_id)
        ->where('status', '!=', '0') // Adjust status name if needed
        ->get();

    $goodsOutIds = $goodsOut->pluck('id');

    // Payment breakdown
    $paymentData = GoodsoutPaymentMethod::whereIn('goods_out_id', $goodsOutIds)
        ->where('cash_registers_id', $register->id)
        ->groupBy('payment_method_id')
        ->selectRaw('payment_method_id, SUM(amount) as total')
        ->get();

    $paymentTotals = [
        'cash' => 0,
        'card' => 0,
        'qr' => 0,
    ];

foreach ($paymentData as $payment) {
    $method = ucfirst(strtolower($payment->payment_method_id)); // Normalizes values like 'cash', 'CASH' -> 'Cash'

    switch ($method) {
        case 'Cash':
            $paymentTotals['Cash'] += $payment->total;
            break;
        case 'Card':
            $paymentTotals['Card'] += $payment->total;
            break;
        case 'QR':
            $paymentTotals['QR'] += $payment->total;
            break;
    }
}


    // Total expenses (GoodsOut with negative values or from an expense table if any)
    $totalExpenses = $register->total_expenses ?? 0;

    // Bill and customer counts
    $numberOfBills = $goodsOut->count();
    $numberOfCustomers = $goodsOut->unique('customer_id')->count();

    // Order types
    $takeAwayAmount = $goodsOut->where('order_type', 'take_away')->sum('grand_total');
    $dineInAmount   = $goodsOut->where('order_type', 'dine_in')->sum('grand_total');
    $deliveryAmount = $goodsOut->where('order_type', 'delivery')->sum('grand_total');

    // Other totals
    $deliveryCharges = $goodsOut->sum('other_charge');
    $totalDiscounts = 0; // Add if you store discount somewhere in GoodsOut
    $totalSales = $goodsOut->sum('grand_total');

    // Cash In / Cash Out – if tracked in a separate model, fetch here. Placeholder:
    $cashIn = 0;
    $cashOut = 0;

    // Total Received
    $totalReceived = array_sum($paymentTotals);

    // Cancelled bills
    $cancelledBills = GoodsOutApi::where('cash_registers_id', $register->id)
        ->where('status', '0')
        ->count();

    return response()->json([
        'success' => true,
        'data' => [
            'shift_info' => [
                'register_id' => $register->id,
                'store' => $register->store->name ?? '',
                'user' => $register->user->name ?? '',
                'opened_at' => $register->opened_at,
                'closed_at' => $register->closed_at,
                'opening_amount' => $register->opening_amount,
                'closing_amount' => $register->closing_amount,
                'system_sales_cash' => $register->system_sales_cash,
                'system_sales_card' => $register->system_sales_card,
                'system_sales_qr' => $register->system_sales_qr,
                'total_expenses' => $register->total_expenses,
                'total_refunds' => $register->total_refunds,
                'difference' => $register->difference,
                'notes' => $register->notes,
                'status' => $register->status,
            ],
            'payment_totals' => $paymentTotals,
            'total_received' => $totalReceived,
            'received_by' => [
                'cash' => $paymentTotals['cash'],
                'card' => $paymentTotals['card'],
                'qr' => $paymentTotals['qr'],
            ],
            'bill_summary' => [
                'number_of_bills' => $numberOfBills,
                'number_of_customers' => $numberOfCustomers,
                'cancelled_bills' => $cancelledBills,
            ],
            'order_type_totals' => [
                'take_away' => $takeAwayAmount,
                'dine_in' => $dineInAmount,
                'delivery' => $deliveryAmount,
            ],
            'other_totals' => [
                'delivery_charges' => $deliveryCharges,
                'discounts' => $totalDiscounts,
                'total_sales' => $totalSales,
                'total_expense_or_purchase' => $totalExpenses,
                'cash_expense' => 0, // Add logic if needed
                'card_expense' => 0, // Add logic if needed
                'cash_in' => $cashIn,
                'cash_out' => $cashOut,
                'cash_in_hand' => ($register->closing_amount ?? 0),
                'cash_in_bank' => 0, // Add if bank transfer tracking exists
            ]
        ]
    ]);
}

        // ✅ Get Cash Register by store_id
    public function get_currency_denominations(Request $request)
    {
        try {
            $request->validate(['store_id' => 'required|integer']);
            $store=Store::find($request->store_id);
            $currencyDenomination = CurrencyDenomination::where('store_id', $request->store_id)
                                //   ->where('currency', $store->currency)
                                  ->get();
            return response()->json(['success' => true, 'data' => $currencyDenomination]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error fetching currency Denomination', 'error' => $e->getMessage()]);
        }
    }


}
