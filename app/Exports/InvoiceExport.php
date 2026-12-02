<?php

namespace App\Exports;

use App\Models\InvoiceTallyIntegration;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Facades\Auth;

class InvoiceExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return InvoiceTallyIntegration::with('customer')
            ->where('store_id', Auth::user()->store_id)
            ->orderBy('id', 'DESC')
            ->get();
    }

    /**
    * @var InvoiceTallyIntegration $invoice
    */
   public function map($invoice): array
{
    return [
        $invoice->invoice_date,
        $invoice->invoice_no,
        $invoice->customer ? $invoice->customer->name : 'N/A',
        $invoice->customer ? $invoice->customer->contact_number : 'N/A',
        $invoice->dr,
        $invoice->cr,
        $invoice->created_at->format('Y-m-d H:i:s'),
    ];
}

    public function headings(): array
    {
        return [
            'Invoice Date',
            'Invoice Number',
            'Customer Name',
            'Customer Phone',
            'DR Amount',
            'CR Amount',
            'Created At',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row (headings) as bold
            1 => ['font' => ['bold' => true]],
        ];
    }
}