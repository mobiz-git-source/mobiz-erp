@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

{{-- ================= FIXED-WIDTH TABLE CSS ================= --}}
<style>
    /* 1. Kill the horizontal scrollbar of the responsive wrapper */
    .table-responsive {
        overflow-x: hidden !important;
    }

    /* 2. Table always fits 100% of the card */
    #value-table {
        width: 100% !important;
        min-width: 0 !important;
        table-layout: fixed;      /* columns obey the widths below */
        margin-bottom: 0;
    }

    /* 3. Every cell: one line + ellipsis (no wrapping, no scrollbar) */
    #value-table th,
    #value-table td {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        vertical-align: middle;
        padding: .5rem .35rem;
    }

    /* 4. Fixed column widths (total = 100%) */
    #value-table thead th:nth-child(1)  { width: 7%;  }   /* Return No   */
    #value-table thead th:nth-child(2)  { width: 8%;  }   /* Date        */
    #value-table thead th:nth-child(3)  { width: 12%; }   /* Name        */
    #value-table thead th:nth-child(4)  { width: 6%;  }   /* User        */
    #value-table thead th:nth-child(5)  { width: 10%;  }   /* Van         */
    #value-table thead th:nth-child(6)  { width: 7%;  }   /* Total       */
    #value-table thead th:nth-child(7)  { width: 7%;  }   /* Discount    */
    #value-table thead th:nth-child(8)  { width: 8%;  }   /* Disc. Type  */
    #value-table thead th:nth-child(9)  { width: 6%;  }   /* Vat         */
    #value-table thead th:nth-child(10) { width: 6%;  }   /* Round off   */
    #value-table thead th:nth-child(11) { width: 9%;  }   /* Grand Total */
    #value-table thead th:nth-child(12) { width: 7%;  }   /* Status      */
    #value-table thead th:nth-child(13) { width: 18%; }   /* Action      */

    /* 5. Customer name = hard fixed length */
    #value-table tbody td:nth-child(3) {
        max-width: 13vw;          /* never grows past this */
    }

    /* keep money columns right aligned */
    #value-table th.text-right,
    #value-table td.text-right { text-align: right; }

    /* 6. Compact action buttons so they can't push the table wider */
    #value-table td:last-child .btn {
        padding: .25rem .4rem;
        font-size: .7rem;
        margin: 0 1px 0 0;
        white-space: nowrap;
    }

    @media (max-width: 991px) {
        #value-table th,
        #value-table td { font-size: .7rem; padding: .4rem .25rem; }
    }
</style>
{{-- ======================================================== --}}

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Return</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{$message}}</p>
                        </div>
                    @endif

                    <p class="card-description"></p>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>Return No</th>
                                    <th>Date</th>
                                    <th>Name</th>
                                    <th>User</th>
                                    <th>Van</th>
                                    <th class="text-right">Total</th>
                                    <th class="text-right">Discount</th>
                                    <th>Disc. Type</th>
                                    <th class="text-right">Vat</th>
                                    <th class="text-right">Round off</th>
                                    <th class="text-right">Grand Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            @if(count($results))
                                @foreach($results as $key=>$res)
                                    <tr id="{{$res->id}}">
                                        <td class="name">{{$res->invoice_no}}</td>
                                        <td class="name">{{ sys_date($res->in_date) }}</td>
                                        <td class="name">
                                            @foreach($res->customer as $cust){{$cust->name}} @endforeach
                                        </td>
                                        <td class="name">
                                            @foreach($res->user as $user){{$user->name}} @endforeach
                                        </td>
                                        <td class="name">
                                            @foreach($res->van as $van){{$van->name}} @endforeach
                                        </td>
                                        <td class="name text-right">{{ number_format($res->total, $currencyDecimals ?? 2) }}</td>
                                        <td class="name text-right">{{ number_format($res->discount, $currencyDecimals ?? 2) }}</td>
                                        {{-- discount_type: 1 = Percentage (discount is a % of Total),
                                             anything else (0 / NULL) = Amount --}}
                                        <td class="name">
                                            @if((float) $res->discount == 0)
                                                -
                                            @elseif(\App\Support\Discount::isPercentType($res->discount_type))
                                                Percentage
                                            @else
                                                Amount
                                            @endif
                                        </td>
                                        <td class="name text-right">{{ number_format($res->total_tax, $currencyDecimals ?? 2) }}</td>
                                        <td class="name text-right">{{ number_format($res->round_off, $currencyDecimals ?? 2) }}</td>
                                        <td class="name text-right">{{ number_format($res->grand_total, $currencyDecimals ?? 2) }}</td>
                                        <td>
                                            <label class="badge badge-warning">Pending</label>
                                        </td>
                                        <td>
                                            <a class="btn btn-minier btn-warning btn-edit"
                                               href="sales-return/{{$res->id}}/edit">
                                                <i class="fa fa-edit"></i> Edit
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td colspan="13">Sorry, No Records found!</td></tr>
                            @endif
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function () {
        $('#value-table').DataTable({
            order: [[0, 'desc']]
        });
    });

    // Show full text on hover for any cell that got truncated with ellipsis
    $(function () {
        $('#value-table tbody tr').each(function () {
            $(this).find('td').each(function () {
                var $td = $(this);
                if (this.scrollWidth > this.clientWidth) {
                    $td.attr('title', $td.text().trim().replace(/\s+/g, ' '));
                }
            });
        });
    });
</script>
@endsection