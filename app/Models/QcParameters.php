<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class QcParameters extends Model
{
    protected $table = 'qc_parameters';
     protected $fillable = [
        'parameter',
        'spec_expectation',
        'qc_parameter_type_id',
        'store_id',
        'user_id',

    ];
    use HasFactory,SoftDeletes;


    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }


      public function user(){

       return $this->hasMany('App\Models\User','id','user_id');
    }

    public function type()
    {
        return $this->belongsTo(QcParameterType::class, 'qc_parameter_type_id');
    }


}
