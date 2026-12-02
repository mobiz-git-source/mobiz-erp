<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class Country extends Model
{
    protected $table = 'country';
    protected $fillable = ['id', 'name','status','store_id','user_id', 'description', 'iso_code',
        'time_frame', 'payment_terms','required_documents','is_default','phone_digits'];
    use HasFactory,SoftDeletes;
    public static function create_country($request)
    {
        $country = new self;
        $country->name = $request->name;
        $country->iso_code = $request->iso_code;
        $country->status = $request->status;
        $country->description = $request->description;
         $country->is_default = $request->is_default ?? 0;
          $country->phone_digits = $request->phone_digits ?? 0;
        $country->time_frame = $request->time_frame;
        $country->store_id = Auth::user()->store_id;
        $country->user_id = Auth::user()->id;
        $country->payment_terms = $request->payment_terms;
        $country->required_documents = $request->required_documents;


        $country->save();
         return $country; 
    }
    public static function update_country($request,$country)
    {
        if ($request->is_default == 1) {
        self::where('store_id', Auth::user()->store_id)
            ->where('id', '!=', $country->id)
            ->update(['is_default' => 0]);
    }
        $country->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }

       public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function qualityControls()
{
    return $this->hasMany(QualityControl::class);
}

public function customers()
{
    return $this->hasMany(Customer::class);
}
}
