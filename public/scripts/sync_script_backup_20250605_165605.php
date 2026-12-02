<?php

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Bootstrap Laravel
require __DIR__ . '/../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../bootstrap/app.php';

// Handle HTTP kernel for request simulation
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Import needed classes
use App\Models\InAndOutFinal;
use App\Models\AttLog;
use App\Models\PayrollSetup;
use App\Models\Payroll;
use App\Models\PayrollSalary;
use App\Models\EmployeeMapping;
use App\Models\HolidayMaster;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

// Fake login as first user (only for testing)
Auth::login(\App\Models\User::first());

// ---- Your sync() function code below ----

try {
    InAndOutFinal::truncate();
    AttLog::query()->update(['synced' => 0]);
    DB::beginTransaction();

    $setup = PayrollSetup::where('store_id', Auth::user()->store_id)->first();

    $punchData = AttLog::select(
        'employee_mappings.employee_id',
        'employee_mappings.machine_master_id',
        'attlog.authDateTime',
        DB::raw("IF(TIME(authDateTime) < '05:00:00', DATE_SUB(DATE(authDateTime), INTERVAL 1 DAY), DATE(authDateTime)) as shift_date")
    )
        ->join('store', 'attlog.store_id', '=', 'store.id')
        ->join('employee_mappings', 'attlog.employeeID', '=', 'employee_mappings.machine_employee_id')
        ->where('attlog.synced', false)
        ->where('attlog.store_id', Auth::user()->store_id)
        ->orderBy('employee_mappings.employee_id')
        ->orderBy('authDateTime')
        ->get();

    $grouped = $punchData->groupBy(fn($item) => $item->employee_id);
    $holidayMaster = HolidayMaster::Store()->pluck('date')->toArray();
    $employeeIDs = $punchData->pluck('employee_id')->unique();

    foreach ($employeeIDs as $employeeID) {
        $payrollMaster = Payroll::find($employeeID);
        if (!$payrollMaster) continue;

        $payroll = PayrollSalary::Store()->where('payroll_id', $payrollMaster->id)->first();
        $monthlySalary = $payroll?->basic_amount ?? 0;
        $standardHours = $payroll->no_of_hours ?? 10;

        $employeePunches = $grouped[$employeeID]->sortBy('authDateTime')->values();
        $sampleDate = $employeePunches->min('authDateTime') ?? now()->format('Y-m-d');

        $month = Carbon::parse($sampleDate)->month;
        $year = Carbon::parse($sampleDate)->year;
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

        $hourSalary = $payroll ? ($monthlySalary / $daysInMonth / $standardHours) : 0;
        $otRate = ($payroll && $payroll->ot_applicable === 'Yes') ? $payroll->ot_rate : 0;

        $punches = $employeePunches->map(fn($p) => Carbon::parse($p->authDateTime))->values();
        $pairs = [];

        for ($i = 0; $i < $punches->count(); $i++) {
            $in = $punches[$i];
            $out = $punches[$i + 1] ?? null;

            if ($out && $out->diffInHours($in) <= 18) {
                $outDate = $out->copy()->format('Y-m-d');
                $pairs[] = [$in, $out, false];

                if (in_array($outDate, $holidayMaster)) {
                    $pairs[] = [$out, $out, true];
                }

                $i++;
            } else {
                $pairs[] = [$in, $in, true];
            }
        }

        $allDates = collect($pairs)->flatMap(fn($pair) => [
            $pair[0]->copy()->format('Y-m-d'),
            $pair[1]->copy()->format('Y-m-d')
        ])->unique();

        foreach ($holidayMaster as $holidayDate) {
            if (! $allDates->contains($holidayDate)) {
                $pairs[] = [Carbon::parse("$holidayDate 00:00:00"), Carbon::parse("$holidayDate 00:00:00"), true];
            }
        }

        foreach ($pairs as [$in, $out, $isDuplicate]) {
            $date = $in->copy()->format('Y-m-d');
            $dayName = Carbon::parse($date)->format('l');
            $isWeeklyHoliday = in_array($dayName, json_decode($setup->weekly_holiday ?? '[]', true));
            $isDateHoliday = in_array($date, $holidayMaster);
            $isHoliday = $isWeeklyHoliday || $isDateHoliday;

            $totalSeconds = $out->diffInSeconds($in);
            $totalMinutes = $out->diffInMinutes($in);
            $totalHoursDecimal = $totalSeconds / 3600;

            $tolerance = 10;
            $halfHourBlocks = floor($totalMinutes / 30);
            $remainder = $totalMinutes % 30;

            $finalMinutes = match (true) {
                $remainder <= $tolerance => $halfHourBlocks * 30,
                $remainder >= (30 - $tolerance) => ($halfHourBlocks + 1) * 30,
                default => $totalMinutes,
            };

            $roundedHours = $finalMinutes / 60;

            if ($isHoliday) {
                $normalHours = 0;
                $otHours = $roundedHours;
            } else {
                $normalHours = min($totalHoursDecimal, $standardHours);
                $otHours = max(0, $roundedHours - $normalHours);
            }

            $normalAmount = $hourSalary * $normalHours;
            $otAmount = $otHours * $otRate;
            $netAmount = $normalAmount + $otAmount;

            InAndOutFinal::updateOrCreate(
                ['employee_id' => $employeeID, 'date' => $date],
                [
                    'payroll_id' => $payrollMaster->id,
                    'in_time' => $in->format('H:i:s'),
                    'out_time' => $out->format('H:i:s'),
                    'shift' => 'Day',
                    'total_hours' => gmdate('H:i:s', $totalSeconds),
                    'rounded_hours' => $roundedHours,
                    'normal_hours' => $normalHours,
                    'ot_hours' => $otHours,
                    'monthly_salary' => $monthlySalary,
                    'ot_rate' => $otRate,
                    'normal_amount' => $normalAmount,
                    'ot_amount' => $otAmount,
                    'net_amount' => $netAmount,
                    'is_holiday' => $isHoliday,
                    'is_duplicate_holiday_punch' => $isDuplicate,
                    'store_id' => Auth::user()->store_id
                ]
            );
        }

        $machineEmployeeIds = EmployeeMapping::where('employee_id', $employeeID)->pluck('machine_employee_id');
        AttLog::whereIn('employeeID', $machineEmployeeIds)
            ->whereBetween(
                DB::raw("IF(TIME(authDateTime) < '05:00:00', DATE_SUB(DATE(authDateTime), INTERVAL 1 DAY), DATE(authDateTime))"),
                [
                    Carbon::create($year, $month, 1)->format('Y-m-d'),
                    Carbon::create($year, $month, $daysInMonth)->format('Y-m-d')
                ]
            )
            ->update(['synced' => true]);
    }

    DB::commit();
    echo "✅ Attendance synced successfully.";
} catch (\Exception $e) {
    DB::rollBack();
    echo "❌ Error: " . $e->getMessage();
}
