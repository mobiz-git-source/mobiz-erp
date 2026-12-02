<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\ConfigType;
use App\Admin\Http\Requests\ConfiqTypeRequest;
use DB;

class ConfigTypeController extends Controller
{
    //
  
    public function index()
    {
        try {
            $confiq = ConfigType::get();
        return view('admin::config-type.index',['config_type'=>$confiq]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }

    public function create() 
    {
        try {
        return view('admin::config-type.create');
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function store(ConfiqTypeRequest $request)
    {
        try {
        DB::transaction(function () use ($request) {
        ConfigType::create_confiq_type($request);
        }); 
        return back();   
    } catch (\Exception $e) {
        return $e->getMessage();
      }     
    
    }
    public function edit(ConfigType $config_type) 
    {

        try {
            return view('admin::config-type.edit', [
                'config_type' => $config_type
            ]);
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
    public function update(ConfiqTypeRequest $request,ConfigType $config_type) {
   
        try {
           
            DB::transaction(function () use ($request,$config_type) {
                ConfigType::update_confiq_type($request,$config_type);
        }); 
       return redirect()->route('admin.config-type.index')->with('success','Config Type updated successfully');
    } catch (\Exception $e) {
        return $e->getMessage();
      }    
    }  
    public function destroy(ConfigType $config_type) 
    {
    
        try {
            DB::transaction(function () use ($config_type) {
            $config_type->delete();
        }); 
            return redirect()->route('admin.config-type.index')->with('success','Config Type deleted successfully');
        } catch (\Exception $e) {
            return $e->getMessage();
          }
      
    }
}
