<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class ValidateDateYear
{
    public function handle(Request $request, Closure $next)
    {
        $errors = [];

        foreach ($request->all() as $key => $value) {

            if (str_contains($key, 'date') && !empty($value)) {

                try {
                    $date = Carbon::parse($value);
                    $year = $date->year;

                    // Only block years below 2000
                    if ($year < 2000) {
                        $errors[$key] = "Year must be 2000 or greater.";
                    }

                } catch (\Exception $e) {
                    $errors[$key] = "Invalid date format.";
                }
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return $next($request);
    }
}