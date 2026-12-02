<?php

namespace App\Services;

use App\Models\SystemSetup;

class SystemSetupService
{
    /**
     * Get system setup value by key for a store
     */
    public static function get($storeId, $key)
    {
        $setup = SystemSetup::where('store_id', $storeId)
            ->where('key', $key)
            ->first();

        if (!$setup) {
            throw new \Exception("System setup '{$key}' not found for store {$storeId}");
        }

        return self::resolveValue($setup);
    }

    /**
     * Safe get (no exception)
     */
    public static function getOptional($storeId, $key, $default = null)
    {
        $setup = SystemSetup::where('store_id', $storeId)
            ->where('key', $key)
            ->first();

        if (!$setup) {
            return $default;
        }

        return self::resolveValue($setup);
    }

    /**
     * Resolve value based on type
     */
    private static function resolveValue($setup)
    {
        switch ($setup->value_type) {
            case 'account':
                return $setup->account_id;

            case 'flag':
                return $setup->flag_value; // yes / no

            case 'number':
                return $setup->number_value;

            case 'string':
            default:
                return $setup->string_value;
        }
    }

    /**
     * Check if flag is YES
     */
    public static function isYes($storeId, $key)
    {
        return self::getOptional($storeId, $key) === 'yes';
    }

    /**
     * Check if flag is NO
     */
    public static function isNo($storeId, $key)
    {
        return self::getOptional($storeId, $key) === 'no';
    }
}