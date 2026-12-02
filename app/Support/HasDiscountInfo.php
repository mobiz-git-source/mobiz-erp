<?php

namespace App\Support;

/**
 * (2026-11-20) Adds "discount_info" to a document's JSON (the mobile app replies), worked out by App\Support\Discount,
 * the same rule the web pages and prints use:
 *   "discount_info": {"type": "percent", "percent": 10, "amount": 25.38, "text": "10% = 25.38", "label": "Discount (10%)"}
 *   "discount_info": {"type": "amount", "percent": null, "amount": 25.38, "text": "25.38", "label": "Discount"}
 *   "discount_info": {"type": null, "percent": null, "amount": 0, "text": "", "label": "Discount"}      (no discount)
 * null when the reply did not load the discount columns (short lists).
 */
trait HasDiscountInfo
{
    public function initializeHasDiscountInfo(): void
    {
        if (!in_array('discount_info', $this->appends, true)) {
            $this->appends[] = 'discount_info';
        }
    }

    public function getDiscountInfoAttribute(): ?array
    {
        if (!array_key_exists('discount', $this->attributes)) {
            return null;
        }
        $dec = !empty($this->attributes['store_id'])
            ? \App\Mobile\Services\LineDiscountAllocatorapi::decimalsFor((int) $this->attributes['store_id']) : 2;
        return Discount::of($this, null, $dec);
    }
}
