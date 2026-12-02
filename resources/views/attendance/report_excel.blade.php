<table>
    <thead>
        <tr>
            <th>S.No.</th>
            <th>Name</th>
            <th>Date</th>
            <th>Shift</th>
            <th>In Time</th>
            <th>Out Time</th>
            <th>Meal Break Out</th>
            <th>Meal Break In</th>
            <th>Total Hours</th>
            <th>Rounded Hours</th>
            <th>Hours Per Day</th>
            <th>OT Hours</th>
            <th>Meal Break Excess</th>
             <th>Exception</th>
        </tr>
    </thead>
    <tbody>
        @php
            $serial = 1;
        @endphp
        @foreach ($data as $row)
            <tr>
                <td>{{ $serial++ }}</td>
                <td>{{ $row['name'] }}</td>
                <td>{{ $row['date'] }}</td>
                <td>{{ $row['shift'] }}</td>
                <td>{{ $row['in_time'] }}</td>
                <td>{{ $row['out_time'] ?? '-' }}</td>
                 <td>{{ $row['meal_break_out'] }}</td>
                <td>{{ $row['meal_break_in'] }}</td>
                <td>{{ $row['total_hours'] }}</td>
                <td>{{ $row['rounded_hours'] }}</td>
                <td>{{ $row['normal_hours'] }}</td>
                <td>{{ $row['ot_hours'] }}</td>
                <td>{{ $row['lunch_excess_minutes'] }}</td>
                 <td>{{ $row['exception'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
