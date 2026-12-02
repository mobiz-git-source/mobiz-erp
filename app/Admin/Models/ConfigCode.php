<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class ConfigCode extends Model
{
    protected $table = 'config_code';
    protected $fillable = ['id','config_type_id','name','description','status'];
    use HasFactory,SoftDeletes;
    public static function create_config_code($request)
    {
        $data = new self;
        $data->name = $request->name;
        $data->config_type_id = $request->config_type_id;
        $data->description = $request->description;
        $data->status = $request->status;
        $data->save();
    }
    public static function update_config_code($request,$config)
    {
        $config->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
     public function type(){
        
        return $this->hasMany(ConfigType::class,'id','config_type_id');
     }
}
