<?php

namespace App\Exports;

use App\Models\Payroll;
use App\Models\Currancy;

use Maatwebsite\Excel\Concerns\FromCollection;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
class PayrollExport implements FromView
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function view(): View
    {
         $payroll = Payroll::with(['salary', 'allowances', 'supplier', 'department', 'designation'])
            ->where('store_id', auth()->user()->store_id)
            ->whereNull('deleted_at')          // match the index() query behaviour
            ->orderBy('name', 'asc')           // same ordering as the on-screen list
            ->get();
    $currencyDecimals = Currancy::Store()
            ->where('is_default', 1)
            ->whereNull('deleted_at')
            ->value('no_of_decimals') ?? 2;

        return view('payroll.excel', [
            'payroll' => $payroll,
             'currencyDecimals' => $currencyDecimals,
        ]);
    }
}
