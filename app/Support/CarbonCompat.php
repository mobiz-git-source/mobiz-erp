<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonImmutable;

/**
 * (2026-11-18) Date differences that give the same answer on Carbon 2 (Laravel 10, today) and Carbon 3 (Laravel 11+).
 *
 * Carbon 3 changed diffInDays() & co: the result is now a FLOAT and SIGNED by default ($b earlier than $a = negative).
 * Carbon 2 returned a whole number, positive unless false was passed. The ERP (payroll days, attendance hours,
 * gratuity years, ageing) was written for Carbon 2, so it calls these instead:
 *   $a->c2DiffInDays($b)          whole days, never negative   (= Carbon 2 diffInDays($b))
 *   $a->c2DiffInDays($b, false)   whole days, negative when $b is earlier
 * Same for Years, Months, Weeks, Weekdays, Hours, Minutes, Seconds.
 */
class CarbonCompat
{
    public const UNITS = ['Years', 'Months', 'Weeks', 'Weekdays', 'Days', 'Hours', 'Minutes', 'Seconds'];

    public static function register(): void
    {
        foreach (self::UNITS as $unit) {
            $fn = function ($date = null, bool $absolute = true) use ($unit) {
                $v = (int) $this->{'diffIn' . $unit}($date, false);   // signed, cut to a whole number (as Carbon 2)
                return $absolute ? abs($v) : $v;
            };
            Carbon::macro('c2DiffIn' . $unit, $fn);
            CarbonImmutable::macro('c2DiffIn' . $unit, $fn);
        }
    }
}
