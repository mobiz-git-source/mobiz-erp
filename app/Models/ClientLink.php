<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** (2026-12-05) a client's status page link (/client/{token}): their trademarks, jobs and shared documents, no login */
class ClientLink extends Model
{
    protected $table = 'client_links';
    protected $fillable = ['store_id', 'customer_id', 'token', 'active', 'views', 'last_viewed_at', 'created_by'];
    protected $casts = ['active' => 'boolean', 'last_viewed_at' => 'datetime'];

    public function customer() { return $this->belongsTo(Customer::class, 'customer_id'); }

    public static function forCustomer(int $storeId, int $customerId, ?int $userId = null): self
    {
        return static::firstOrCreate(['store_id' => $storeId, 'customer_id' => $customerId],
            ['token' => Str::random(40), 'active' => true, 'created_by' => $userId]);
    }

    public function url(): string { return url('client/' . $this->token); }
}
