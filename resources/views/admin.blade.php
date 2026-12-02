@extends('layouts.layout')

<link href="{{ url('admin/css/owl.carousel.min.css') }}" rel="stylesheet">
<link rel="stylesheet" href="{{ url('admin/css/owl.theme.default.min.css') }}">

<script src="{{ url('admin/js/jquery.min.js') }}"></script>
<script src="{{ url('admin/js/owl.carousel.min.js') }}"></script>

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); content and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

@php
  $barContainerMaxWidthPx = 1500;
  $barMaxWidthPx = 150;
  $graphSalesCount = count($graphSales);
  $barWidthGraphSales = $barContainerMaxWidthPx / max($graphSalesCount, 1);
  if ($barWidthGraphSales > $barMaxWidthPx) $barWidthGraphSales = $barMaxWidthPx;
  $slow_moving_items = $slow_moving_items->take(5);
  $recent_sales_store = $recent_sales_store->take(5);
@endphp

<div class="main-panel mz-panel">
  <div class="content-wrapper">
<div class="mz mz-skin">
  <div class="mz-hero"><div><h1>Previous dashboard</h1><p>The classic dashboard. The main dashboard is on Home.</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ url('dashboard') }}"><i class="mdi mdi-home-outline"></i> Main dashboard</a></div></div>
  <div class="skin-wrap">

    {{-- Sales Summary Cards --}}
    @if($storeSettings && $storeSettings->sales_summary == 'Enable' && (!isset($userDashboardSettings['sales_summary']) || $userDashboardSettings['sales_summary']))
    <div class="col-md-12 grid-margin stretch-card p-0" style="margin-bottom: 1px;">
      <div class="card" style="border: 2px solid #e6e6e6; border-radius: 12px;">
        <div class="card-body">
          <h4 class="card-title" style="font-weight: bold; color: #444;">Sales Overview</h4>
          <div class="row gx-1 gy-1">
            <div class="col-md-3">
              <div class="card card-tale">
                <div class="card-body">
                  <p class="mb-4">Sales Today </p>
                  <p class="fs-30 mb-2">{{ number_format($today_sales, $currencyDecimals ?? 2) }}</p>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card card-dark-blue">
                <div class="card-body">
                  <p class="mb-4">Sales This Week </p>
                  <p class="fs-30 mb-2">{{ number_format($thisWeek_sales, $currencyDecimals ?? 2) }}</p>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card card-light-blue">
                <div class="card-body">
                  <p class="mb-4">Sales This Month </p>
                  <p class="fs-30 mb-2">{{ number_format($thisMonth_sales, $currencyDecimals ?? 2) }}</p>
                </div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="card card-light-danger">
                <div class="card-body">
                  <p class="mb-4">Credit Amount</p>
                  <p class="fs-30 mb-2">{{ number_format($creditAmount, $currencyDecimals ?? 2) }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    @endif

    {{-- Sales Graph --}}
    @if($storeSettings && $storeSettings->salesman_wise_sales == 'Enable' && (!isset($userDashboardSettings['salesman_wise_sales']) || $userDashboardSettings['salesman_wise_sales']))
    <div class="col-md-12 grid-margin stretch-card p-0" style="margin-bottom: 1px;">
      <div class="card" style="border: 2px solid #e6e6e6; border-radius: 12px;">
        <div class="card-body">
          <h4 class="card-title" style="font-weight: bold; color: #444;">Sales</h4>
          <div class="table-responsive mb-3 mt-3" style="overflow-x: auto;">
            <table class="table table-borderless report-table" style="width: 100%;">
              <tr>
                <td colspan="100%">
                  <div style="display: flex; align-items: flex-end; gap: 1px; height: 200px; flex-wrap: nowrap; min-width: {{ $barContainerMaxWidthPx }}px;">
                    @foreach($graphSales as $index => $grap)
                    <div style="text-align: center; width: {{ $barWidthGraphSales }}px; flex-shrink: 0; min-width: 0;">
                      <div style="position: relative; height: 100%; width: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center;">
                        
                        {{-- Value above bar with formatting --}}
                        <div style="margin-bottom: 4px; font-size: 11px; color: #444; white-space: nowrap;">
                          {{ number_format($grap[1], $currencyDecimals ?? 2) }}
                        </div>

                        {{-- The bar --}}
                        <div
                          style="width: 100%;
                                 height: max({{ $grap[2] }}%, 12px);
                                 background-color: {{ ['#4A90E2','#50E3C2', '#B8E986', '#F5A623', '#D0021B', '#9013FE'][$index % 6] }};
                                 border-radius: 4px 4px 0 0;
                                 cursor: pointer;
                                 opacity: {{ $grap[2] < 1 ? 0.1 : 1 }};"
                          data-bs-toggle="tooltip"
                          data-bs-placement="top"
                          title="{{ $grap[0] }}: {{ number_format($grap[1], $currencyDecimals ?? 2) }} [{{ $grap[4] }}]">
                        </div>

                      </div>

                      {{-- Label below bar --}}
                      <div style="margin-top: 5px; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%;">
                        {{ $grap[0] }}
                      </div>
                    </div>
                    @endforeach
                  </div>
                </td>
              </tr>
            </table>
          </div>
        </div>
      </div>
    </div>
    @endif
    <!-- Cheques -->
{{-- Cheques Due in 7 Days --}}
@php
    $showChequeWidget = false; 
    
    // Check if user has a setting for this widget
    if(isset($userDashboardSettings['cheques_due_7_days'])) {
       
        $showChequeWidget = $userDashboardSettings['cheques_due_7_days'] == 1;
    }
@endphp

@if($showChequeWidget)
<div class="col-md-12 stretch-card p-0" style="margin-bottom: 1px;">
    <div class="card" style="border: 2px solid #e6e6e6; border-radius: 12px;">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title" style="font-weight: bold; color: #444; margin-bottom: 0;">
                    <i class="fas fa-money-check-alt" style="margin-right: 8px;"></i>
                    Cheques Due in Next 7 Days
                </h4>
                <!-- <div>
                    <span class="badge bg-success me-2" style="font-size: 14px; padding: 8px 12px;">
                        Inward: {{ number_format($chequesDueIn7Days->where('type', 'Receipt')->sum('amount'), 2) }}
                    </span>
                    <span class="badge bg-danger" style="font-size: 14px; padding: 8px 12px;">
                        Outward: {{ number_format($chequesDueIn7Days->where('type', 'Payment')->sum('amount'), 2) }}
                    </span>
                </div> -->
            </div>
            
            @if($chequesDueIn7Days->count() > 0)
                <div class="table-responsive">
                    <table class="table table-striped table-borderless">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Cheque No.</th>
                                <th>Cheque Date</th>
                                <th>Party Name</th>
                                <th>Reference No.</th>
                                <th class="" style="text-align:right">Inward </th>
                                <th class=""style="text-align:right" >Outward </th>
                                <th class="text-center"> Due in</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($chequesDueIn7Days as $cheque)
                                @php
                                    $daysRemaining = $cheque['days_remaining'];
                                    $badgeClass = $daysRemaining <= 1 ? 'bg-danger' : 
                                                  ($daysRemaining <= 3 ? 'bg-warning text-dark' : 'bg-success');
                                    $badgeText = $daysRemaining == 0 ? 'Today' : 
                                                ($daysRemaining == 1 ? 'Tomorrow' : $daysRemaining . ' days');
                                @endphp
                                <tr>
                                    <td>
    <span class="badge bg-transparent {{ $cheque['type'] == 'Payment' ? 'text-danger' : 'text-success' }}" style="font-weight: 1000;font-size: 16; border: none;">
        {{ $cheque['type'] }}
    </span>
</td>
                                    <td><strong>{{ $cheque['cheque_number'] }}</strong></td>
                                   <td>{{ sys_date($cheque['cheque_date']) }}</td>
                                    <td>{{ $cheque['party_name'] }}</td>
                                    <td>{{ $cheque['reference_no'] }}</td>
                                    <td class="text-end text-success" style="text-align:right;font-size: 16;">
                                        @if($cheque['type'] == 'Receipt')
                                            {{ number_format($cheque['amount'], $currencyDecimals ?? 2) }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-end text-danger" style="text-align:right;font-size: 16;">
                                        @if($cheque['type'] == 'Payment')
                                            {{ number_format($cheque['amount'], $currencyDecimals ?? 2) }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-center" >
                                        <span class="badge {{ $badgeClass }}">
                                            {{ $badgeText }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="table-info">
                                <td colspan="5" class="text-end"><strong>Total:</strong></td>
                                <td class="text-end" style="text-align:right;font-size: 16;">
                                    <strong>{{ number_format($chequesDueIn7Days->where('type', 'Receipt')->sum('amount'), $currencyDecimals ?? 2) }}</strong>
                                </td>
                                <td class="text-end" style="text-align:right;font-size: 16;">
                                    <strong>{{ number_format($chequesDueIn7Days->where('type', 'Payment')->sum('amount'), $currencyDecimals ?? 2) }}</strong>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                {{-- Summary Cards for Quick View with Inward/Outward Separation --}}
                <div class="row mt-3 gx-2">
                    <div class="col-md-4">
                        <div class="card  bg-opacity-10">
                            <div class="card-body p-3">
                                <h6 class="card-subtitle mb-2 text-muted">Due Tomorrow</h6>
                                <div class="d-flex justify-content-between">
                                    <span class="text-success">Inward:</span>
                                    <span class="text-end">{{ number_format($chequesDueIn7Days->where('days_remaining', 1)->where('type', 'Receipt')->sum('amount'), $currencyDecimals ?? 2) }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-danger">Outward:</span>
                                    <span class="text-end">{{ number_format($chequesDueIn7Days->where('days_remaining', 1)->where('type', 'Payment')->sum('amount'), $currencyDecimals ?? 2) }}</span>
                                </div>
                                <hr class="my-1">
                                
                                <small class="text-muted">
                                    {{ $chequesDueIn7Days->where('days_remaining', 1)->count() }} total cheques
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card bg-opacity-10">
                            <div class="card-body p-3">
                                <h6 class="card-subtitle mb-2 text-muted">Due in 2-3 Days</h6>
                                <div class="d-flex justify-content-between">
                                    <span class="text-success">Inward:</span>
                                    <span class="text-end">{{ number_format($chequesDueIn7Days->filter(function($c) { 
                                        return $c['days_remaining'] >= 2 && $c['days_remaining'] <= 3; 
                                    })->where('type', 'Receipt')->sum('amount'), $currencyDecimals ?? 2) }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-danger">Outward:</span>
                                    <span class="text-end">{{ number_format($chequesDueIn7Days->filter(function($c) { 
                                        return $c['days_remaining'] >= 2 && $c['days_remaining'] <= 3; 
                                    })->where('type', 'Payment')->sum('amount'), $currencyDecimals ?? 2) }}</span>
                                </div>
                                <hr class="my-1">
                              
                                <small class="text-muted">
                                    {{ $chequesDueIn7Days->filter(function($c) { 
                                        return $c['days_remaining'] >= 2 && $c['days_remaining'] <= 3; 
                                    })->count() }} total cheques
                                </small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card  bg-opacity-10">
                            <div class="card-body p-3">
                                <h6 class="card-subtitle mb-2 text-muted">Due in 4-7 Days</h6>
                                <div class="d-flex justify-content-between">
                                    <span class="text-success">Inward:</span>
                                    <span class="text-end">{{ number_format($chequesDueIn7Days->filter(function($c) { 
                                        return $c['days_remaining'] >= 4 && $c['days_remaining'] <= 7; 
                                    })->where('type', 'Receipt')->sum('amount'), $currencyDecimals ?? 2) }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-danger">Outward:</span>
                                    <span class="text-end">{{ number_format($chequesDueIn7Days->filter(function($c) { 
                                        return $c['days_remaining'] >= 4 && $c['days_remaining'] <= 7; 
                                    })->where('type', 'Payment')->sum('amount'), $currencyDecimals ?? 2) }}</span>
                                </div>
                                <hr class="my-1">
                            
                                <small class="text-muted">
                                    {{ $chequesDueIn7Days->filter(function($c) { 
                                        return $c['days_remaining'] >= 4 && $c['days_remaining'] <= 7; 
                                    })->count() }} total cheques
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Grand Summary Row --}}
                <!-- <div class="row mt-3">
                    <div class="col-12">
                        <div class="card bg-primary bg-opacity-10">
                            <div class="card-body p-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <h6 class="fw-bold">Total Inward (Receipts)</h6>
                                        <h5 class="text-success">{{ number_format($chequesDueIn7Days->where('type', 'Receipt')->sum('amount'), 2) }}</h5>
                                    </div>
                                    <div class="col-md-4">
                                        <h6 class="fw-bold">Total Outward (Payments)</h6>
                                        <h5 class="text-danger">{{ number_format($chequesDueIn7Days->where('type', 'Payment')->sum('amount'), 2) }}</h5>
                                    </div>
                                    <div class="col-md-4">
                                        <h6 class="fw-bold">Net Position</h6>
                                        <h5 class="{{ ($chequesDueIn7Days->where('type', 'Receipt')->sum('amount') - $chequesDueIn7Days->where('type', 'Payment')->sum('amount')) >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ number_format($chequesDueIn7Days->where('type', 'Receipt')->sum('amount') - $chequesDueIn7Days->where('type', 'Payment')->sum('amount'), 2) }}
                                        </h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> -->
            @else
                <div class="alert alert-success mb-0">
                    <i class="fas fa-check-circle"></i> No cheques are due in the next 7 days.
                </div>
            @endif
        </div>
    </div>
</div>
 @endif
<!--  -->
 @if($storeSettings && $storeSettings->slow_fast_moving_items == 'Enable')
    {{-- Fast and Slow Moving Items --}}
    <div style="display: flex; gap: 1px; margin-bottom: 1px;">
      <div class="col-md-6 stretch-card" style="padding: 0; flex: 1; margin-left: 1px;">
        <div class="card" style="border: 2px solid #e6e6e6; border-radius: 12px; height: 100%;">
          <div class="card-body">
            <p class="card-title mb-0">Fast Moving Items</p>
            <div class="table-responsive">
              <table class="table table-striped table-borderless">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th style="text-align: end; padding-right: 150px;">Sales Count</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($fast_moving_items as $item)
                    @if(!empty($item->product) && isset($item->product[0]))
                    <tr>
                      <td>{{ $item->product[0]->name }}</td>
                      <td style="text-align: end; padding-right: 150px;">
                         {{ number_format($item->sales_count ?? 0) }}
                      </td>
                    </tr>
                    @endif
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6 stretch-card" style="padding: 0; flex: 1; margin-right: 1px;">
        <div class="card" style="border: 2px solid #e6e6e6; border-radius: 12px; height: 100%;">
          <div class="card-body">
            <p class="card-title mb-0">Slow Moving Items</p>
            <div class="table-responsive">
              <table class="table table-striped table-borderless">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Last Sale Since</th>
                  </tr>
                </thead> 
                <tbody>
                  @foreach($slow_moving_items as $item)
                    @if(!empty($item->product_name))
                    <tr>
                      <td>{{ $item->product_name }}</td>
                      <td>{{ $item->days_since_last_sale }} Days</td>
                    </tr>
                    @endif
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

@endif

    {{-- Recent Sales --}}
    @if($storeSettings && $storeSettings->recent_sales == 'Enable' && (!isset($userDashboardSettings['recent_sales']) || $userDashboardSettings['recent_sales']))
    <div class="col-md-12 stretch-card p-0" style="margin-bottom: 1px;">
      <div class="card" style="border: 2px solid #e6e6e6; border-radius: 12px;">
        <div class="card-body">
          <p class="card-title mb-0">Recent Sales</p>
          <div class="table-responsive">
            <table class="table table-striped table-borderless">
              <thead>
                <tr>
                  <th>Reference</th>
                  <th>Business Partner</th>
                  <th>User</th>
                  <th style="text-align: end; padding-right: 150px;">Amount</th>
                </tr>
              </thead>
              <tbody>
                @foreach($recent_sales_store as $res)
                <tr>
                  <td>{{ $res->invoice_no }}</td>
                  <td>@foreach($res->customer as $cust){{ $cust->name }}@endforeach</td>
                  <td>@foreach($res->user as $use){{ $use->name }}@endforeach</td>
                  <td style="text-align: end; padding-right: 150px;">
                    {{ number_format($res->grand_total, $currencyDecimals ?? 2) }}
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    @endif 
{{-- Activity Group Progress --}}
@if($storeSettings && $storeSettings->show_activity_groups == 'Enable' && (!isset($userDashboardSettings['show_activity_groups']) || $userDashboardSettings['show_activity_groups']))
<div class="col-md-12 stretch-card p-0" style="margin-bottom: 1px;">
    <div class="card" style="border: 2px solid #e6e6e6; border-radius: 12px;">
        <div class="card-body">
            <p class="card-title mb-0">Activity Group Progress</p>
            <div class="table-responsive">
                <table class="table table-striped table-borderless">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Group Name</th>
                            <th style="text-align: end; padding-right: 150px;">Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($groupTaskProgress as $index => $group)
                        <tr style="cursor: pointer;" onclick='showGroupDetails(@json($group))'>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $group['group_name'] }}</td>
                            <td style="text-align: end; padding-right: 150px;">
                            <span class="badge bg-warning rounded-pill">{{ $group['activity_count'] }}</span>

                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal for Group Details --}}
<div class="modal fade" id="groupDetailsModal" tabindex="-1" aria-labelledby="groupDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="groupDetailsModalLabel">
                    Group Details: <span id="modalGroupName"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-striped table-borderless">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Customer</th>
                                <th>Trademark</th>
                                <th>Country</th>
                                <th>Class</th>
                            </tr>
                        </thead>
                        <tbody id="groupDetailsBody">
                            <!-- Dynamic content -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endif
    {{-- Display message if no widgets are visible --}}
    @php
      $visibleWidgets = 0;
      if ($storeSettings && $storeSettings->sales_summary == 'Enable' && (!isset($userDashboardSettings['sales_summary']) || $userDashboardSettings['sales_summary'])) $visibleWidgets++;
      if ($storeSettings && $storeSettings->salesman_wise_sales == 'Enable' && (!isset($userDashboardSettings['salesman_wise_sales']) || $userDashboardSettings['salesman_wise_sales'])) $visibleWidgets++;
      if ($storeSettings && $storeSettings->recent_sales == 'Enable' && (!isset($userDashboardSettings['recent_sales']) || $userDashboardSettings['recent_sales'])) $visibleWidgets++;
    @endphp

    @if($visibleWidgets == 0)
    <div class="col-md-12 stretch-card p-0" style="margin-bottom: 1px;">
      <div class="card" style="border: 2px solid #e6e6e6; border-radius: 12px;">
        <div class="card-body">
          <div class="alert alert-info">
            <h5><i class="fas fa-info-circle"></i> No Dashboard Widgets Visible</h5>
            <p>All dashboard widgets are currently disabled for your account. Please contact your administrator if you need access to dashboard features.</p>
          </div>
        </div>
      </div>
    </div>
    @endif

    <footer class="footer" style="background-color: white; padding-top: 5px; padding-bottom: 5px;">
      <div class="d-flex justify-content-center">
        <span class="text-muted text-center">
       Copyright © {{ date('Y') }} <a href="https://www.mobiz.ae" target="_blank">Mobiz Technologies LLC</a>
        </span>
      </div>
    </footer>

  </div>
</div>
</div>
</div>

<script>
  $(function () {
    $('[data-bs-toggle="tooltip"]').tooltip();
  });
</script>
<script>
    // Function to show group details in modal
    function showGroupDetails(groupData) {
        // Set modal title
        document.getElementById('modalGroupName').textContent = groupData.group_name;
        
        // Get the table body
        const tableBody = document.getElementById('groupDetailsBody');
        tableBody.innerHTML = '';
        
        // Check if activities exist
        if (groupData.activities && groupData.activities.length > 0) {
            groupData.activities.forEach((activity, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td><strong>${activity.customer || 'N/A'}</strong></td>
                    <td>${activity.trademark || 'N/A'}</td>
                    <td>${activity.country || 'N/A'}</td>
                    <td>${activity.class || 'N/A'}</td>
                   
                `;
                tableBody.appendChild(row);
            });
            
            // Add summary row
            const totalTasks = groupData.activities.reduce((sum, activity) => sum + (activity.task_count || 0), 0);
            const summaryRow = document.createElement('tr');
            summaryRow.className = 'table-info';
            summaryRow.innerHTML = `
               
            `;
            tableBody.appendChild(summaryRow);
            
        } else {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td colspan="6" class="text-center text-muted">
                    <i class="fas fa-info-circle"></i> No activities found for this group
                </td>
            `;
            tableBody.appendChild(row);
        }
        
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('groupDetailsModal'));
        modal.show();
    }
    
    // Initialize tooltips
    $(document).ready(function() {
        $('[data-bs-toggle="tooltip"]').tooltip();
        
        // Add animation to progress bars
        $('.progress-bar').each(function() {
            const width = $(this).css('width');
            $(this).css('width', '0%');
            setTimeout(() => {
                $(this).css('width', width);
            }, 100);
        });
    });
</script>


@endsection