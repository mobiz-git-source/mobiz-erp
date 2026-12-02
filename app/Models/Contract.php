<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'contracts';

    protected $fillable = [
        'party_type',
        'party_id',
        'contract_number',
        'contract_date',
        'start_date',
        'expiry_date',
        'contract_value',
        'payment_terms',
        'security_deposit',
        'responsible_person',
        'status',
        'remarks',
        'previous_contract_id',
        'store_id',
        'user_id',
    ];

    protected $casts = [
        'contract_date' => 'date',
        'start_date' => 'date',
        'expiry_date' => 'date',
        'contract_value' => 'decimal:2',
        'security_deposit' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | Security Cheques
    |--------------------------------------------------------------------------
    */

    public function securityCheques()
    {
        return $this->hasMany(
            SecurityCheque::class,
            'contract_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Amendments
    |--------------------------------------------------------------------------
    */

    public function amendments()
    {
        return $this->hasMany(
            ContractAmendment::class,
            'contract_id'
        )->latest();
    }

    /*
    |--------------------------------------------------------------------------
    | Attachments
    |--------------------------------------------------------------------------
    */

    public function attachments()
    {
        return $this->hasMany(
            ContractAttachment::class,
            'contract_id'
        )->latest();
    }

    /*
    |--------------------------------------------------------------------------
    | User
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Responsible Person
    |--------------------------------------------------------------------------
    */

    public function responsiblePerson()
    {
        return $this->belongsTo(
            User::class,
            'responsible_person'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Previous Contract
    |--------------------------------------------------------------------------
    */

    public function previousContract()
    {
        return $this->belongsTo(
            Contract::class,
            'previous_contract_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Renewed Contract
    |--------------------------------------------------------------------------
    */

    public function renewedContract()
    {
        return $this->hasOne(
            Contract::class,
            'previous_contract_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Customer
    |--------------------------------------------------------------------------
    */

    public function customer()
    {
        return $this->belongsTo(
            Customer::class,
            'party_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Supplier
    |--------------------------------------------------------------------------
    */

    public function supplier()
    {
        return $this->belongsTo(
            Supplier::class,
            'party_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Display Party Name
    |--------------------------------------------------------------------------
    */

    public function getPartyNameAttribute()
    {
        if ($this->party_type === 'Customer') {

            return optional(
                Customer::find($this->party_id)
            )->name ?? '-';
        }

        if ($this->party_type === 'Supplier') {

            return optional(
                Supplier::find($this->party_id)
            )->name ?? '-';
        }

        return '-';
    }

    /*
    |--------------------------------------------------------------------------
    | Effective Status
    |--------------------------------------------------------------------------
    */

    public function getEffectiveStatusAttribute()
    {
        /*
        |--------------------------------------------------------------------------
        | Do not automatically change Draft / Renewed / Terminated.
        |--------------------------------------------------------------------------
        */

        if (in_array($this->status, [
            'Draft',
            'Renewed',
            'Terminated',
        ])) {
            return $this->status;
        }

        if (!$this->expiry_date) {
            return $this->status;
        }

        $today = now()->startOfDay();

        /*
        |--------------------------------------------------------------------------
        | Expired
        |--------------------------------------------------------------------------
        */

        if ($this->expiry_date->lt($today)) {
            return 'Expired';
        }

        /*
        |--------------------------------------------------------------------------
        | Expiring
        |--------------------------------------------------------------------------
        |
        | Change 30 to your required number of days.
        |
        */

        if (
            $this->expiry_date->lte(
                $today->copy()->addDays(30)
            )
        ) {
            return 'Expiring';
        }

        return 'Active';
    }




}