<?php

namespace App\Mobile\Support;

use Illuminate\Support\Facades\Log;

/**
 * (2026-11-20) The app API's error reply. Many endpoints answered an error with the bare message text
 * (`return $e->getMessage();`): HTTP 200 with plain text, which the app cannot read (it shows
 * "type 'String' is not a subtype of type 'int' of 'index'"), and nothing was logged.
 * Now: the same shape as every other reply, success false, the message for the salesman, and the error logged.
 */
class ApiReply
{
    public static function error(\Throwable $e, int $status = 200)
    {
        $req = request();
        Log::error('API error: ' . $e->getMessage(), [
            'path' => $req ? $req->path() : null,
            'store_id' => $req ? $req->input('store_id') : null,
            'user_id' => $req ? $req->input('user_id') : null,
            'file' => $e->getFile(), 'line' => $e->getLine(),
        ]);
        // status 200 as before: the app reads success / messages, not the HTTP status
        return response()->json(['data' => new \stdClass(), 'success' => false, 'messages' => [$e->getMessage()]], $status);
    }
}
