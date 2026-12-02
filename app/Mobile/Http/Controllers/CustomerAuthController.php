<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mobile\Models\CustomerSignupRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Mobile\Models\Store;

class CustomerAuthController extends Controller
{
    // -------------------------------
    // SIGNUP API
    // -------------------------------
    public function signup(Request $request)
    {
        $request->validate([
            'full_name'     => 'required|string|max:255',
            'company_name'  => 'required|string|max:255',
            'email'         => 'required|email|unique:customer_signup_requests,email',
            'mobile'        => 'required|string|unique:customer_signup_requests,mobile',
            'password'      => 'required|string|min:6'
        ]);

        $signup = CustomerSignupRequest::create([
            'full_name'     => $request->full_name,
            'company_name'  => $request->company_name,
            'email'         => $request->email,
            'mobile'        => $request->mobile,
            'password'      => Hash::make($request->password),
            'status'        => 'pending',
            'store_id'        => 15
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Signup request submitted. Wait for admin approval.',
            'data' => $signup
        ], 201);
    }

    // -------------------------------
    // LOGIN API
    // ------------------------------- 
    // public function login(Request $request)
    // {
    //     $request->validate([
    //         'email'    => 'required|email',
    //         'password' => 'required',
    //     ]);

    //     $customer = CustomerSignupRequest::where('email', $request->email)->first();

    //     if (!$customer) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid email or password'
    //         ], 401);
    //     }

    //     if (!Hash::check($request->password, $customer->password)) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid email or password'
    //         ], 401);
    //     }

    //     if ($customer->status !== 'approved') {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Account not approved yet'
    //         ], 403);
    //     }

    //     // // Optional token (if using Sanctum)
    //     // $token = $customer->createToken('customer_token')->plainTextToken;

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Login successful',
    //         'data' => $customer
    //     ]);
    // }
 public function login(Request $request)
{
    $request->validate([
        'email'    => 'required|email',
        'password' => 'required',
    ]);

    $customer = CustomerSignupRequest::where('email', $request->email)->first();

    if (!$customer || !Hash::check($request->password, $customer->password)) {
        return response()->json([
            'status' => false,
            'message' => 'Invalid email or password'
        ], 401);
    }

    if ($customer->status !== 'approved') {
        return response()->json([
            'status' => false,
            'message' => 'Account not approved yet'
        ], 403);
    }

    // Always fetch store 15, even if soft deleted
    $store = Store::withTrashed()->find(15);

    $companyName = $store
        ? ($store->invoice_company_name ?: $store->name)
        : null;

    return response()->json([
        'status' => true,
        'message' => 'Login successful',
        'data' => [
            'id' => $customer->id,
            'full_name' => $customer->full_name,
            'email' => $customer->email,
            'mobile' => $customer->mobile,
            'status' => $customer->status,
            'erp_customer_id' => $customer->erp_customer_id,
            'store_id' => 15,
            'company_name' => $companyName,
            'created_at' => $customer->created_at,
            'updated_at' => $customer->updated_at,
        ]
    ]);
}



}

