<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-10) App connection log (/app-logs): the app calls that were refused, failed or came back with nothing
 * usable, from the server and from the phones (App\Mobile\Support\AppLog, table app_logs, SQL 62).
 * A company sees its own rows; a super admin also sees rows of phones that were not logged in.
 */
class AppLogController extends Controller
{
    public const KINDS = [
        'network'        => ['No network / server not reached', 'The phone could not reach the server (no internet, Wi-Fi without internet, DNS).'],
        'timeout'        => ['Timed out', 'The server did not answer in time (weak signal or a slow page).'],
        'missing_param'  => ['Sent without store / route / van', 'The app called with store_id, route_id, van_id or user_id empty: it had lost the login details.'],
        'auth'           => ['Login refused', 'No login, an expired login, or another company\'s data.'],
        'refresh_failed' => ['Login refresh failed', 'The app could not renew its login token.'],
        'http_error'     => ['Error reply', 'The server answered with an error status.'],
        'server_error'   => ['Server error', 'The server failed on the call (5xx).'],
        'throttled'      => ['Too many calls', 'More calls in a minute than allowed (429).'],
        'old_version'    => ['App too old', 'The app version is below the minimum: every call is refused.'],
        'slow'           => ['Slow', 'The server took more than 3 seconds.'],
        'other'          => ['Other', ''],
    ];

    public function index(Request $request)
    {
        $ready = Schema::hasTable('app_logs');
        $days = in_array((int) $request->input('days', 1), [1, 3, 7, 30], true) ? (int) $request->input('days', 1) : 1;
        $f = [
            'days' => $days, 'source' => in_array($request->source, ['app', 'server'], true) ? $request->source : '',
            'kind' => array_key_exists((string) $request->kind, self::KINDS) ? $request->kind : '',
            'user_id' => (int) $request->input('user_id') ?: null, 'q' => trim((string) $request->input('q', '')),
        ];
        $summary = collect(); $rows = collect(); $byUser = collect(); $users = collect();
        if ($ready) {
            $sid = (int) Auth::user()->store_id;
            $super = (int) (Auth::user()->is_super_admin ?? 0) === 1;
            $base = fn () => DB::table('app_logs as l')->where('l.happened_at', '>=', now()->subDays($days))
                ->where(fn ($w) => $super ? $w->where('l.store_id', $sid)->orWhereNull('l.store_id') : $w->where('l.store_id', $sid))
                ->when($f['source'], fn ($q) => $q->where('l.source', $f['source']))
                ->when($f['user_id'], fn ($q) => $q->where('l.user_id', $f['user_id']))
                ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('l.path', 'like', '%' . $f['q'] . '%')->orWhere('l.message', 'like', '%' . $f['q'] . '%')));
            $summary = $base()->groupBy('l.kind')->selectRaw('l.kind, COUNT(*) n, COUNT(DISTINCT l.user_id) users, MAX(l.happened_at) last')->get()->keyBy('kind');
            $byUser = $base()->when($f['kind'], fn ($q) => $q->where('l.kind', $f['kind']))
                ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
                ->groupBy('l.user_id', 'u.name')->selectRaw('l.user_id, u.name, COUNT(*) n, MAX(l.happened_at) last, MAX(l.app_version) ver')
                ->orderByDesc('n')->limit(12)->get();
            $rows = $base()->when($f['kind'], fn ($q) => $q->where('l.kind', $f['kind']))
                ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
                ->orderByDesc('l.happened_at')->orderByDesc('l.id')->limit(300)
                ->get(['l.*', 'u.name as user_name']);
            $users = DB::table('users')->where('store_id', $sid)->whereIn('id', $base()->whereNotNull('l.user_id')->distinct()->pluck('l.user_id'))->orderBy('name')->get(['id', 'name']);
        }
        return view('app-logs.index', ['ready' => $ready, 'f' => $f, 'summary' => $summary, 'rows' => $rows, 'byUser' => $byUser, 'users' => $users, 'kinds' => self::KINDS]);
    }
}
