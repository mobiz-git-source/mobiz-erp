<?php

namespace App\Exports;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\FromCollection;
use Illuminate\Support\Facades\Auth;
class SupplierExport implements FromQuery, WithHeadings
{
    public function query()
    {
        return Supplier::query()
            ->select([
                // 'suppliers.Code AS Customer Code',
                'suppliers.Name AS Name',
                'suppliers.address AS Address',
                'suppliers.contact_number AS Contact',
                'suppliers.email AS Email',
                'suppliers.trn AS TRN',
                'suppliers.payment_terms AS Payment Terms',
                'suppliers.credit_limit AS Credit Limit',
                'suppliers.credit_days AS Credit Days',
                // 'routes.name AS Route',
                'province.name AS Province',
                // 'suppliers.is_customer AS Customer',
                // 'suppliers.is_supplier AS Supplier',
            ])
            ->leftJoin('routes', function ($join) {
                $join->on('suppliers.store_id', '=', 'routes.store_id')
                     ->on('suppliers.route_id', '=', 'routes.id');
            })
            ->leftJoin('province', 'suppliers.province_id', '=', 'province.id')
            ->where('suppliers.store_id', Auth::user()->store_id)
            ->orderBy('suppliers.name');
    }

    public function headings(): array
    {
        return [
            // 'Customer Code',
            'Name',
            'Address',
            'Contact',
            'Email',
            'TRN',
            'Payment Terms',
            'Credit Limit',
            'Credit Days',
            // 'Route',
            'Province',
            // 'Customer',
            // 'Supplier',
        ];
    }
}