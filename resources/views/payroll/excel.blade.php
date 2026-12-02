<table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Type</th>
            <th>Status</th>
            <th>Supplier</th>
            <th>Department</th>
            <th>Designation</th>
            <th>Salary</th>
        </tr>
    </thead>
    <tbody>
        @foreach($payroll as $payrol)
            @php
                $salaryRow = $payrol->salary->first();
                $basic     = (float) ($salaryRow->basic_amount ?? 0);

                $allowanceTotal = $payrol->allowances->sum(function ($a) {
                    return (float) $a->amount;
                });

                $salary = $basic + $allowanceTotal;
            @endphp
            <tr>
                <td>{{ $payrol->name }}</td>
                <td>{{ $payrol->type }}</td>
                <td>{{ $payrol->status }}</td>
                <td>{{ $payrol->supplier->name ?? 'Employee' }}</td>
                <td>{{ $payrol->department->name ?? '' }}</td>
                <td>{{ $payrol->designation->name ?? '' }}</td>
                <td>{{ number_format($salary, $currencyDecimals, '.', '') }}</td>
            </tr>
        @endforeach
    </tbody>
</table>