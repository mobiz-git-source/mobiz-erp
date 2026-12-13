@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Asset types</h1><p>Fixed-asset categories with their GL accounts</p></div><div class="mz-right"><a class="mz-hb solid" href="{{ route('asset-type.create') }}"><i class="mdi mdi-plus"></i> New asset type</a></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
                    
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@if(!$docLinks)<div class="alert alert-warning">To link documents to asset types, run 71_asset_type_documents.sql once.</div>@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                    <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                          <th>No</th>
                          <th>Name</th>
                          <th>Asset Gl</th>
                          <th>Expense GL</th>
                          <th>Revenue GL</th>
                          <th>Liability GL(Deferred Revenue)</th>
                          <th>Asset Type</th>
                          <th>Document &amp; expiry</th>
                          <th>Action</th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($assetTypes))
                        @foreach($assetTypes as $key=>$service)
                        <tr id="{{$service->id}}">
                            <td>{{1+$key}}</td>
                             <td class="name">{{$service->name}}</td>
                             <td> {{ optional($service->accounts)->name ?? 'N/A' }} </td>
                             <td>{{ optional($service->accrual)->name ?? 'N/A' }} </td>
                              <td>{{ optional($service->revenue)->name ?? 'N/A' }} </td>
                               
                            
                             <td>{{ optional($service->liability)->name ?? 'N/A' }} </td>
                             <td class="name">{{$service->asset_type ?? ''}}</td>
                             @php
                               $docs = $atDocs->get($service->id, collect()); $pt = $paidTill->get($service->id);
                               $first = $docs->first(); $order = $first && $first->expired_date ? $first->expired_date : '9999-12-31';
                             @endphp
                             <td data-order="{{ $order }}" class="atd-cell">
                               @foreach($docs as $d)
                                 @php
                                   $exp = $d->expired_date ? \Carbon\Carbon::parse($d->expired_date) : null;
                                   $days = $exp ? (int) \Carbon\Carbon::today()->diffInDays($exp, false) : null; $win = (int) ($d->remind_days ?: 30);
                                   $cls = $days === null ? 'noexp' : ($days < 0 ? 'expired' : ($days <= $win ? 'soon' : 'valid'));
                                   $lbl = $days === null ? 'No expiry' : ($days < 0 ? 'Expired ' . abs($days) . ' d ago' : ($days === 0 ? 'Expires today' : $days . ' d left'));
                                 @endphp
                                 <div class="atd-doc">
                                   <a href="{{ route('documents.view', $d->id) }}" target="_blank" title="Open the document (files, renew, history)">{{ $d->type->name ?? 'Document' }} {{ $d->reference_no }}</a>
                                   @if(!$d->details_count)<i class="fa fa-exclamation-circle atd-nofile" title="No file attached yet"></i>@endif
                                   <form method="POST" action="{{ route('asset-type.document.unlink', [$service->id, $d->id]) }}" class="atd-x" onsubmit="return confirm('Unlink this document from {{ addslashes($service->name) }}? The document stays in Company documents.')">@csrf @method('DELETE')<button type="submit" title="Unlink">&times;</button></form>
                                   <div><span class="atd-pill {{ $cls }}">{{ $lbl }}</span> @if($exp)<small>{{ $exp->format('d M Y') }}</small>@endif</div>
                                 </div>
                               @endforeach
                               @if($pt)
                                 <div class="atd-paid">Paid till {{ \Carbon\Carbon::parse($pt->till)->format('M Y') }} · <a href="{{ route('warehouse-purchase.view', $pt->purchase_id) }}" target="_blank" title="Last purchase">{{ $lastBill[$pt->purchase_id] ?? 'purchase' }}</a></div>
                               @elseif($docs->isEmpty())
                                 <span class="atd-none">No document</span>
                               @endif
                             </td>
                              <td><a class="btn btn-minier btn-warning btn-edit" href="{{ route('asset-type.edit',$service->id) }}"><i class="fa fa-edit"></i> </a>
                                  @if($docLinks)<button type="button" class="btn btn-minier btn-outline-primary atd-open" data-id="{{ $service->id }}" data-name="{{ $service->name }}" title="Attach the document (policy, contract, licence) and get expiry alerts"><i class="fa fa-paperclip"></i></button>@endif
                                               <button type="button" class="btn btn-minier btn-info" data-toggle="modal" data-target="#salesPostingModal">
        <i class="fa fa-info-circle"></i>
    </button>   </td>  
                      
                            </td>
                      </tr>
                        @endforeach
                        @else
                        <tr><td colspan="9">Sorry, No Records found!</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            </div>
