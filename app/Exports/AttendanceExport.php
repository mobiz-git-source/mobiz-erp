<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class AttendanceExport implements FromView
{
    public $data;
    public $from;
    public $to;

    public function __construct($data, $from, $to)
    {
        $this->data = $data;
        $this->from = $from;
        $this->to = $to;
    }

    public function view(): View
    {
        return view('attendance.report_excel', [
            'data' => $this->data,
            'from' => $this->from,
            'to' => $this->to,
        ]);
    }
}
