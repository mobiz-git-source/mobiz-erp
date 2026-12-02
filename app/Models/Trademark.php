<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;


class Trademark extends Model
{
    use SoftDeletes;

    protected $table = 'trademarks';
    
    protected $fillable = [
        'customer_id',
        'trademark',
        'class_id',
        'status',
        'application_no',
        'application_date',
        'renewal_date',
        'user_id',
        'store_id',
        'created_at',
        'updated_at',
        'deleted_at',
        'country_id',
        'applicant_name'
    ];

    protected $casts = [
        'application_date' => 'date',
        'renewal_date' => 'date',
        'created_on' => 'datetime',
        'updated_on' => 'datetime',
        'deleted_on' => 'datetime',
    ];

    // Status constants
    const STATUS_NEW = 'New';
    const STATUS_REGISTERED = 'Registered';
    const STATUS_UNDER_EXAMINATION = 'Under Examination';
    const STATUS_PUBLISHED = 'Published';
    const STATUS_FILED = 'Filed';
    const STATUS_EXPIRED = 'Expired';

    public static function getStatuses(): array
    {
        return [
             self::STATUS_NEW,
            self::STATUS_REGISTERED,
            self::STATUS_UNDER_EXAMINATION,
            self::STATUS_PUBLISHED,
            self::STATUS_FILED,
            self::STATUS_EXPIRED,
        ];
    }
 
    // Relationship with Customer
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    // Relationship with ClassMaster
    public function classMaster(): BelongsTo
    {
        return $this->belongsTo(ClassMaster::class, 'class_id');
    }

    // Relationship with User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

      public function country()
    {
        return $this->belongsTo(Country::class, 'country_id'); // Add this relationship
    }
}