<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\ConfigType;
use App\Admin\Models\ConfigCode;
use App\Admin\Models\AdminConfiguration;
use App\Admin\Http\Requests\AdminConfigrationRequest;
use DB;

class AdminConfigurationController extends Controller
{
    //
  
    public function index()
    {
        try {
            $confiq = AdminConfiguration::with('type','code')->get();
        return view('admin::admin-configuration.index',['config_code'=>$confiq]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }

    public function create() 
    {
        try {
            $configType=ConfigType::get();
             $configCode=ConfigCode::get();
        return view('admin::admin-configuration.create',['configType'=>$configType,'configCode'=>$configCode]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function store(AdminConfigrationRequest $request)
    {
        try {
        DB::transaction(function () use ($request) {
        AdminConfiguration::create_admin_configuration($request);
        }); 
        return back();   
    } catch (\Exception $e) {
        return $e->getMessage();
      }     
    
    }
    public function edit(AdminConfiguration $AdminConfiguration) 
    {

        try {
             $configType=ConfigType::get();
             $configCode=ConfigCode::get();
            return view('admin::admin-configuration.edit', [
                'admin_configruation' => $AdminConfiguration,
                'configCode' => $configCode,
                'configType'=>$configType
            ]);
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
    public function update(AdminConfigrationRequest $request,AdminConfiguration $admin_configruation) {
   
        try {
           
            DB::transaction(function () use ($request,$admin_configruation) {
                AdminConfiguration::update_admin_configuration($request,$admin_configruation);
        }); 
       return redirect()->route('admin.admin-configuration.index')->with('success','Admin Configuration Code updated successfully');
    } catch (\Exception $e) {
        return $e->getMessage();
      }    
    }  
    public function destroy(AdminConfiguration $admin_configruation) 
    {
    
        try {
            DB::transaction(function () use ($admin_configruation) {
            $admin_configruation->delete();
        }); 
            return redirect()->route('admin.admin-configuration.index')->with('success','Admin Configuration deleted successfully');
        } catch (\Exception $e) {
            return $e->getMessage();
          }
      
    }
}
