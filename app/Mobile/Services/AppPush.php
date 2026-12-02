<?php

namespace App\Mobile\Services;

use App\Mobile\Models\AppNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-11-23) Push notifications to the mobile app (Firebase Cloud Messaging, HTTP v1).
 *
 * AppPush::notify($userId, $title, $body, $type, $data):
 *   1. saves the notification for the app's list (app_notifications, as /notifications/list shows), and
 *   2. after the reply has gone to the browser / app, sends it to every device the user is logged in on
 *      (user_device_tokens.fcm_token, saved by the app's login / update-fcm-token).
 *
 * Firebase service-account key: storage/fcm-key.json (or FCM_KEY_PATH in .env). The project id is read from the key.
 * Signs the Google access token itself (openssl), so no Google client library is needed; the token is cached 50 min.
 * Nothing here ever stops the calling action (an approval still saves when a push fails); failures go to laravel.log
 * as "AppPush: ...", and a device whose token Firebase says is gone is removed.
 */
class AppPush
{
    public static function notify(int $userId, string $title, string $body, string $type, array $data = []): void
    {
        if ($userId <= 0) return;

        $notification = null;
        try {
            if (Schema::hasTable('app_notifications')) {
                $notification = AppNotification::create([
                    'user_id' => $userId, 'title' => $title, 'body' => $body, 'type' => $type, 'data' => $data, 'is_read' => false,
                ]);
            } else {
                Log::error('AppPush: table app_notifications is missing, the notification is not in the app list', ['user_id' => $userId, 'type' => $type]);
            }
        } catch (\Throwable $e) {
            Log::error('AppPush: could not save the app notification: ' . $e->getMessage(), ['user_id' => $userId, 'type' => $type]);
        }

        $payloadData = array_merge($data, [
            'type' => $type,
            'notification_id' => $notification ? (string) $notification->id : '',
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ]);

        // send after the reply: the approver's / salesman's screen does not wait for Firebase
        app()->terminating(function () use ($userId, $title, $body, $payloadData, $notification) {
            // saved inside the caller's transaction: if that was rolled back (the invoice was not saved), send nothing
            try {
                if ($notification && !AppNotification::whereKey($notification->id)->exists()) return;
            } catch (\Throwable $e) { /* check failed: send anyway */ }
            self::send($userId, $title, $body, $payloadData);
            if ($notification) {
                try { $notification->update(['sent_at' => now()]); } catch (\Throwable $e) { /* list still shows it */ }
            }
        });
    }

    /** Send now to every device of the user. Returns how many devices accepted it. */
    public static function send(int $userId, string $title, string $body, array $data = []): int
    {
        try {
            $tokens = DB::table('user_device_tokens')->where('user_id', $userId)->whereNull('deleted_at')
                ->whereNotNull('fcm_token')->where('fcm_token', '<>', '')->pluck('fcm_token', 'id');
            if ($tokens->isEmpty()) {
                Log::info('AppPush: user has no app device registered, push skipped', ['user_id' => $userId]);
                return 0;
            }
            [$projectId, $accessToken] = self::credentials();

            // FCM data values must all be strings
            $stringData = [];
            foreach ($data as $k => $v) {
                $stringData[(string) $k] = is_scalar($v) || $v === null ? (string) $v : json_encode($v);
            }

            $sent = 0;
            foreach ($tokens as $rowId => $token) {
                $resp = Http::withToken($accessToken)->timeout(15)->post(
                    "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send",
                    ['message' => [
                        'token' => $token,
                        'notification' => ['title' => $title, 'body' => $body],
                        'data' => (object) $stringData,   // always a JSON object: an empty array would go as [] and Firebase refuses it
                        'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'approvals', 'sound' => 'default']],
                        'apns' => ['payload' => ['aps' => ['sound' => 'default', 'badge' => 1]]],
                    ]]
                );
                if ($resp->successful()) {
                    $sent++;
                    continue;
                }
                $err = (string) data_get($resp->json(), 'error.details.0.errorCode', data_get($resp->json(), 'error.status', ''));
                if (in_array($err, ['UNREGISTERED', 'NOT_FOUND'], true) || $resp->status() === 404) {
                    DB::table('user_device_tokens')->where('id', $rowId)->update(['deleted_at' => now()]);   // app removed / logged out
                    Log::info('AppPush: device token no longer valid, removed', ['user_id' => $userId, 'row' => $rowId]);
                } else {
                    Log::error('AppPush: Firebase refused the message', ['user_id' => $userId, 'status' => $resp->status(), 'body' => substr($resp->body(), 0, 500)]);
                }
            }
            return $sent;
        } catch (\Throwable $e) {
            Log::error('AppPush: not sent: ' . $e->getMessage(), ['user_id' => $userId]);
            return 0;
        }
    }

    /** [project id, OAuth access token] from the service-account key */
    private static function credentials(): array
    {
        $path = env('FCM_KEY_PATH') ?: storage_path('fcm-key.json');
        if (!is_file($path)) {
            throw new \RuntimeException("Firebase key file not found ($path). Download it from Firebase > Project settings > Service accounts.");
        }
        $key = json_decode((string) file_get_contents($path), true);
        if (empty($key['project_id']) || empty($key['client_email']) || empty($key['private_key'])) {
            throw new \RuntimeException("Firebase key file $path is not a service-account key (project_id / client_email / private_key missing).");
        }

        $token = Cache::remember('apppush:token:' . md5($key['client_email']), 3000, function () use ($key) {
            $now = time();
            $b64 = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $unsigned = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $b64(json_encode([
                'iss' => $key['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));
            if (!openssl_sign($unsigned, $sig, $key['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new \RuntimeException('Could not sign the Firebase token (private key in the key file not readable).');
            }
            $resp = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned . '.' . $b64($sig),
            ]);
            if (!$resp->successful() || !$resp->json('access_token')) {
                throw new \RuntimeException('Google refused the Firebase key: ' . substr($resp->body(), 0, 300));
            }
            return $resp->json('access_token');
        });

        return [$key['project_id'], $token];
    }
}
