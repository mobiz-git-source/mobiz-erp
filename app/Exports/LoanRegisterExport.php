<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Streams the same filtered Loan Register query used by the on-screen
 * report and the PDF export, so all three stay in sync.
 */
class LoanRegisterExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle, WithColumnFormatting
{
    protected Builder $query;

    public function __construct(Builder $query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'Loan No',
            'Date',
            'Borrower / Lender',
            'Loan Type',
            'Repayment Method',
            'Principal',
            'Interest',
            'Charges/Fee',
            'Total',
            'Paid',
            'Outstanding',
            'Status',
            'Next EMI Date',
            'Repayment Term',
            'Start Date',
            'End Date',
            'Narration',
        ];
    }

    public function map($loan): array
    {
        return [
            $loan->invoice_no,
            $this->day($loan->date),
            $loan->loan_type === 'Personal'
                ? ($loan->employee->name ?? '—')
                : ($loan->bank->bank_name ?? '—'),
            $loan->loan_type,
            $loan->repayment_method,
            (float) $loan->principal,
            (float) $loan->interest,
            (float) $loan->charges_fee,
            (float) $loan->total,
            (float) $loan->paid,
            (float) $loan->outstanding,
            $loan->status,
            $this->day($loan->next_emi),
            $loan->repayment_term,
            $loan->start_date ? $this->day($loan->start_date) : null,
            $loan->end_date ? $this->day($loan->end_date) : null,
            $loan->narration,
        ];
    }

    /** (2026-11-07) a date as d-M-Y text whether the model casts it or not (format() on a plain string failed) */
    private function day($value): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($value)->format('d-M-Y');
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }

    /** amount columns F..K as numbers with thousands separators */
    public function columnFormats(): array
    {
        $amount = '#,##0.00';
        return ['F' => $amount, 'G' => $amount, 'H' => $amount, 'I' => $amount, 'J' => $amount, 'K' => $amount];
    }

    public function title(): string
    {
        return 'Loan Register';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
