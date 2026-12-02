<?php

namespace App\Exports;

use App\Models\Customer;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\FromCollection;
use Illuminate\Support\Facades\Auth;
class CustomerExport implements FromQuery, WithHeadings
{
    public function query()
    {
        return Customer::query()
            ->select([
                // 'customers.Code AS Customer Code',
                'customers.Name AS Name',
                'customers.address AS Address',
                'customers.contact_number AS Contact',
                'customers.email AS Email',
                'customers.trn AS TRN',
                'customers.payment_terms AS Payment Terms',
                'customers.credit_limit AS Credit Limit',
                'customers.credit_days AS Credit Days',
                'routes.name AS Route',
                'province.name AS Province',
                // 'customers.is_customer AS Customer',
                // 'customers.is_supplier AS Supplier',
            ])
            ->leftJoin('routes', function ($join) {
                $join->on('customers.store_id', '=', 'routes.store_id')
                     ->on('customers.route_id', '=', 'routes.id');
            })
            ->leftJoin('province', 'customers.province_id', '=', 'province.id')
            ->where('customers.store_id', Auth::user()->store_id)
            ->orderBy('customers.name');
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
            'Route',
            'Province',
            // 'Customer',
            // 'Supplier',
        ];
    }
}