<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class Country extends Model
{
    protected $table = 'country';
    protected $fillable = ['id', 'name','status'];
    use HasFactory,SoftDeletes;

    // (2026-12-07) erpadmin works on Mobiz's own list (store_id 0 / NULL), never on the companies' lists
    protected static function booted(): void
    {
        static::addGlobalScope('mobiz_own', fn ($q) => $q->where(fn ($w) => $w->whereNull($q->getModel()->getTable() . '.store_id')->orWhere($q->getModel()->getTable() . '.store_id', 0)));
        static::creating(function ($m) { $m->store_id = 0; });
    }
    public static function create_country($request)
    {
        $country = new self;
        $country->name = $request->name;
        $country->status = $request->status;
        $country->save();
    }
    public static function update_country($request,$country)
    {
        $country->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
}
