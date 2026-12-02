<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use DB;
class Bulding extends Model
{
    protected $table = 'bulding';
    protected $fillable = ['id','bulding_no','ploat_no','bulding_id','name','address','description','remarks1','remarks2','status','latitude','longitute','landmark','store_id','user_id'];
    use HasFactory,SoftDeletes;
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($building) {
            $building->bulding_id = self::generateBuildingId();
        });
    }
private static function generateBuildingId()
{
    $prefix = 'B' . date('ym');

    $latestBuilding = self::where('bulding_id', 'like', $prefix . '%')
        ->orderBy('bulding_id', 'desc')
        ->first();

    $serialNumber = 1;

    if ($latestBuilding) {
        $serialNumber = intval(substr($latestBuilding->bulding_id, -4)) + 1;
    }

    return $prefix . str_pad($serialNumber, 4, '0', STR_PAD_LEFT);
}
   
    public function units()
    {
        return $this->hasMany(Units::class, 'bulding_id');
    }
    
    public function unitCount()
    {
        return $this->units()->count();
    }
   
   public static function create_data($request)
{
    $data = $request->except(['doc_type', 'doc_number', 'doc_issue_date', 'doc_expiry_date', 'document']);
    $data['store_id'] = auth()->user()->store_id;
    $data['user_id'] = auth()->id();

    $master = self::create($data);

    if ($request->has('doc_type')) {
        foreach ($request->doc_type as $key => $val) {
            if (
                !empty($request->doc_type[$key]) ||
                !empty($request->doc_number[$key]) ||
                !empty($request->doc_issue_date[$key]) ||
                !empty($request->doc_expiry_date[$key]) ||
                isset($request->document[$key])
            ) {
                $fileNewName = null;

                if (isset($request->document[$key])) {
                    $file = $request->document[$key];
                    $destinationPath = public_path('uploads/bulding');

                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0777, true);
                    }

                    $fileNewName = time() . '_' . rand(1000,9999) . '.' . $file->getClientOriginalExtension();
                    $file->move($destinationPath, $fileNewName);
                }

                $detail = new BuldingDetail();
                $detail->bulding_id = $master->id;
                $detail->document = $fileNewName;
                $detail->doc_type = $request->doc_type[$key] ?? null;
                $detail->doc_number = $request->doc_number[$key] ?? null;
                $detail->doc_issue_date = $request->doc_issue_date[$key] ?? null;
                $detail->doc_expiry_date = $request->doc_expiry_date[$key] ?? null;
                $detail->store_id = $master->store_id;
                $detail->user_id = $master->user_id;
                $detail->save();
            }
        }
    }

    return $master;
}
    public static function update_data($request,$bulding)
    {
        $bulding->update($request->all());
        DB::table('bulding_detail')->where('bulding_id', $request->id)->delete();
        $master=Bulding::find($request->id);
foreach ($request->input('doc_type') as $key => $val) {
    // Check if document exists
    if (isset($request->document[$key])) {
        $file = $request->document[$key];
        $randomId = rand(1, 99999);
        $i = 0; // Initialize $i
        $i++;
        
        $fileOriginalName = $file->getClientOriginalExtension();
        $fileNewName = $randomId . $i . time() . '.' . $fileOriginalName;
        $destinationPath = 'uploads/bulding';
        $file->move($destinationPath, $fileNewName, 'public');
             $detail = new BuldingDetail;
             $detail->bulding_id=$master->id;
            $detail->document = $fileNewName;
             $detail->doc_type=$request->input('doc_type')[$key];
             $detail->doc_number = $request->input('doc_number')[$key];
             $detail->doc_issue_date=$request->input('doc_issue_date')[$key];
             $detail->doc_expiry_date=$request->input('doc_expiry_date')[$key];
             $detail->store_id=$master->store_id;
             $detail->user_id=$master->user_id;
             $detail->save();
            }
}
            return $master;
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id);
    }
    public function detail(){
        
        return $this->hasMany(BuldingDetail::class,'bulding_id');
     }
     public function user(){
        
        return $this->hasMany(User::class,'id','user_id');
     }
    
    
}
