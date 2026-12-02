<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class ConfigType extends Model
{
    protected $table = 'confiq_type';
    protected $fillable = ['id', 'name','description','status'];
    use HasFactory,SoftDeletes;
    public static function create_confiq_type($request)
    {
        $company = new self;
        $company->name = $request->name;
        $company->description = $request->description;
        $company->status = $request->status;
        $company->save();
    }
    public static function update_confiq_type($request,$company)
    {
        $company->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
}
