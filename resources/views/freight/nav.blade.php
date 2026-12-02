{{-- Freight forwarding tabs (2026-11-12); styles and list kit come from wms.partials-nav --}}
@include('wms.partials-nav', [
  'tabs' => [
    ['Shipments', 'ff.index', 'mdi-ferry', 'freight'],
    ['New shipment', 'ff.create', 'mdi-plus', 'freight/create'],
    ['Upload BL / AWB', 'ff.upload', 'mdi-upload', 'freight/upload'],
    ['Job orders', 'job-order.index', 'mdi-clipboard-text', 'job-order'],
    ['Invoices', 'invoice-generate.index', 'mdi-receipt', 'job-order-invoice*'],
    ['Charges', 'charge-masters.index', 'mdi-format-list-bulleted', 'charge-masters*'],
    ['Warehouse (WMS)', 'wms.dashboard', 'mdi-warehouse', 'wms/dashboard'],
  ],
  'flash' => ['success', 'info', 'error'], 'flashErrors' => true,
])
