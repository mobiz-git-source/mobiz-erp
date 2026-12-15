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
    #value-table thead th:nth-child(3)  { width: 12%; }   /* Customer    */
    #value-table thead th:nth-child(4)  { width: 6%;  }   /* User        */
    #value-table thead th:nth-child(5)  { width: 6%;  }   /* Van         */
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
      <div class="mz-hero"><div><h1>Sales Return Report</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    <form class="form-sample" action="{{ url('van-salesreturn-report') }}" method="get">
                        {{ csrf_field() }}
                        <div class="row">

                            {{-- Return No --}}
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <input type="text" name="return_no" id="return_no" class="form-control"
                                       placeholder="Return No"
                                       value="{{ request('return_no') }}">
                            </div>

                            {{-- Van --}}
                            <div class="col-md-3 col-sm-6 col-xs-12">
                                <select class="form-control" name="van_id" id="van_id">
                                    <option value="0">Select Van</option>
                                    @foreach($van as $va)
                                        <option value="{{ $va->id }}" {{ request('van_id') == $va->id ? 'selected' : '' }}>
                                            {{ $va->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- From Date --}}
                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <input type="date" name="from_date" class="form-control"
                                       value="{{ request('from_date') }}">
                            </div>

                            {{-- To Date --}}
                            <div class="col-md-2 col-sm-6 col-xs-12">
                                <input type="date" name="to_date" class="form-control"
                                       value="{{ request('to_date') }}">
                            </div>

                            {{-- Buttons --}}
                            <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                                <div class="submitbutton">
                                    <button type="submit" class="btn btn-primary mb-2 submit">Get</button>
                                    <button type="button" class="btn btn-primary mb-2" id="myexel"
                                            onclick="exportTableToExcel('value-table', 'Sales Return Report')">
                                        <i class="fa fa-file-excel-o"></i>
                                    </button>
                                </div>
                            </div>

                        </div>
                    </form>

                    @if($message = Session::get('success'))
                        <div class="alert alert-sucess">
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
                                <th>Customer</th>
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
                            @php
                                $sumGrandTotal = 0;
                            @endphp

                            @if(count($results))
                                @foreach($results as $key=>$res)
                                    @php
                                        if($res->status != 0) {
                                            $sumGrandTotal += $res->grand_total;
                                        }
                                    @endphp
                                    <tr id="{{$res->id}}">
                                        <td class="name">{{$res->invoice_no}}</td>
                                        <td class="name">{{sys_date($res->in_date)}}</td>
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
                                        {{-- discount_type: 1 = Percentage (discount is a % of Total), anything else
                                             (0 / NULL) = Amount - same convention as GoodsOutReturnController::update()
                                             and GoodsOutReturnApi. --}}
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
                                            @if($res->status==1) <label class="badge badge-warning">Pending</label>
                                            @elseif($res->status==2)<label class="badge badge-success">Confirm</label>
                                            @elseif($res->status==0)<label class="badge badge-danger">Cancelled</label>
                                            @endif
                                        </td>
                                        <td>
                                            <a class="btn btn-minier btn-warning btn-edit"
                                               href="van-salesreturn/{{$res->id}}/view"><i class="fa fa-edit"></i></a>

                                            @if($res->status!=0)
                                                <a href="javascript:void(0)"
                                                   class="btn btn-minier btn-danger btn-cancel"
                                                   title="Cancel"
                                                   data-id="{{$res->id}}"
                                                   data-invoice="{{$res->invoice_no}}">
                                                    <i class="fa fa-ban"></i> Cancel
                                                </a>
                                            @endif

                                            @if($res->status == 0)
                                                <a href="javascript:void(0)"
                                                   class="btn btn-minier btn-info btn-auditlog"
                                                   data-id="{{$res->id}}">
                                                    <i class="fa fa-file-text"></i>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr><td colspan="13">Sorry, No Records found!</td></tr>
                            @endif
                            </tbody>

                            <tfoot>
                            <tr style="font-weight: bold; background-color: #f8f9fa;">
                                <td colspan="10" class="text-right">Total:</td>
                                <td class="text-right" id="grand-total-sum">
                                    @if(isset($sumGrandTotal))
                                        {{ number_format($sumGrandTotal, $currencyDecimals) }}
                                    @else
                                        0.00
                                    @endif
                                </td>
                                <td colspan="2"></td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

