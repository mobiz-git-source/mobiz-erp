<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\Country;
use App\Admin\Http\Requests\CountryRequest;
use DB;
class CountryController extends Controller
{
    //
    /**
     * (2026-12-07) Mobiz's own countries with their emirates / provinces (store_id 0: used for the companies'
     * address on the Companies page). The companies' own lists are kept in the ERP (Settings > Countries).
     */
    public function index(Request $request)
    {
        return view('admin::country.index', ['countries' => \App\Support\GeoLists::countries(0), 'open' => $request->get('open')]);
    }

    public function addProvince(Request $request, $country)
    {
        $err = \App\Support\GeoLists::addProvince(0, (int) $country, (string) $request->input('name'));
        return redirect()->route('admin.country.index', ['open' => (int) $country])->with($err ? 'error' : 'success', $err ?: 'Added.');
    }

    public function renameProvince(Request $request, $id)
    {
        $err = \App\Support\GeoLists::renameProvince(0, (int) $id, (string) $request->input('name'), $request->boolean('status') ? 1 : 0);
        return redirect()->route('admin.country.index', ['open' => (int) DB::table('province')->where('id', (int) $id)->value('country_id')])
            ->with($err ? 'error' : 'success', $err ?: 'Saved.');
    }

    public function deleteProvince($id)
    {
        $open = (int) DB::table('province')->where('id', (int) $id)->value('country_id');
        $err = \App\Support\GeoLists::deleteProvince(0, (int) $id);
        return redirect()->route('admin.country.index', ['open' => $open])->with($err ? 'error' : 'success', $err ?: 'Deleted.');
    }

    public function create() 
    {
        try {
        return view('admin::country.create');
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function store(CountryRequest $request)
    {
        try {
        DB::transaction(function () use ($request) {
            Country::create_country($request);
        }); 
        return back();   
    } catch (\Exception $e) {
        return $e->getMessage();
      }     
    
    }
    public function edit(Country $country) 
    {
  
        try {
            return view('admin::country.edit', [
                'country' => $country
            ]);
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
    public function update(CountryRequest $request,Country $country) {
   
        try {
           
            DB::transaction(function () use ($request,$country) {
                Country::update_country($request,$country);
        }); 
       return redirect()->route('admin.country.index')->with('success','Country Type updated successfully');
    } catch (\Exception $e) {
        return $e->getMessage();
      }    
    }  
    public function destroy(Country $country) 
    {
       
        // (2026-12-07) not while it has emirates / provinces
        if (DB::table('province')->where('country_id', $country->id)->whereNull('deleted_at')->exists()) {
            return redirect()->route('admin.country.index', ['open' => $country->id])->with('error', 'Delete its emirates / provinces first.');
        }
        try {
            DB::transaction(function () use ($country) {
            $country->delete();
        }); 
            return redirect()->route('admin.country.index')->with('success','Country Type deleted successfully');
        } catch (\Exception $e) {
            return $e->getMessage();
          }
      
    }
}
