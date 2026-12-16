<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Mobile\Models\User;
use App\Mobile\Models\StoreSettings;
use App\Mobile\Models\UserDeviceToken;
use App\Mobile\Models\Currancy;
use App\Mobile\Models\Store;
use Carbon\Carbon;
use App\Mobile\Models\SystemSetup;
use App\Mobile\Models\Tax;
class AuthController extends Controller
{

    public function __construct()
    {
        // (2026-12-02) refresh too: an expired login can be renewed (within the refresh period) - behind auth:api it never could
        $this->middleware('auth:api', ['except' => ['login','register','refresh']]);
    }

    // public function login(Request $request)
    // {
    //     $request->validate([
    //         'email' => 'required|string|email',
    //         'password' => 'required|string',
    //     ]);
    //     $credentials = $request->only('email', 'password');

    //     $token = Auth::attempt($credentials);
    //     if (!$token) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'Unauthorized',
    //         ], 401);
    //     }

    //     $user = Auth::user();
    //     $results=StoreSettings::where('store_id',$user->store_id)->first();
    //     return response()->json([
    //             'status' => 'success',
    //             'user' => $user,
    //             'settings'=>$results,
    //             'authorisation' => [
    //                 'token' => $token,
    //                 'type' => 'bearer',
    //             ]
    //         ]);

    // }

public function login(Request $request)
{
    $request->validate([
        'email' => 'required|string|email',
        'password' => 'required|string',
        'fcm_token' => 'nullable|string', // Changed from 'token' to 'fcm_token'
        'device_id' => 'nullable|string'
    ]);

    $credentials = $request->only('email', 'password');
    
    // (2026-12-02) the app's login lifetime (config/mobile.php: 30 days), not the ERP's 60 minutes
    $guard = Auth::guard('api');
    if (method_exists($guard, 'setTTL')) $guard->setTTL(max(60, (int) config('mobile.jwt_ttl', 43200)));
    $token = Auth::attempt($credentials);
    if (!$token) {
        return response()->json([
            'status' => 'error',
            'message' => 'Unauthorized',
        ], 401);
    }

    $user = Auth::user();

// Check store access
$store = Store::find($user->store_id);

if (!$store) {
    Auth::logout();

    return response()->json([
        'status' => 'error',
        'message' => 'Store not found.'
    ], 404);
}

if ($store->allow_access === 'No') {
    Auth::logout();

    return response()->json([
        'status' => 'Subscription Alert',
        'message' => $store->description ?: ''
    ], 403);
}

// (2026-12-09) the app is only for companies that have it (erpadmin > company > Mobile app) and for users who are
// App users or Both (User > User Type). A Web user signs in on the web only.
if (!\App\Support\StoreApp::allowed((int) $user->store_id)) {
    Auth::logout();
    return response()->json([
        'status' => 'error',
        'message' => 'The mobile app is not part of your company\'s plan. Please use the web (ERP) instead.',
        'description' => 'The mobile app is not part of your company\'s plan. Please use the web (ERP) instead.',
    ], 403);
}
if (strtolower((string) ($user->user_type ?? '')) === 'web') {
    Auth::logout();
    return response()->json([
        'status' => 'error',
        'message' => 'This is a web user. Ask your admin to set the User Type to App user or Both to use the app.',
        'description' => 'This is a web user. Ask your admin to set the User Type to App user or Both to use the app.',
    ], 403);
}
// (2026-12-14) an App / Both user with no app programs (saved with none, or no list and no app role) got an empty app
if (\App\Services\AppAccess::noAccess($user)) {
    Auth::logout();
    return response()->json([
        'status' => 'error',
        'message' => \App\Services\AppAccess::NO_ACCESS_MESSAGE,
        'description' => \App\Services\AppAccess::NO_ACCESS_MESSAGE,
    ], 403);
}
    // Store multiple Firebase tokens
    if ($request->has('fcm_token') && !empty($request->fcm_token)) {
        try {
            UserDeviceToken::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'device_id' => $request->device_id
                ],
                [
                    'fcm_token' => $request->fcm_token
                ]
            );
        } catch (\Exception $e) {
            \Log::error('Error storing FCM token: ' . $e->getMessage());
        }
    }

    $results = StoreSettings::where('store_id', $user->store_id)->first();
    $defaultCurrency = Currancy::where('store_id', $user->store_id)
    ->where('is_default', 1)
    ->first();
    $systemSetup = SystemSetup::where('store_id', $user->store_id)->get();
     $defaultTax = Tax::where('store_id', $user->store_id)
        ->where('is_default', 1)
        ->select('id', 'name', 'percentage', 'description')
        ->first();
    return response()->json([
        'status' => 'success',
        'user' => $user,
        'settings' => $results,
         'system_setup' => $systemSetup,
        'currency' => [
    'id' => $defaultCurrency?->id,
    'code' => $defaultCurrency?->code,
    'currency' => $defaultCurrency?->currency,
    'country_name' => $defaultCurrency?->country_name,
    'no_of_decimals' => $defaultCurrency?->no_of_decimals,
    'minor_unit' => $defaultCurrency?->minor_unit,
],
 'tax' => [
            'id'         => $defaultTax?->id,
            'name'       => $defaultTax?->name,
            'percentage' => $defaultTax?->percentage,
            'description'=> $defaultTax?->description,
        ],
        'authorisation' => [
            'token' => $token,
            'type' => 'bearer',
        ],
        // (2026-12-06) the icons this user may use, by screen (same as GET /api/app-access)
        'app_access' => $this->appAccess($user),
    ]);
}

    /** (2026-12-06) the user's icons by screen; null if it cannot be worked out (the app then uses its role rule) */
    private function appAccess($user): ?array
    {
        try {
            $a = \App\Services\AppAccess::forUser($user);
            $screens = [];
            foreach (\App\Services\AppAccess::SCREENS as $sc) {
                $screens[$sc] = array_map(fn ($i) => ['id' => (int) $i->id, 'name' => $i->name, 'url' => $i->url, 'icon' => $i->icon, 'image' => $i->image,
                    'screen' => $sc, 'home_screen' => $i->screen], $a['icons'][$sc]);
            }
            // (2026-12-16) + allowed, as GET /api/app-access: the app checks each program against it right after login
            $all = array_merge(...array_values($screens));
            return ['custom' => $a['custom'], 'programs_only' => true, 'role_screens' => $a['screens'], 'screens' => $screens,
                'allowed' => array_values(array_unique(array_map(fn ($i) => $i['url'] ?: $i['name'], $all)))];
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function register(Request $request){
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = Auth::login($user);
        return response()->json([
            'status' => 'success',
            'message' => 'User created successfully',
            'user' => $user,
            'authorisation' => [
                'token' => $token,
                'type' => 'bearer',
            ]
        ]);
    }

    public function logout(Request $request)
    {
        if ($request->device_id) {
        UserDeviceToken::where('user_id', Auth::id())
                      ->where('device_id', $request->device_id)
                      ->delete();
    }
        Auth::logout();
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully logged out',
        ]);
    }

    public function refresh()
    {
        try {
            $guard = Auth::guard('api');
            if (method_exists($guard, 'setTTL')) $guard->setTTL(max(60, (int) config('mobile.jwt_ttl', 43200)));
            $token = Auth::refresh();                       // also accepts a login that ran out, within the refresh period
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'Please log in again.'], 401);
        }
        return response()->json([
            'status' => 'success',
            'user' => Auth::setToken($token)->user(),
            'authorisation' => [
                'token' => $token,
                'type' => 'bearer',
            ]
        ]);
    }







}
