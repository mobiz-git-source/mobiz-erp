<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * (2026-11-17) Outgoing email (SMTP) account of a store. Each store sends from its own address.
 * The password is kept encrypted with the app key (never shown again on the settings page).
 */
class StoreMailSetting extends Model
{
    protected $table = 'store_mail_settings';

    protected $fillable = ['store_id', 'host', 'port', 'encryption', 'username', 'password', 'from_address', 'from_name', 'reply_to', 'updated_by'];

    protected $hidden = ['password'];

    public function setPasswordAttribute($value)
    {
        $this->attributes['password'] = ($value === null || $value === '') ? null : Crypt::encryptString($value);
    }

    public function plainPassword(): ?string
    {
        $v = $this->attributes['password'] ?? null;
        return $v ? Crypt::decryptString($v) : null;
    }
}
