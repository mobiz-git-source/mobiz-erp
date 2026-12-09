<?php

namespace App\Mobile\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * (2026-12-09) App notifications for the requests salesmen send from the app and the office approves on the web:
 * van stock requests, offload requests, expenses and day closes.
 *
 *  - sent from the app  -> everyone of the company who can open the web page that approves it (the same menu rule as
 *                          the web: App\Http\Middleware\MenuAccess) and has the app on a phone;
 *  - approved / rejected / cancelled on the web -> the salesman who sent it.
 *
 * Uses AppPush::notify (saved in the app's notification list + push). Never stops the action it is called from.
 */
class AppAlerts
{
    /** the web page that approves each kind of request (its menu decides who is told) */
    public const PAGES = [
        'van_request' => 'vanrequest-pending',
        'offload_request' => 'pending-offload-request',
        'expense' => 'pending-expense',
        'day_close' => 'pending-dayclose-aprovel',
    ];

    /** A salesman sent a request from the app: tell the people who approve it. */
    public static function toApprovers(string $kind, int $storeId, int $fromUserId, string $title, string $body, array $data = []): void
    {
        try {
            $page = self::PAGES[$kind] ?? null;
            if (!$page || $storeId <= 0) return;
            foreach (self::approvers($storeId, $page, $fromUserId) as $uid) {
                AppPush::notify($uid, $title, $body, $kind . '_requested', array_merge($data, ['screen' => $kind, 'role' => 'approver']));
            }
        } catch (\Throwable $e) {
            Log::error('AppAlerts: approvers not told: ' . $e->getMessage(), ['kind' => $kind, 'store' => $storeId]);
        }
    }

    /** The office decided: tell the salesman who sent it. $outcome = approved | rejected | cancelled */
    public static function toRequester(string $kind, int $userId, string $outcome, string $title, string $body, array $data = []): void
    {
        try {
            if ($userId <= 0) return;
            AppPush::notify($userId, $title, $body, $kind . '_' . $outcome, array_merge($data, ['screen' => $kind, 'role' => 'requester']));
        } catch (\Throwable $e) {
            Log::error('AppAlerts: requester not told: ' . $e->getMessage(), ['kind' => $kind, 'user' => $userId]);
        }
    }

    /** Name of a user, for the message text. */
    public static function name(int $userId): string
    {
        try {
            return (string) (DB::table('users')->where('id', $userId)->value('name') ?: 'A salesman');
        } catch (\Throwable $e) {
            return 'A salesman';
        }
    }

    /** users of the company with the app on a phone who may open $page on the web */
    private static function approvers(int $storeId, string $page, int $exceptUserId): array
    {
        $ids = DB::table('users')
            ->join('user_device_tokens as t', 't.user_id', '=', 'users.id')
            ->where('users.store_id', $storeId)
            ->whereNull('t.deleted_at')->whereNotNull('t.fcm_token')->where('t.fcm_token', '<>', '')
            ->where('users.id', '<>', $exceptUserId)
            ->distinct()->pluck('users.id')->all();
        $out = [];
        foreach ($ids as $id) {
            $u = \App\Models\User::find($id);
            if (!$u) continue;
            try {
                // only a page that is a menu item decides; a user without the menu is not told
                [$menu, , $ok] = \App\Http\Middleware\MenuAccess::decide($u, $page);
                if ($menu !== null && $ok) $out[] = (int) $id;
            } catch (\Throwable $e) { /* skip this user */ }
        }
        return $out;
    }
}
