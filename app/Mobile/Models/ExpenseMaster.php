<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExpenseMaster extends Model
{
    protected $table = 'expense_master';
    protected $fillable = ['id', 'name','description','store_id'];
    use HasFactory,SoftDeletes;
    public static function create_expense($request)
    {
        self::create($request->all());
    }
    public static function update_category($request)
    {
        $category->update($request->all());
    }
   
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
}
