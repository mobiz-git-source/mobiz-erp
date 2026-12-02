<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class SubCategory extends Model
{
    protected $table = 'sub_categorys';
    protected $fillable = ['id', 'name','category_id','description','store_id','status'];
    use HasFactory,SoftDeletes;
    public static function create_subcategory($request)
    {
        $request['store_id']=Auth::user()->store_id;
        return self::create($request->all());
    }
    public static function update_subcategory($request,$subCategory)
    {
        $request['store_id']=Auth::user()->store_id;
        $subCategory->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function category(){
        
        return $this->hasMany(Category::class,'id','category_id');
     }
}
