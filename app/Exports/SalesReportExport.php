<?php
// File: app/Exports/SalesReportExport.php
namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class SalesReportExport implements FromView, ShouldAutoSize
{
    protected $sales;
    protected $salesOrder;
    protected $salesReturn;
    protected $payment;
    protected $expense;
    protected $user;
    protected $fromDate;
    protected $toDate;

    public function __construct($sales, $salesOrder, $salesReturn, $payment, $expense, $user, $fromDate, $toDate)
    {
        $this->sales = $sales;
        $this->salesOrder = $salesOrder;
        $this->salesReturn = $salesReturn;
        $this->payment = $payment;
        $this->expense = $expense;
        $this->user = $user;
        $this->fromDate = $fromDate;
        $this->toDate = $toDate;
    }

    public function view(): View
    {
        return view('exports.sales_report', [
            'sales' => $this->sales,
            'salesOrder' => $this->salesOrder,
            'salesReturn' => $this->salesReturn,
            'payment' => $this->payment,
            'expense' => $this->expense,
            'user' => $this->user,
            'fromDate' => $this->fromDate,
            'toDate' => $this->toDate
        ]);
    }
}
