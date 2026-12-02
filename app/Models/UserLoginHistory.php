<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class UserLoginHistory extends Model
{
    use HasFactory;
    protected $table='user_login_history';

    protected $fillable = [
        'user_id',
        'store_id',
        'login_at',
        'logout_at',
        'ip_address',
        'user_agent'
    ];

    protected $casts = [
        'login_at' => 'datetime',
        'logout_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }


   public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function store()
{
    return $this->belongsTo(Store::class, 'store_id');
}
    

    public function getSessionDuration(): ?string
{
    if (!$this->logout_at) {
        return 'Still active';
    }
    
    $diff = $this->login_at->diff($this->logout_at);
    return $diff->format('%h hours, %i minutes, %s seconds');
}
}