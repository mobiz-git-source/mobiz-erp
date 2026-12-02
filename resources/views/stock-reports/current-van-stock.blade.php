@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Current van stock</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                <form class="form-sample"  action="{{url('van-stock-report')}}" method="get" >
                          {{csrf_field()}}
                    <div class="row">
                     
                     
                    <div class="col-md-3 col-sm-6 col-xs-12">
                    <select class="form-control" name="van_id" id="van_id">
                    <option value="">Select Van</option>
                    @foreach($van as $va)
                      <option value="{{$va->id}}" @if(isset($van_id) && (string)$van_id === (string)$va->id) selected @endif>{{$va->name}}</option>
                    @endforeach
                    </select>
                    </div>
                    <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                    <div class="submitbutton">
                    <button type="submit" class="btn btn-primary mb-2 submit">Get


</button>

<button type="button" class="btn btn-primary mb-2" id="myexel" target="_blank" onclick="exportTableToExcel('value-table', 'Van Stock')">
    <i class="fa fa-file-excel-o"></i>
</button>

<button type="button" class="btn btn-danger mb-2" id="mypdf" target="_blank" onclick="exportTableToPDF('value-table', 'Van Stock')">
    <i class="fa fa-file-pdf-o"></i>
</button>
</div>

                    </div></div>
</form>
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  
                  <div class="table-responsive">
   <table class="table table-hover" id="value-table">
    <thead>
        <tr>
            <th>No</th>
            <th>Code</th>
            <th>Name</th>
            {{-- Dynamic header for units --}}
            @php 
                $maxUnits = 3; // you can increase if more units possible
            @endphp
            @for($i = 1; $i <= $maxUnits; $i++)
                <th>Unit {{ $i }}</th>
                <th class="text-right">Qty {{ $i }}</th>
            @endfor
        </tr>
    </thead>
    <tbody>
        @if(count($results))
            @foreach($results as $key => $result)
                <tr id="{{ $result['id'] }}">
                    <td>{{ 1 + $key }}</td>
                    <td>{{ $result['code'] }}</td>
                    <td>{{ $result['name'] }}</td>

                    @php 
                        $details = $result['details'];
                    @endphp

                    @for($i = 0; $i < $maxUnits; $i++)
                        <td>{{ $details[$i]['unit_name'] ?? '-' }}</td>
                        <td class="text-right">{{ $details[$i]['final_stock'] ?? '-' }}</td>
                    @endfor
                </tr>
            @endforeach
        @else
            <tr><td colspan="{{ 3 + ($maxUnits*2) }}">Sorry, No Records found!</td></tr>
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
    $('#value-table').DataTable();
});
</script>
<script>

    // NOTE: exportTableToExcel() below calls XLSX.utils / XLSX.writeFile,
    // which requires the SheetJS library. It was never loaded on this page
    // at all, causing "Uncaught ReferenceError: XLSX is not defined" when
    // the export button is clicked.
    //
    // Using xlsx-js-style (not the plain community xlsx.full.min.js) because
    // the plain community build silently DROPS cell styles (fill color,
    // font color, etc.) when writing the file — it can only read styles,
    // not write them. xlsx-js-style is an API-compatible fork that adds
    // style-writing support, which is required for the header background
    // color below to actually show up in the downloaded .xlsx file.
</script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js"></script>
<script>

    function getFullTableClone(tableID) {
    let table = document.getElementById(tableID);

    // table.cloneNode(true) only grabs rows for the CURRENTLY DISPLAYED
    // page, because DataTables removes off-page rows from the DOM.
    // Pull every row via the DataTables API instead (search:'applied'
    // keeps any active search filter but ignores pagination), then
    // build a clone with the same header + all matching rows.
    let clonedTable = document.createElement('table');
    clonedTable.appendChild(table.querySelector('thead').cloneNode(true));

    let tbody = document.createElement('tbody');
    let dtApi = $('#' + tableID).DataTable();
    dtApi.rows({ search: 'applied' }).nodes().each(function (row) {
        tbody.appendChild(row.cloneNode(true));
    });
    clonedTable.appendChild(tbody);

    return clonedTable;
}

    function exportTableToExcel(tableID, reportName) {
    // Clone the FULL table (all pages), not just the raw DOM, so export
    // isn't limited to the current DataTables page
    let clonedTable = getFullTableClone(tableID);

    // Find the "Action" column index by matching the header text
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;

    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
            actionColIndex = i;
            break;
        }
    }

    // Remove the "Action" column if it exists
    if (actionColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (actionColIndex < row.cells.length) {
                row.deleteCell(actionColIndex);
            }
        }
    } else {
        console.warn("Action column not found. No column removed.");
    }

    // Style headers and right-align "Total" and "Grand Total" columns
    for (let header of clonedTable.rows[0].cells) {
        header.style.fontWeight = 'bold'; // Make headers bold
    }

    // Iterate over rows to style the "Total" and "Grand Total" cells
    for (let row of clonedTable.rows) {
        for (let cell of row.cells) {
            // Align "Total" and "Grand Total" cells to the right and bold them
            if (cell.innerText.toLowerCase().includes('total') || cell.innerText.toLowerCase().includes('grand total')) {
                cell.style.textAlign = 'right'; // Align text to the right
                cell.style.fontWeight = 'bold'; // Make bold
            }
        }
    }

    // Convert the styled cloned table to a workbook
    let workbook = XLSX.utils.table_to_book(clonedTable, { sheet: "Sheet 1" });
    let worksheet = workbook.Sheets["Sheet 1"];

    // Apply a background color + bold white font to the header row.
    // Also right-align any column whose header text suggests it holds a
    // quantity (Qty, In, Out, etc.), matching the on-screen table's
    // right-aligned qty columns.
    const headerFillColor = "4472C4"; // change this hex to match your brand color
    const qtyHeaderPattern = /\b(in|out|qty|quantity)\b/i;
    const range = XLSX.utils.decode_range(worksheet["!ref"]);

    for (let col = range.s.c; col <= range.e.c; col++) {
        const headerCellAddress = XLSX.utils.encode_cell({ r: 0, c: col });
        const headerCell = worksheet[headerCellAddress];
        if (!headerCell) continue;

        headerCell.s = {
            fill: { fgColor: { rgb: headerFillColor } },
            font: { bold: true, color: { rgb: "FFFFFF" } },
            alignment: { horizontal: "center", vertical: "center" }
        };

        // If this column's header looks like a quantity column, right-align
        // its data cells too (real numeric cells already right-align by
        // default in Excel, but this keeps it consistent even if a value
        // ends up stored as text, e.g. the '-' placeholder for missing units).
        const headerText = (headerCell.v || "").toString();
        if (qtyHeaderPattern.test(headerText)) {
            for (let row = range.s.r + 1; row <= range.e.r; row++) {
                const dataCellAddress = XLSX.utils.encode_cell({ r: row, c: col });
                const dataCell = worksheet[dataCellAddress];
                if (dataCell) {
                    dataCell.s = { alignment: { horizontal: "right" } };
                }
            }
        }
    }

    // Use the report name (with selected van, if any) as the filename
    const vanSelectXlsx = document.getElementById('van_id');
    const vanNameXlsx = vanSelectXlsx && vanSelectXlsx.selectedIndex > -1
        ? vanSelectXlsx.options[vanSelectXlsx.selectedIndex].text
        : '';
    const fileNameXlsx = (vanNameXlsx && vanNameXlsx.toLowerCase() !== 'select van')
        ? `${reportName} - ${vanNameXlsx}`
        : reportName;
    XLSX.writeFile(workbook, `${fileNameXlsx}.xlsx`);
}

    </script>
