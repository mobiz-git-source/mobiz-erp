<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Category extends Model
{
    protected $table = 'category';
    protected $fillable = ['id', 'name','cat_image','store_id','status'];
    use HasFactory,SoftDeletes;
   public static function create_category($request, $image)
{
    $request['cat_image'] = $image;
    $request['store_id'] = Auth::user()->store_id;
    return self::create($request->all());  // ✅ ADD 'return'
}
    public static function update_category($request,$category)
    {
        $request['store_id']=Auth::user()->store_id;
        $category->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
