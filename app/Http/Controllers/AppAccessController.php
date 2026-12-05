<?php

namespace App\Http\Controllers;

use App\Services\AppAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-06) App access: which app icons each app user gets, like the web menu access. A user left on "role default"
 * keeps what their app role shows; ticking icons for a user makes that list exactly theirs (add or take away icons,
 * and choose the screen an added icon shows on).
 */
class AppAccessController extends Controller
{
    private function sid(): int { return (int) Auth::user()->store_id; }

    private function appUsers()
    {
        return DB::table('users as u')->leftJoin('app_user_rol as r', 'r.id', '=', 'u.app_rol_id')
            ->where('u.store_id', $this->sid())->whereIn('u.user_type', ['app', 'both'])
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('users', 'deleted_at'), fn ($q) => $q->whereNull('u.deleted_at'))
            ->orderBy('u.name')->get(['u.id', 'u.name', 'u.email', 'u.app_rol_id', 'r.name as role']);
    }

    public function index(Request $request)
    {
        if (!AppAccess::ready()) return view('app-access.index', ['ready' => false]);
        $users = $this->appUsers();
        $custom = DB::table('app_user_icons')->where('store_id', $this->sid())->groupBy('user_id')->selectRaw('user_id, COUNT(*) n')->pluck('n', 'user_id');
        $sel = $users->firstWhere('id', (int) $request->user) ?? null;
        $data = ['ready' => true, 'users' => $users, 'custom' => $custom, 'sel' => $sel, 'company' => AppAccess::companyIcons($this->sid()),
            'companyName' => (string) DB::table('store')->where('id', $this->sid())->value('name')];
        if ($sel) {
            $data['access'] = AppAccess::forUser((object) ['id' => $sel->id, 'store_id' => $this->sid(), 'app_rol_id' => $sel->app_rol_id]);
            $on = [];
            foreach ($data['access']['icons'] as $screen => $list) foreach ($list as $i) $on[$i->id] ??= $screen;
            $data['on'] = $on;
            $data['others'] = $users->filter(fn ($u) => $u->id !== $sel->id && isset($custom[$u->id]))->values();
        }
        return view('app-access.index', $data);
    }

    public function save(Request $request, $userId)
    {
        $u = $this->appUsers()->firstWhere('id', (int) $userId) ?? abort(404);
        $company = AppAccess::companyIcons($this->sid());
        $rows = [];
        foreach ((array) $request->input('icons', []) as $iconId => $screen) {
            if (!isset($company[(int) $iconId])) continue;
            $rows[] = ['store_id' => $this->sid(), 'user_id' => $u->id, 'app_icons_id' => (int) $iconId,
                'show_on' => in_array($screen, AppAccess::SCREENS, true) ? $screen : $company[(int) $iconId]->screen,
                'updated_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now()];
        }
        if (!$rows) return back()->with('error', 'Tick at least one program, or use "Clear list".');
        DB::transaction(function () use ($u, $rows) {
            DB::table('app_user_icons')->where('user_id', $u->id)->delete();
            DB::table('app_user_icons')->insert($rows);
        });
        return redirect()->route('app-access', ['user' => $u->id])->with('success', $u->name . ': ' . count($rows) . ' icon(s) saved. They show in the app at the next start (or after logging in again).');
    }

    public function reset($userId)
    {
        $u = $this->appUsers()->firstWhere('id', (int) $userId) ?? abort(404);
        DB::table('app_user_icons')->where('user_id', $u->id)->delete();
        return redirect()->route('app-access', ['user' => $u->id])->with('success', $u->name . ': list removed (the old app role applies again).');
    }

    public function copy(Request $request, $userId)
    {
        $u = $this->appUsers()->firstWhere('id', (int) $userId) ?? abort(404);
        $from = $this->appUsers()->firstWhere('id', (int) $request->from) ?? abort(404);
        $rows = DB::table('app_user_icons')->where('user_id', $from->id)->get(['app_icons_id', 'show_on'])
            ->map(fn ($r) => ['store_id' => $this->sid(), 'user_id' => $u->id, 'app_icons_id' => $r->app_icons_id, 'show_on' => $r->show_on,
                'updated_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now()])->all();
        DB::transaction(function () use ($u, $rows) {
            DB::table('app_user_icons')->where('user_id', $u->id)->delete();
            if ($rows) DB::table('app_user_icons')->insert($rows);
        });
        return redirect()->route('app-access', ['user' => $u->id])->with('success', $u->name . ' now has the same icons as ' . $from->name . '.');
    }
}