<script>

    // NOTE: exportTableToPDF() below calls jsPDF + the autoTable plugin,
    // which requires both libraries to be loaded on the page. Loaded here
    // the same way xlsx-js-style is loaded above for the Excel export.
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<script>

    function exportTableToPDF(tableID, reportName) {
    const { jsPDF } = window.jspdf;

    if (!jsPDF || typeof jsPDF.API.autoTable !== 'function') {
        alert('PDF export library failed to load. Please check your internet connection and try again.');
        console.error('jspdf-autotable did not attach to jsPDF — check that both CDN scripts loaded successfully.');
        return;
    }

    // Clone the FULL table (all pages), not just the raw DOM, so export
    // isn't limited to the current DataTables page
    let clonedTable = getFullTableClone(tableID);

    // Find the "Action" column index by matching the header text
    let actionColIndex = -1;
    const headerCells = clonedTable.rows[0].cells;

    for (let i = 0; i < headerCells.length; i++) {
        if (headerCells[i].innerText.trim().toLowerCase() === 'action') {
            actionColIndex = i;
            break;
        }
    }

    // Remove the "Action" column if it exists
    if (actionColIndex !== -1) {
        for (let row of clonedTable.rows) {
            if (actionColIndex < row.cells.length) {
                row.deleteCell(actionColIndex);
            }
        }
    }

    // Build head/body arrays for autoTable from the cloned table
    const head = [Array.from(clonedTable.rows[0].cells).map(cell => cell.innerText.trim())];
    const body = [];
    for (let r = 1; r < clonedTable.rows.length; r++) {
        body.push(Array.from(clonedTable.rows[r].cells).map(cell => cell.innerText.trim()));
    }

    // Same "qty" column detection used for the Excel export, so the PDF's
    // right alignment matches the on-screen/Excel right alignment.
    const qtyHeaderPattern = /\b(in|out|qty|quantity)\b/i;
    const columnStyles = {};
    head[0].forEach((headerText, colIndex) => {
        if (qtyHeaderPattern.test(headerText)) {
            columnStyles[colIndex] = { halign: 'right' };
        }
    });

    // Landscape + smallest sensible page size since this table can have
    // many columns (No, Code, Name, Unit/Qty x maxUnits)
    const doc = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a4' });

    doc.text(reportName, 40, 30);

    // Show which van this report is for, read from the currently selected
    // option in the van dropdown (falls back to blank if none selected)
    const vanSelect = document.getElementById('van_id');
    const vanName = vanSelect && vanSelect.selectedIndex > -1
        ? vanSelect.options[vanSelect.selectedIndex].text
        : '';
    if (vanName && vanName.toLowerCase() !== 'select van') {
        doc.setFontSize(10);
        doc.text(`Van: ${vanName}`, 40, 44);
    }

    doc.autoTable({
        head: head,
        body: body,
        startY: vanName && vanName.toLowerCase() !== 'select van' ? 58 : 45,
        styles: { fontSize: 8, cellPadding: 4 },
        headStyles: {
            fillColor: [68, 114, 196], // matches headerFillColor used for Excel export
            textColor: [255, 255, 255],
            fontStyle: 'bold',
            halign: 'center'
        },
        columnStyles: columnStyles,
        margin: { left: 40, right: 40 }
    });

    doc.save(vanName && vanName.toLowerCase() !== 'select van' ? `${reportName} - ${vanName}.pdf` : `${reportName}.pdf`);
}

    </script>
@endsection
