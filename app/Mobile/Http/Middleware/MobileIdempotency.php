<?php

namespace App\Mobile\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-11-21) Repeat protection for the app's saves. On weak signal a save can reach the server and the reply be lost:
 * the app sends it again and a second invoice / receipt is created. The app sends a key per document:
 *
 *   Idempotency-Key: <one unique id per document, e.g. a UUID made when the user taps Save; the SAME on every retry>
 *
 *   first time      -> saved as usual; the reply is kept with the key
 *   same key again  -> the ORIGINAL reply is sent back (header Idempotent-Replay: true); nothing is saved again
 *   still saving    -> 409 "already being saved" (the first attempt has not finished yet)
 *   save failed     -> the key is released, so a corrected retry goes through
 *   no key          -> as before (older app versions are not affected)
 *
 * Only the save endpoints in config('mobile.idempotent'). Sales returns keep their own guard (GoodsOutReturnApi) and are
 * not listed. Keys and replies are kept in idempotency_tokens (form_type "api:<path>").
 */
class MobileIdempotency
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->isMethod('post')) return $next($request);
        $path = trim(preg_replace('#^api/#', '', trim($request->path(), '/')), '/');
        if (!in_array($path, (array) config('mobile.idempotent', []), true)) return $next($request);
        $key = trim((string) ($request->header('Idempotency-Key') ?: $request->input('idempotency_key', '')));
        if ($key === '') return $next($request);
        if (strlen($key) > 120) {
            return response()->json(['data' => new \stdClass(), 'success' => false, 'messages' => ['Idempotency-Key is too long (max 120).']], 422);
        }
        static $ready = null;
        $ready ??= Schema::hasColumn('idempotency_tokens', 'response_body');
        if (!$ready) {
            Log::error('MobileIdempotency: idempotency_tokens.response_body is missing (run the ALTER from mobile_idempotency_v1.sql); request passed through unprotected', ['path' => $path]);
            return $next($request);
        }

        // idempotency_tokens.token is VARCHAR(36) (primary key, shared with the sales-return guard): the app's key is kept as
        // "api:" + 32 hex characters of its SHA-256, always 36 long, so no key length can break the save
        $token = 'api:' . substr(hash('sha256', $key), 0, 32);
        $user = null;
        try { $user = auth('api')->user(); } catch (\Throwable $e) { /* MobileAuthCheck reports token problems */ }
        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token' => $token, 'form_type' => 'api:' . $path,
            // both columns are NOT NULL: 0 when the request names neither (MobileAuthCheck reports a missing login)
            'store_id' => (int) ($request->input('store_id') ?? ($user->store_id ?? 0)),
            'user_id' => (int) ($user->id ?? $request->input('user_id') ?? 0),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            $row = DB::table('idempotency_tokens')->where('token', $token)->first();
            if ($row && $row->form_type !== 'api:' . $path) {
                return response()->json(['data' => new \stdClass(), 'success' => false,
                    'messages' => ['This Idempotency-Key was already used for another kind of entry. Use a new key for each document.']], 422);
            }
            if ($row && $row->response_status) {
                Log::info('MobileIdempotency: repeat answered with the original reply', ['path' => $path, 'key' => $key, 'user_id' => $row->user_id]);
                return response($row->response_body, (int) $row->response_status)
                    ->header('Content-Type', 'application/json')->header('Idempotent-Replay', 'true');
            }
            return response()->json(['data' => new \stdClass(), 'success' => false,
                'messages' => ['This entry is already being saved. Please wait a moment, then check before sending it again.']], 409);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            DB::table('idempotency_tokens')->where('token', $token)->delete();   // nothing saved: let a retry through
            throw $e;
        }

        $status = $response->getStatusCode();
        $body = (string) $response->getContent();
        $json = json_decode($body, true);
        $ok = $status >= 200 && $status < 300 && !(is_array($json) && array_key_exists('success', $json) && $json['success'] === false);
        if ($ok) {
            DB::table('idempotency_tokens')->where('token', $token)->update([
                'response_status' => $status, 'response_body' => $body, 'updated_at' => now(),
                'result_invoice_no' => is_array($json) ? mb_substr((string) ($json['data']['invoice_no'] ?? $json['invoice_no'] ?? ''), 0, 255) ?: null : null,
            ]);
        } else {
            DB::table('idempotency_tokens')->where('token', $token)->delete();   // failed: a corrected retry may go through
        }
        return $response;
    }
}
