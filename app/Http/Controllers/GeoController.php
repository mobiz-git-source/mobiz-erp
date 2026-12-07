<?php

namespace App\Http\Controllers;

use App\Support\GeoLists;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * (2026-12-07) Countries with their emirates / provinces (the company's own lists) on one page; the separate
 * Province page is gone (its old addresses open this page). Country create / edit / delete stay as they were.
 */
class GeoController extends Controller
{
    private function sid(): int { return (int) Auth::user()->store_id; }

    public function index(Request $request)
    {
        return view('country.index', ['countries' => GeoLists::countries($this->sid()), 'open' => $request->get('open')]);
    }

    public function addProvince(Request $request, $country)
    {
        $err = GeoLists::addProvince($this->sid(), (int) $country, (string) $request->input('name'), Auth::id());
        return redirect()->route('country.index', ['open' => (int) $country])->with($err ? 'error' : 'success', $err ?: 'Added.');
    }

    public function renameProvince(Request $request, $id)
    {
        $err = GeoLists::renameProvince($this->sid(), (int) $id, (string) $request->input('name'), $request->boolean('status') ? 1 : 0);
        return redirect()->route('country.index', ['open' => $this->countryOf((int) $id)])->with($err ? 'error' : 'success', $err ?: 'Saved.');
    }

    public function deleteProvince($id)
    {
        $open = $this->countryOf((int) $id);
        $err = GeoLists::deleteProvince($this->sid(), (int) $id);
        return redirect()->route('country.index', ['open' => $open])->with($err ? 'error' : 'success', $err ?: 'Deleted.');
    }

    private function countryOf(int $id): int
    {
        return (int) \Illuminate\Support\Facades\DB::table('province')->where('id', $id)->value('country_id');
    }

    /** the old Province pages */
    public function legacyProvince()
    {
        session()->reflash();
        return redirect()->route('country.index');
    }
}
