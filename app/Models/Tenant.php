<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Tenant extends Model
{
    use HasFactory,SoftDeletes;

    protected $table='tenant';

      protected $dateFormat = 'Y-m-d';
    protected $fillable = ['id','name','description','nationlity','mobile_number','altranative_number','email','address','tenant_type','trade_license_number','id_type','id_number','id_validity','sponsar_name','sponsar_id_type','sponsar_id_number','sponsar_id_validity','remarks','status','store_id','user_id'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function($tenant){
            $tenant->tenant_id=self::generateTenantId();
        });
    }

    private static function generateTenantId()
    {
        $prefix='T'.Carbon::now()->format('ym');

        $last=self::where('tenant_id','like',$prefix.'%')
            ->orderBy('tenant_id','desc')
            ->first();

        $serial=1;

        if($last){
            $serial=(int)substr($last->tenant_id,-4)+1;
        }

        return $prefix.str_pad($serial,4,'0',STR_PAD_LEFT);
    }

    public function detail()
    {
        return $this->hasMany(TenantDetail::class,'tenant_id');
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