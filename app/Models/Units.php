<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Units extends Model
{
    use HasFactory,SoftDeletes;

    protected $table='bulding_units';

    protected $fillable=[
        'units_id',
        'bulding_id',
        'name',
        'unit_type',
        'description',
        'bedrooms',
        'bathroom',
        'address',
        'premise_no',
        'remarks_1',
        'remarks_2',
        'status',
        'unit_status',
        'store_id',
        'user_id'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function($unit){
            $unit->units_id=self::generateUnitsId();
        });
    }

    private static function generateUnitsId()
    {
        $prefix='U'.Carbon::now()->format('ym');

        $last=self::where('units_id','like',$prefix.'%')
            ->orderBy('units_id','desc')
            ->first();

        $serial=1;

        if($last){
            $serial=(int)substr($last->units_id,-4)+1;
        }

        return $prefix.str_pad($serial,4,'0',STR_PAD_LEFT);
    }

    public function detail()
    {
        return $this->hasMany(UnitsDetail::class,'units_id');
    }

    public function bulding()
    {
        return $this->belongsTo(Bulding::class,'bulding_id','id');
    }

    public function user()
    {
        return $this->belongsTo(User::class,'user_id','id');
    }

    public function scopeStore($query,$store_id)
    {
        return $query->where('store_id',$store_id);
    }
}