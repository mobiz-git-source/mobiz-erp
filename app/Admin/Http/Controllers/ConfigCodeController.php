<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\ConfigType;
use App\Admin\Models\ConfigCode;
use App\Admin\Http\Requests\ConfigCodeRequest;
use DB;

class ConfigCodeController extends Controller
{
    //
  
    public function index()
    {
        try {
            $confiq = ConfigCode::with('type')->get();
        return view('admin::config-code.index',['config_code'=>$confiq]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }

    public function create() 
    {
        try {
            $configType=ConfigType::get();
        return view('admin::config-code.create',['configType'=>$configType]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function store(ConfigCodeRequest $request)
    {
        try {
        DB::transaction(function () use ($request) {
        ConfigCode::create_config_code($request);
        }); 
        return back();   
    } catch (\Exception $e) {
        return $e->getMessage();
      }     
    
    }
    public function edit(ConfigCode $config_code) 
    {

        try {
               $configType=ConfigType::get();
            return view('admin::config-code.edit', [
                'config' => $config_code,
                'configType'=>$configType
            ]);
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
    public function update(ConfigCodeRequest $request,ConfigCode $config_code) {
   
        try {
           
            DB::transaction(function () use ($request,$config_code) {
                ConfigCode::update_config_code($request,$config_code);
        }); 
       return redirect()->route('admin.config-code.index')->with('success','Config Code updated successfully');
    } catch (\Exception $e) {
        return $e->getMessage();
      }    
    }  
    public function destroy(ConfigCode $config_code) 
    {
    
        try {
            DB::transaction(function () use ($config_code) {
            $config_code->delete();
        }); 
            return redirect()->route('admin.config-code.index')->with('success','Config Code deleted successfully');
        } catch (\Exception $e) {
            return $e->getMessage();
          }
      
    }
}
