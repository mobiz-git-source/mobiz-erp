<?php

namespace App\Imports;

use App\Models\OpeningStockExel;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Carbon\Carbon;
class OpeningStockImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $dateValue = trim($row['date']);

        if (is_numeric($dateValue)) {
            $formattedDate = Carbon::instance(Date::excelToDateTimeObject($dateValue))
                ->format('Y-m-d');
        } else {
            $formattedDate = Carbon::createFromFormat('d/M/Y', $dateValue)
                ->format('Y-m-d');
        }

        return new OpeningStockExel([
            'customer' => $row['customer'],
            'date' =>  $formattedDate, // Convert to MySQL date format
            'product' => $row['product'],
            'unit' => $row['unit'],
            'stock' => $row['stock'],
            'depositamount' => $row['depositamount'],
            'productserial' => $row['productserial'],
            'store_id' => Auth::user()->store_id,
        ]);
    }
}
