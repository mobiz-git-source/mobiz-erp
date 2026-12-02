<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\Country;
use App\Admin\Http\Requests\CountryRequest;
use DB;
class CountryController extends Controller
{
    //
    public function index()
    {
        try {
            $country = Country::get();
        return view('admin::country.index',['country'=>$country]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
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