{{-- Cancel Reason Modal --}}
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="cancelForm" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Cancel Sales Return</h5>
                    <button type="button" class="close" data-bs-dismiss="modal">×</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="cancel_id">
                    <div class="form-group">
                        <label>Reason for Cancel</label>
                        <textarea name="cancel_reason" id="cancel_reason" class="form-control" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" id="cancelSubmitBtn" class="btn btn-danger">Cancel Now</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Audit Log Modal --}}
<div class="modal fade" id="auditLogModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cancel Reason (Audit Log)</h5>
                <button type="button" class="close" data-bs-dismiss="modal">×</button>
            </div>
            <div class="modal-body">
                <p><strong>Reference No:</strong> <span id="audit_reference"></span></p>
                <p><strong>Reason:</strong></p>
                <p id="audit_reason" class="border p-2 bg-light"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
    <script>
        $(document).ready(function () {
            let submitClicked = false;

            // Open modal on cancel button click
            $(document).on("click", ".btn-cancel", function () {
                let btn = $(this);
                let id = btn.data("id");
                let invoice = btn.data("invoice");

                btn.prop("disabled", true);

                $.ajax({
                    url: "{{ url('van-salesreturn') }}/" + id + "/check-cancellable",
                    type: "GET",
                    success: function (response) {
                        btn.prop("disabled", false);

                        if (response.status === "blocked") {
                            let msg = response.message;
                            if (response.receipt_no) {
                                msg += "\n\nReceipt: " + response.receipt_no;
                            }
                            alert(msg);
                            return;
                        }

                        if (response.status === "error") {
                            alert("Error: " + response.message);
                            return;
                        }

                        $("#cancel_id").val(id);
                        $("#cancel_reason").val("");
                        $("#cancelModal").modal("show");
                    },
                    error: function (xhr) {
                        btn.prop("disabled", false);
                        alert("Error checking this return: " + xhr.responseText);
                    }
                });
            });

            // Handle form submit
            $("#cancelForm").on("submit", function (e) {
                e.preventDefault();

                if (submitClicked) return;
                submitClicked = true;
                $("#cancelSubmitBtn").prop("disabled", true).text("Processing...");

                let id = $("#cancel_id").val();
                let reason = $("#cancel_reason").val();

                $.ajax({
                    url: "{{ url('van-salesreturn') }}/" + id + "/cancel",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        cancel_reason: reason
                    },
                    success: function (response) {
                        location.reload();
                    },
                    error: function (xhr) {
                        alert("Error: " + xhr.responseText);
                        submitClicked = false;
                        $("#cancelSubmitBtn").prop("disabled", false).text("Cancel Now");
                    }
                });
            });
        });
    </script>

    <script>
        $(document).ready(function () {
            // Open Audit Log Modal
            $(document).on("click", ".btn-auditlog", function () {
                let id = $(this).data("id");

                $.ajax({
                    url: "{{ url('van-salesreturn') }}/" + id + "/auditlog",
                    type: "GET",
                    success: function (response) {
                        if (response.success) {
                            $("#audit_reference").text(response.data.reference_no);
                            $("#audit_reason").text(response.data.remarks);
                            $("#auditLogModal").modal("show");
                        } else {
                            alert("No audit log found.");
                        }
                    },
                    error: function (xhr) {
                        alert("Error: " + xhr.responseText);
                    }
                });
            });
        });
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        function exportTableToExcel(tableID, reportName) {
            let table = document.getElementById(tableID);
            let clonedTable = table.cloneNode(true);

            let actionColIndex = -1;
            const headerCells = clonedTable.rows[0].cells;

            for (let i = 0; i < headerCells.length; i++) {
                if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
                    actionColIndex = i;
                    break;
                }
            }

            if (actionColIndex !== -1) {
                for (let row of clonedTable.rows) {
                    if (actionColIndex < row.cells.length) {
                        row.deleteCell(actionColIndex);
                    }
                }
            } else {
                console.warn("Action column not found. No column removed.");
            }

            for (let header of clonedTable.rows[0].cells) {
                header.style.fontWeight = 'bold';
            }

            for (let row of clonedTable.rows) {
                for (let cell of row.cells) {
                    if (cell.innerText.toLowerCase().includes('total') || cell.innerText.toLowerCase().includes('grand total')) {
                        cell.style.textAlign = 'right';
                        cell.style.fontWeight = 'bold';
                    }
                }
            }

            let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });
            XLSX.writeFile(workbook, `${reportName}.xlsx`);
        }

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