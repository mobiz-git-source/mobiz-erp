<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class VatSummaryExport implements FromArray, WithHeadings
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function array(): array
    {
        return [
            ['Box 1','Taxable Sales',$this->data['outputTaxable']],
            ['Box 3','Output VAT',$this->data['outputVat']],
            ['Box 9','Taxable Purchases',$this->data['inputTaxable']],
            ['Box 10','Input VAT',$this->data['inputVat']],
            ['Box 14','Net VAT',$this->data['netVat']],
        ];
    }

    public function headings(): array
    {
        return ['Box','Description','Amount'];
    }
}