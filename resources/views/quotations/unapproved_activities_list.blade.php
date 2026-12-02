@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Unapproved Activities</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                   

                    @if($unapprovedActivities->isEmpty())
                        <div class="alert alert-info text-center">
                            <i class="mdi mdi-information-outline" style="font-size: 24px;"></i>
                            <h5>No Unapproved Activities Found</h5>
                            <p>No pending activities found where the previous approved activity has all tasks completed.</p>
                        </div>
                        
                        
                    @else
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="unapprovedTable">
                                <thead>
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="15%">Quotation </th>
                                        <th width="15%">Job </th>
                                        <th width="15%">Customer</th>
                                        <th width="15%">Trademark</th>
                                        <th width="20%">Activity</th>
                                        <th width="15%">Last Task </th>
                                        <th width="10%">Days</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($unapprovedActivities as $index => $item)
                                        @php
                                            $days = $item['days_since_last_task'] ?? null;
                                            
                                            $badgeColor = 'warning';
                                            if ($days && $days > 7) {
                                                $badgeColor = 'danger';
                                            } elseif ($days && $days > 3) {
                                                $badgeColor = 'warning';
                                            } else {
                                                $badgeColor = 'info';
                                            }
                                        @endphp
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <span class="badge badge-primary">
                                                    {{ $item['quotation_no'] }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-secondary">
                                                    {{ $item['job_no'] }}
                                                </span>
                                            </td>
                                            <td>{{ $item['customer_name'] }}</td>
                                            <td>{{ $item['trademark_name'] }}</td>
                                            <td>
                                                <strong>{{ $item['activity_name'] }}</strong>
                                            </td>
                                            <td>{{ $item['last_task_name'] }}</td>
                                            <td class="text-center">
                                                @if($days !== null)
                                                    <span class="badge badge-{{ $badgeColor }}" style="font-size: 12px;">
                                                        {{ $days }} day(s)
                                                    </span>
                                                @else
                                                    <span class="badge badge-secondary">N/A</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                       
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
$(document).ready(function() {
    $('#unapprovedTable').DataTable({
        "order": [[7, "desc"]], // Sort by Days column
      
        "language": {
            "search": "Search:",
            "lengthMenu": "Show _MENU_ entries",
            "info": "Showing _START_ to _END_ of _TOTAL_ entries",
            "infoEmpty": "No entries found",
            "zeroRecords": "No matching records found"
        },
        "columnDefs": [
            { "orderable": true, "targets": [0,1,2,3,4,5,6,7] },
            { "className": "text-center", "targets": [0,7] }
        ]
    });
});
</script>
@endsection