<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class Province extends Model
{
    protected $table = 'province';
    protected $fillable = ['id', 'name','country_id','status'];   // store_id: always 0 (booted)
    use HasFactory,SoftDeletes;

    // (2026-12-07) erpadmin works on Mobiz's own list (store_id 0 / NULL), never on the companies' lists
    protected static function booted(): void
    {
        static::addGlobalScope('mobiz_own', fn ($q) => $q->where(fn ($w) => $w->whereNull($q->getModel()->getTable() . '.store_id')->orWhere($q->getModel()->getTable() . '.store_id', 0)));
        static::creating(function ($m) { $m->store_id = 0; });
    }
    public static function create_province($request)
    {
        self::create($request->all());
    }
    public static function update_province($request,$province)
    {
        $province->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function country(){
        
        return $this->hasMany(Country::class,'id','country_id');
     }
}
