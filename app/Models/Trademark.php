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
        'applicant_name',
        // (2026-12-05) trademarks rework
        'mark_type', 'logo', 'registration_no', 'registration_date', 'publication_date', 'goods_services', 'notes',
    ];

    /** (2026-12-05) the registration lifecycle in order (Expired is outside it) */
    public const LIFECYCLE = ['New', 'Filed', 'Under Examination', 'Published', 'Registered'];
    public const MARK_TYPES = ['Word', 'Logo', 'Word & logo', 'Slogan', 'Other'];
    /** years a registration lasts before renewal (UAE and GCC: 10 years) */
    public const TERM_YEARS = 10;

    protected $casts = [
        'application_date' => 'date',
        'renewal_date' => 'date',
        'registration_date' => 'date',
        'publication_date' => 'date',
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
        // (2026-12-05) in lifecycle order
        return [
            self::STATUS_NEW,
            self::STATUS_FILED,
            self::STATUS_UNDER_EXAMINATION,
            self::STATUS_PUBLISHED,
            self::STATUS_REGISTERED,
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

    /** (2026-12-05) the country's name. The table also has an old text column "country", which hides the relation
     *  when read as $t->country, so read the relation itself. */
    public function getCountryNameAttribute(): ?string
    {
        $c = $this->relationLoaded('country') ? $this->getRelation('country') : $this->country()->first();
        return $c->name ?? null;
    }

    /** (2026-12-05) status changes, newest first */
    public function statusLog()
    {
        return $this->hasMany(TrademarkStatusLog::class, 'trademark_id')->orderByDesc('id');
    }

    /** days until renewal (negative = late), null without a renewal date */
    public function getRenewalDaysAttribute(): ?int
    {
        return $this->renewal_date ? (int) now()->startOfDay()->diffInDays($this->renewal_date->copy()->startOfDay(), false) : null;
    }

    /** public URL of the mark's image */
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('uploads/trademarks/' . $this->logo) : null;
    }

    /** css class of a status pill (trademarks._style) */
    public static function statusClass(?string $status): string
    {
        return 's-' . \Illuminate\Support\Str::slug((string) ($status ?: 'New'));
    }

    /** [text, css class] for the renewal badge */
    public function getRenewalBadgeAttribute(): array
    {
        $d = $this->renewal_days;
        if ($d === null) return ['No date', 'n'];
        if ($d < 0) return [abs($d) . ' days late', 'r'];
        if ($d === 0) return ['Today', 'r'];
        if ($d <= 90) return ['in ' . $d . ' days', 'a'];
        if ($d <= 365) return ['in ' . max(1, (int) round($d / 30)) . ' months', 'g'];
        return ['in ' . round($d / 365, 1) . ' years', 'g'];
    }

    public function getInitialsAttribute(): string
    {
        return mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N}]/u', '', (string) $this->trademark), 0, 2)) ?: 'TM';
    }

    /** (2026-12-05) documents and renewal reminders */
    public function documents()
    {
        return $this->hasMany(TrademarkDocument::class, 'trademark_id')->orderByDesc('id');
    }

    public function reminders()
    {
        return $this->hasMany(TrademarkReminder::class, 'trademark_id')->orderByDesc('id');
    }
}
