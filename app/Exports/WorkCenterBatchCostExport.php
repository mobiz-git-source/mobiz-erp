<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class WorkCenterBatchCostExport implements FromArray, WithHeadings, ShouldAutoSize
{
    protected $rows;

    public function __construct(array $rows)
    {
        // Rows should be an array of associative arrays (keys are used for order)
        $this->rows = $rows;
    }

    public function array(): array
    {
        // Convert associative arrays to indexed rows matching headings
        $result = [];
        foreach ($this->rows as $r) {
            $result[] = [
                $r['Employee Name'] ?? '',
                $r['Production'] ?? '',
                $r['Work Center'] ?? '',
                $r['Batch'] ?? '',
                $r['Direct Labour Hour Rate/Batch'] ?? '',
                $r['Direct Labour Hours/batch'] ?? '',
                $r['Direct Labour Cost/batch'] ?? '',
            ];
        }
        return $result;
    }

    public function headings(): array
    {
        return [
            'Employee Name',
            'Production',
            'Work Center',
            'Batch',
            'Direct Labour Hour Rate/Batch',
            'Direct Labour Hours/Batch',
            'Direct Labour Cost/Batch',
        ];
    }
}
