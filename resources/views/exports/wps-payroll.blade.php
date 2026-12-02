<table>
    <thead>
        <tr>
            <th>SL. No</th>
            <th>Employee Name</th>
            <th>Emirates ID</th>
            <th>Fixed Salary</th>
            <th>Variable Salary</th>
        </tr>
    </thead>
    <tbody>
        @php
            $sno = 1;
            $fixed = 0;
            $variable = 0;
        @endphp
        @foreach($details as $detail)
            <tr>
                <td>{{ $sno++ }}</td>
                <td>{{ $detail->employee_name }}</td>
                <td>{{ $detail->id_number }}</td>
                <td>{{ $detail->basic }}</td>
                <td>{{ $detail->allowance }}</td>
            </tr>
            @php
                $fixed += $detail->basic;
                $variable += $detail->allowance;
            @endphp
        @endforeach
        <tr>
            <td colspan="3">Total</td>
            <td>{{ $fixed }}</td>
            <td>{{ $variable }}</td>
        </tr>
    </tbody>
</table>