@if($docLinks)
<dialog id="atdDlg" class="atd-dlg">
  <form method="POST" id="atdForm" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="atd_id" id="atdId"><input type="hidden" name="atd_name" id="atdNm">
    <div class="atd-head"><div><h3>Document for <span id="atdName"></span></h3><p>Alerts go out before the expiry date (Company documents expiry alerts).</p></div><button type="button" class="atd-close" onclick="document.getElementById('atdDlg').close()">&times;</button></div>
    <div class="atd-tabs">
      <label><input type="radio" name="mode" value="new" {{ old('mode', 'new') === 'new' ? 'checked' : '' }}> Add a new document</label>
      <label><input type="radio" name="mode" value="existing" {{ $freeDocs->isEmpty() ? 'disabled' : '' }} {{ old('mode') === 'existing' ? 'checked' : '' }}> Link one already in Documents</label>
    </div>
    <div class="atd-body" data-mode="new">
      <div class="atd-grid">
        <label>Document type<select name="dms_type_id">@foreach($dmsTypes as $t)<option value="{{ $t->id }}" {{ old('dms_type_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>@endforeach</select>
          @if($dmsTypes->isEmpty())<small class="atd-warn">No company document types yet. Add one under Documents &gt; Types.</small>@endif</label>
        <label>Reference / policy no<input name="reference_no" value="{{ old('reference_no') }}" maxlength="255"></label>
        <label>Issue / start date<input type="date" name="issue_date" id="atdIssue" value="{{ old('issue_date', date('Y-m-d')) }}"></label>
        <label>Expiry date<input type="date" name="expired_date" id="atdExp" value="{{ old('expired_date') }}"></label>
        <label>Responsible person<select name="owner_user_id"><option value="">Admins and operations managers</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
        <label>Remind days before<input type="number" name="remind_days" min="1" max="365" placeholder="30" value="{{ old('remind_days') }}"></label>
      </div>
      <label class="atd-files">Files (PDF or photo, up to 20 MB each)<input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"></label>
    </div>
    <div class="atd-body" data-mode="existing" hidden>
      <label>Document<select name="dms_document_id"><option value="">Choose…</option>@foreach($freeDocs as $fd)<option value="{{ $fd->id }}">{{ $fd->type->name ?? 'Document' }} {{ $fd->reference_no }}{{ $fd->expired_date ? ' · expires ' . \Carbon\Carbon::parse($fd->expired_date)->format('d M Y') : '' }}</option>@endforeach</select></label>
      <small>Only current documents that are not linked to another asset type are listed.</small>
    </div>
    <div class="atd-foot"><button type="button" class="btn btn-light" onclick="document.getElementById('atdDlg').close()">Cancel</button><button type="submit" class="btn btn-primary" id="atdSave">Save document</button></div>
  </form>
</dialog>
<style>
  .atd-cell{min-width:190px}.atd-doc{position:relative;padding-right:16px;margin-bottom:6px}.atd-doc a{font-weight:600;color:#4f46e5}
  .atd-doc small{color:#64748b}.atd-x{position:absolute;right:0;top:0;margin:0}.atd-x button{border:0;background:none;color:#94a3b8;font-size:15px;line-height:1;padding:0}
  .atd-x button:hover{color:#dc2626}.atd-nofile{color:#d97706;margin-left:3px}
  .atd-pill{display:inline-block;border-radius:999px;padding:1px 8px;font-size:11px;font-weight:600}
  .atd-pill.valid{background:#dcfce7;color:#166534}.atd-pill.soon{background:#fef3c7;color:#92400e}.atd-pill.expired{background:#fee2e2;color:#991b1b}.atd-pill.noexp{background:#e2e8f0;color:#334155}
  .atd-paid{font-size:11.5px;color:#64748b}.atd-paid a{color:#64748b;text-decoration:underline}.atd-none{color:#94a3b8;font-size:12px}
  .atd-dlg{border:0;border-radius:14px;padding:0;width:min(640px,94vw);box-shadow:0 20px 60px rgba(15,23,42,.3)}.atd-dlg::backdrop{background:rgba(15,23,42,.45)}
  .atd-head{display:flex;justify-content:space-between;gap:12px;padding:16px 20px;border-bottom:1px solid #e2e8f0}.atd-head h3{margin:0;font-size:1.05rem}.atd-head p{margin:2px 0 0;font-size:12px;color:#64748b}
  .atd-close{border:0;background:none;font-size:22px;line-height:1;color:#64748b}
  .atd-tabs{display:flex;gap:18px;padding:12px 20px 0;font-size:13px}.atd-tabs label{display:flex;gap:6px;align-items:center;margin:0;cursor:pointer}
  .atd-body{padding:14px 20px}.atd-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .atd-dlg label{display:flex;flex-direction:column;gap:4px;font-size:12.5px;color:#334155;font-weight:600}
  .atd-dlg input:not([type=radio]),.atd-dlg select{border:1px solid #cbd5e1;border-radius:8px;padding:7px 9px;font-weight:400;font-size:13px;width:100%}
  .atd-dlg .atd-tabs label{flex-direction:row;align-items:center}
  .atd-files{margin-top:12px}.atd-warn{color:#b45309;font-weight:400}
  .atd-foot{display:flex;justify-content:flex-end;gap:8px;padding:12px 20px;border-top:1px solid #e2e8f0}
  @media (max-width:560px){.atd-grid{grid-template-columns:1fr}}
</style>
@endif
            <!-- Sales Posting Info Modal -->
<div class="modal fade" id="salesPostingModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Sales Posting Information</h5>
                <button type="button" class="close text-white" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <h5><strong>1. When Deferred Revenue (Liability) is Configured:</strong></h5>

                <p><strong>Invoice Entry:</strong></p>
                <ul>
                    <li>Dr Accounts Receivable</li>
                    <li>Cr Deferred Revenue (Liability GL)</li>
                    <li>Cr VAT Payable</li>
                </ul>

                <p><strong>Monthly Revenue Recognition:</strong></p>
                <ul>
                    <li>Dr Deferred Revenue</li>
                    <li>Cr Revenue GL</li>
                </ul>

                <hr>

                <h5><strong>2. When Deferred Revenue is Not Configured:</strong></h5>

                <p><strong>Invoice Entry:</strong></p>
                <ul>
                    <li>Dr Accounts Receivable</li>
                    <li>Cr Revenue GL</li>
                    <li>Cr VAT Payable</li>
                </ul>

            </div>
        </div>
    </div>
</div>
            </div>
            
@endsection
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
@section('script')
<script>
    $(document).ready( function () {
    $('#value-table').DataTable();
} );
// (2026-12-13) attach / link the asset type's document
(function () {
    var dlg = document.getElementById('atdDlg'); if (!dlg) return;
    var form = document.getElementById('atdForm'), base = @json(url('asset-type'));
    function mode() { var m = form.querySelector('input[name=mode]:checked').value;
        form.querySelectorAll('.atd-body').forEach(function (b) { b.hidden = b.dataset.mode !== m; });
        document.getElementById('atdSave').textContent = m === 'new' ? 'Save document' : 'Link document'; }
    form.querySelectorAll('input[name=mode]').forEach(function (r) { r.addEventListener('change', mode); });
    function open(id, name) { form.action = base + '/' + id + '/document'; document.getElementById('atdName').textContent = name;
        document.getElementById('atdId').value = id; document.getElementById('atdNm').value = name; mode(); dlg.showModal(); }
    $(document).on('click', '.atd-open', function () { open(this.dataset.id, this.dataset.name); });
    // a yearly renewal: suggest the expiry one year after the start (day before), until the user sets it
    var iss = document.getElementById('atdIssue'), exp = document.getElementById('atdExp'), touched = !!exp.value;
    exp.addEventListener('input', function () { touched = true; });
    function suggest() { if (touched || !iss.value) return; var d = new Date(iss.value + 'T00:00:00'); d.setFullYear(d.getFullYear() + 1); d.setDate(d.getDate() - 1);
        exp.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
    iss.addEventListener('change', suggest); suggest();
    form.addEventListener('submit', function () { document.getElementById('atdSave').disabled = true; });
    @if($errors->any() && old('atd_id')) open(@json((int) old('atd_id')), @json((string) old('atd_name'))); @endif
})();
</script>
@endsection
