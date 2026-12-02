<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** (2026-11-24) Rentbiz Cheque & Cash Requests: next Sl.No and the landlord, per company. */
class RentRequestSetting extends Model
{
    protected $table = 'rent_request_settings';

    protected $fillable = ['store_id', 'next_serial', 'next_contract_no', 'landlord_name', 'landlord_address', 'updated_by'];
}
