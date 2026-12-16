<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_super_admin',
        'is_shop_admin',
        'is_staff',
        'store_id',
        'rol_id',
        'designation_id',
        'department_id',
        'production_store',
        'gl_id',
        'commission_type',
        'commission_percentage',
        'app_rol_id',
        'user_type'
    ];
    

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
         public function role()
{
    return $this->belongsTo(Rol::class, 'rol_id');
}
    public function scopeSales($query)
    {
         return $query->where('rol_id',2);
    }
    /**
     * (2026-12-08) The people a sales-order filter lists: anyone of the company who has saved a sales order, has a
     * salesman role in the app (an app role named like "sales"), or the web Sales role. Was the web Sales role only
     * (rol_id 2), which most sales executives don't have: they use the app.
     */
    public function scopeSalesPeople($query)
    {
        $sid = (int) Auth::user()->store_id;
        return $query->where('users.store_id', $sid)->where(function ($w) use ($sid) {
            $w->whereIn('users.id', fn ($q) => $q->select('user_id')->from('goods_out_order')->where('store_id', $sid)->whereNotNull('user_id'))
              ->orWhereIn('users.app_rol_id', fn ($q) => $q->select('id')->from('app_user_rol')->where('name', 'like', '%sale%'))
              ->orWhere('users.rol_id', 2)
              // (2026-12-16) app users are salesmen by program now (no app role): given the Salesman dashboard
              ->orWhereIn('users.id', self::salesmanDashboardUsers());
        });
    }

    /** (2026-12-16) ids of the users given the app's Salesman dashboard program (subquery) */
    public static function salesmanDashboardUsers(): \Closure
    {
        return fn ($q) => $q->select('ui.user_id')->from('app_user_icons as ui')->join('app_icons as ai', 'ai.id', '=', 'ui.app_icons_id')
            ->where('ai.url', \App\Services\AppAccess::SALESMAN_DASHBOARD)->whereNull('ai.deleted_at');
    }

    public function scopeSalesExecutive($query)
    {
        return $query->where('app_rol_id', 5)->orWhere('app_rol_id', 2)->orWhereIn('id', self::salesmanDashboardUsers());
    }
    public function rol(){
        
        return $this->hasMany(Rol::class,'id','rol_id');
     }

     public static function create_user($request)
     {
        $request['store_id']=Auth::user()->store_id;
        // (2026-12-09) a company without the mobile app has web users only
        if (!\App\Support\StoreApp::allowed()) { $request['user_type'] = 'web'; }
       
         if ($request->user_type == 'web') {

        // Web User Only
        $request['app_rol_id'] = null;

        if ($request->rol_id == 1) {
            $request['is_shop_admin'] = 1;
            $request['is_staff'] = 0;
        } else {
            $request['is_shop_admin'] = 0;
            $request['is_staff'] = 1;
        }

    } elseif ($request->user_type == 'app') {

        // App User Only
        $request['rol_id'] = 0;
        $request['is_shop_admin'] = 0;
        $request['is_staff'] = 0;

    } elseif ($request->user_type == 'both') {

        // Web + App User
        if ($request->rol_id == 1) {
            $request['is_shop_admin'] = 1;
            $request['is_staff'] = 0;
        } else {
            $request['is_shop_admin'] = 0;
            $request['is_staff'] = 1;
        }
    }
        $request['password']=Hash::make($request->password);
        if($request->production_store){

        }
        else{
            $request['production_store']=null;
        }

        if($request->gl_id)
        {
            $request['gl_id']=$request->gl_id;
        }
        else{
            $request['gl_id']=null;
        }

        // ✅ CONFIRMED FIX (2026-08-02): the edit/create forms let an admin
        // type a human-friendly percentage (e.g. "1" for 1%, "2.5" for
        // 2.5%), but SalescommissionController stores/uses this as a
        // decimal fraction (0.01, 0.025) to multiply directly against
        // collection totals. Converts here so both forms can stay
        // human-friendly without the controller needing to know about the
        // conversion at all.
        if ($request->filled('commission_percentage')) {
            $request['commission_percentage'] = floatval($request->commission_percentage) / 100;
        } else {
            $request['commission_percentage'] = 0.01; // 1% default, matches the migration's fallback
        }
        
      return    self::create($request->all());
     }
     public static function update_user($request,$user)
     { 
         $request['store_id']=Auth::user()->store_id;
        // (2026-12-09) a company without the mobile app has web users only
        if (!\App\Support\StoreApp::allowed()) { $request['user_type'] = 'web'; }
           if ($request->user_type == 'web') {

        $request['app_rol_id'] = null;

        if ($request->rol_id == 1) {
            $request['is_shop_admin'] = 1;
            $request['is_staff'] = 0;
        } else {
            $request['is_shop_admin'] = 0;
            $request['is_staff'] = 1;
        }

    } elseif ($request->user_type == 'app') {

        $request['rol_id'] = 0;
        $request['is_shop_admin'] = 0;
        $request['is_staff'] = 0;

    } elseif ($request->user_type == 'both') {

        if ($request->rol_id == 1) {
            $request['is_shop_admin'] = 1;
            $request['is_staff'] = 0;
        } else {
            $request['is_shop_admin'] = 0;
            $request['is_staff'] = 1;
        }
    }

        if($request->production_store){

        }
        else{
            $request['production_store']=null;
        }

        if($request->gl_id)
        {
            $request['gl_id']=$request->gl_id;
        }
        else{
            $request['gl_id']=null;
        }

        // ✅ CONFIRMED FIX (2026-08-02): same conversion as create_user() --
        // see that comment for why.
        if ($request->filled('commission_percentage')) {
            $request['commission_percentage'] = floatval($request->commission_percentage) / 100;
        }
        // $request['password']=Hash::make($request->password);
         $user->update($request->all());
     }
     public function scopeSale($query)
     {
          return $query->where('rol_id',2);
     }
 public function scopeSaleManandExecutive($query)
{
    return $query->where(function ($q) {
        $q->whereIn('app_rol_id', [2, 4, 5])->orWhereIn('id', self::salesmanDashboardUsers());   // (2026-12-16)
    });
}

// public function scopeSaleManandExecutive($query)
// {
//     return $query->whereHas('role', function ($q) {
//         $q->where('is_sales', 1);
         
//     });
// }
     public function scopeDriver($query)
     {
          return $query->where('rol_id',4);
     }
     public function monthlyData()
     {
         return $this->hasMany(MonthlyData::class, 'executive_id');
     }

     // In User model
public function notifications()
{
    return $this->hasMany(Notification::class);
}

public function unreadNotifications()
{
    return $this->notifications()->where('is_read', false);
}

public function markAllNotificationsAsRead()
{
    return $this->notifications()->where('is_read', false)->update([
        'is_read' => true,
        'read_at' => now()
    ]);
}

public function isManager()
{
    return $this->role && (
        $this->role->is_admin == 1 ||
        $this->role->is_operations_manager == 1 ||
        $this->role->is_operations_executive == 1 ||
        $this->role->is_marketing_manager == 1 ||
        $this->role->is_accounts == 1
    );
}
public function branches()
{
    return $this->belongsToMany(
        Branch::class,
        'user_branch_links',
        'user_id',
        'branch_id'
    );
}
public function settings()
{
    return $this->hasOne(StoreSettings::class,'store_id');
}

public function payroll()
{
    return $this->hasOne(Payroll::class, 'salesman_id', 'id');
}

 public function scopeStoreUsers($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}
