<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class AdminConfiguration extends Model
{
    protected $table = 'admin-configuration';
    protected $fillable = ['id', 'config_code_id','config_type_id','description'];
    use HasFactory,SoftDeletes;
    public static function create_admin_configuration($request)
    {
        $company = new self;
        $company->config_type_id = $request->config_type_id;
        $company->config_code_id = $request->config_code_id;
        $company->description = $request->description;
        $company->save();
    }
    public static function update_admin_configuration($request,$company)
    {
        $company->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
      public function code(){
        
        return $this->hasMany(ConfigType::class,'id','config_type_id');
     }
       public function type(){
        
        return $this->hasMany(ConfigCode::class,'id','config_code_id');
     }
}
