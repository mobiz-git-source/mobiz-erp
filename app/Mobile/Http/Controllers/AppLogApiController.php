<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mobile\Support\AppLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * (2026-12-10) POST api/app-log {events: [{kind, method, path, query, status, ms, message, network, happened_at}],
 * user_id, store_id, app_version, device}: the app sends the calls that failed on the phone (no network, timeout,
 * error status, a call sent with store_id=null ...), so an empty screen can be traced (ERP: App connection log).
 * Open without a valid login too (an expired login is one of the things to see); then the row says so.
 */
class AppLogApiController extends Controller
{
    public function store(Request $request)
    {
        $user = null;
        try { $user = Auth::guard('api')->user(); } catch (\Throwable $e) {}
        $events = $request->input('events');
        if (!is_array($events)) return response()->json(['success' => false], 422);

        $n = 0;
        foreach (array_slice($events, 0, 50) as $e) {
            if (!is_array($e)) continue;
            AppLog::record([
                'source' => 'app',
                'store_id' => $user->store_id ?? $request->input('store_id'),
                'user_id' => $user->id ?? $request->input('user_id'),
                'app_version' => $request->header('app-version') ?? $request->input('app_version'),
                'device' => $request->input('device'),
                'network' => $e['network'] ?? $request->input('network'),
                'kind' => $e['kind'] ?? 'other',
                'method' => $e['method'] ?? null,
                'path' => $e['path'] ?? null,
                'query' => $e['query'] ?? null,
                'status' => $e['status'] ?? null,
                'ms' => $e['ms'] ?? null,
                'message' => ($user ? '' : '(not logged in) ') . ($e['message'] ?? ''),
                'happened_at' => $e['happened_at'] ?? null,
            ], false);
            $n++;
        }
        return response()->json(['success' => true, 'saved' => $n]);
    }
}
