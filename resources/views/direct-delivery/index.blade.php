@extends('layouts.layout')
@section('content')
{{-- (2026-11-18) direct deliveries: supplier delivers at the customer's site (MobizErpController@dd_index) --}}
@include('partials.mz-style')
<style>
  .dd-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
  .dd-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .dd-tbl td { padding:8px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .dd-tag { display:inline-block; font-size:.68rem; font-weight:800; border-radius:999px; padding:2px 9px; white-space:nowrap; }
  .dd-tag.inv { background:#ecfdf5; color:#047857; } .dd-tag.wait { background:#fef3c7; color:#92400e; } .dd-tag.off { background:#f3f4f6; color:#6b7280; }
  .dd-act { display:flex; gap:6px; flex-wrap:wrap; }
  .dd-act a, .dd-act button { height:28px; padding:0 10px; border-radius:7px; border:1px solid var(--line); background:#fff; font-size:.74rem; font-weight:700; color:#374151; text-decoration:none; display:inline-flex; align-items:center; cursor:pointer; }
  .dd-act .go { background:var(--accent); border-color:var(--accent); color:#fff; }
  .dd-act .rm { color:#b91c1c; border-color:#fecaca; }
  .dd-empty { padding:34px; text-align:center; color:var(--muted); }
  .dd-note { padding:12px 16px; font-size:.8rem; color:var(--muted); line-height:1.55; border-top:1px solid var(--line); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Direct deliveries</h1><p>Supplier delivers straight to the customer's site</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('direct-delivery.create') }}"><i class="mdi mdi-plus"></i> New direct delivery</a></div>
      </div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('info'))<div class="mz-alert ok">{{ session('info') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($error)<div class="mz-alert err">{{ $error }}</div>@endif

      <div class="mz-card">
        <div class="table-responsive">
          <table class="dd-tbl">
            <thead><tr><th>Date</th><th>Customer</th><th>Sales order</th><th>Supplier</th><th>Purchase order</th><th>GRN</th><th>Delivery note</th><th>Supplier ref</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @forelse($rows as $r)
                @php
                  $undone = (int) $r->status !== 1;
                  $invoiced = !$undone && (int) $r->convert_to_sale === 1;
                @endphp
                <tr>
                  <td style="white-space:nowrap">{{ sys_date($r->in_date) }}</td>
                  <td>{{ html_entity_decode((string) $r->customer, ENT_QUOTES) }}</td>
                  <td>{{ $r->so_no }}</td>
                  <td>{{ html_entity_decode((string) $r->supplier, ENT_QUOTES) }}</td>
                  <td>{{ $r->po_no }}</td>
                  <td>{{ $r->grn_no }}</td>
                  <td>{{ $r->dn_no }}</td>
                  <td>{{ $r->supplier_ref }}</td>
                  <td>
                    @if($undone)<span class="dd-tag off">Undone</span>
                    @elseif($invoiced)<span class="dd-tag inv">Invoiced</span>
                    @else<span class="dd-tag wait">To invoice</span>@endif
                  </td>
                  <td>
                    <div class="dd-act">
                      @if(!$undone && !$invoiced)
                        <a class="go" href="{{ url('sale-to-confirm') . '?' . http_build_query(['orders' => [$r->so_id . '|' . $r->dn_id . '|' . $r->picklist_id], 'dd_warehouse' => $r->warehouse_id]) }}">Invoice</a>
                      @endif
                      @if(!$undone)
                        <a href="{{ url('delivery-report/' . $r->so_id . '/print') . '?dn=' . $r->dn_id }}" target="_blank">Print DN</a>
                        @if(!$invoiced)<a href="{{ route('delivery-note.details', $r->dn_id) }}">Edit date</a>@endif
                        <a href="{{ route('direct-delivery.descriptions', $r->id) }}">Descriptions</a>
                      @endif
                      @if(!$undone && !$invoiced)
                        <form method="POST" action="{{ route('direct-delivery.undo', $r->id) }}" onsubmit="return confirm('Undo this direct delivery? The GRN, pick list and delivery note are cancelled and the stock goes back out of the Direct Delivery warehouse.')">
                          @csrf<button type="submit" class="rm">Undo</button>
                        </form>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="10" class="dd-empty">No direct deliveries yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="dd-note">
          A direct delivery receives the supplier's goods (GRN against the purchase order) into the <b>Direct Delivery</b> warehouse and makes the
          pick list and delivery note for the customer's sales order in one step. The invoice is then confirmed on the normal invoice screen from the
          same warehouse, so the goods come in and go out the same day and that warehouse stays at 0. Enter the supplier's purchase invoice against the GRN as usual.
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
