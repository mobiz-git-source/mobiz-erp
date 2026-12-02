<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomerTemplateExport implements FromArray, WithHeadings, WithStyles
{
    /**
     * A sample row to make the expected format obvious to the user.
     * They should delete/replace it before uploading.
     */
    public function array(): array
    {
        return [
            ['Sample Customer LLC', 'Office 12, Business Bay, Dubai', '971501234567', 'United Arab Emirates'],
        ];
    }

    public function headings(): array
    {
        return ['Name', 'Address', 'Contact', 'Country'];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
